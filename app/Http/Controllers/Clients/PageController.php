<?php

namespace App\Http\Controllers\Clients;

use App\Clients\Phone;
use App\Clients\Views;
use App\Models\Car;
use App\Models\CarOwnerChange;
use App\Models\Client;
use App\Models\ClientPhone;
use App\Models\WorkOrder;
use App\Service\Totals;
use App\Warehouse\Exit\Views as ExitViews;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Հաճախորդներ' Inertia answers (C1, C3, C6 — the pages AS-022 draws; until then interim pages show the props): the list with
 * its search and filters, the client's page, the car's page. Each prop is what the screen draws.
 */
final class PageController
{
    public const PER_PAGE = 25;

    /**
     * C1: newest first, paginated; one search over the name, a phone, a plate, a VIN; filters person / company, with / without
     * a car, archived (hidden unless asked — B-CLIENT-9).
     */
    public function index(Request $request): Response
    {
        $filters = [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100),
            'kind' => in_array($request->query('kind'), Client::KINDS, true) ? $request->query('kind') : null,
            'car' => in_array($request->query('car'), ['with', 'without'], true) ? $request->query('car') : null,
            'archived' => $request->boolean('archived'),
        ];
        $page = self::filtered($filters)->with(['phones', 'cars:id,client_id,plate'])
            ->withCount(['workOrders as open_count' => fn (Builder $q) => $q->whereIn('status', WorkOrder::OPEN)])
            ->withMax('workOrders as last_visit', 'created_at')
            ->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();

        return Inertia::render('Clients/Index', [
            'filters' => $filters,
            'clients' => $page->through(fn (Client $c) => [
                ...Views::client($c),
                'tax_number' => $c->tax_number,
                // the plates as chips; «Մեքենա չկա» when the list is empty (C1)
                'cars' => $c->cars->map(fn (Car $car) => ['id' => $car->id, 'plate' => $car->plate])->all(),
                'last_visit' => $c->last_visit ? Views::at(new \DateTimeImmutable($c->last_visit)) : null,
                'open_count' => (int) $c->open_count,
            ]),
            'makes' => Views::makes(),
            'counts' => fn () => self::counts($filters),
        ]);
    }

    /** @param array{q: string, kind: ?string, car: ?string, archived: bool} $f @return Builder<Client> */
    private static function filtered(array $f): Builder
    {
        $query = Client::query()->where('is_archived', $f['archived'])
            ->when($f['kind'], fn (Builder $q, $kind) => $q->where('kind', $kind))
            ->when($f['car'] === 'with', fn (Builder $q) => $q->has('cars'))
            ->when($f['car'] === 'without', fn (Builder $q) => $q->doesntHave('cars'));
        Views::search($query, $f['q']);

        return $query;
    }

    /**
     * C1's filter counts (AS-022, the design's numbers beside each option and «Արխիվ N»): each filter's options counted under
     * the search and the other filters (the archive choice too), so a number says what its press would show (B-CLIENT-11).
     *
     * @param  array{q: string, kind: ?string, car: ?string, archived: bool}  $f
     * @return array{kind: array<string, int>, car: array{with: int, without: int}, archived: int}
     */
    private static function counts(array $f): array
    {
        return [
            'kind' => self::filtered(['kind' => null] + $f)->groupBy('kind')->selectRaw('kind, count(*) as n')->pluck('n', 'kind')->map(fn ($n) => (int) $n)->all(),
            'car' => ['with' => self::filtered(['car' => 'with'] + $f)->count(), 'without' => self::filtered(['car' => 'without'] + $f)->count()],
            'archived' => self::filtered(['archived' => true] + $f)->count(),
        ];
    }

    /** C3: the header, the phones, the cars with their last visit, every work order (newest first) with its total. */
    public function show(Request $request, Client $client): Response
    {
        $client->load(['phones', 'cars.model.make']);
        $orders = WorkOrder::query()->where('client_id', $client->id)->with('car:id,plate,model_id', 'car.model.make', 'works:id,work_order_id,name')->orderByDesc('id')->get();
        $totals = Totals::of($orders->pluck('id')->all());
        $visits = WorkOrder::query()->whereIn('car_id', $client->cars->pluck('id'))->groupBy('car_id')
            ->selectRaw('car_id, max(created_at) as at')->pluck('at', 'car_id');

        return Inertia::render('Clients/Show', [
            'client' => [
                ...Views::client($client),
                'tax_number' => $client->tax_number, 'email' => $client->email, 'note' => $client->note,
                // C3's card: «Հաճախորդ է 02.11.2026-ից» (AS-022)
                'since' => $client->created_at?->setTimezone(\App\Warehouse\Price\PriceService::CLOCK)->format('d.m.Y'),
                // stored `+37491234567` (a `tel:` link), shown `+374 91 23 45 67`
                'phones' => $client->phones->map(fn (ClientPhone $p) => ['id' => $p->id, 'phone' => $p->phone, 'display' => Phone::human($p->phone), 'label' => $p->label])->all(),
                // B-CLIENT-8: the archive waits for the open work orders
                'open_count' => $orders->whereIn('status', WorkOrder::OPEN)->count(),
            ],
            'cars' => $client->cars->map(fn (Car $car) => [
                ...Views::car($car),
                'last_visit' => isset($visits[$car->id]) ? Views::at(new \DateTimeImmutable($visits[$car->id])) : null,
            ])->all(),
            'workOrders' => $orders->map(fn (WorkOrder $o) => self::orderRow($o, $totals[$o->id]['total']))->all(),
            // C3 «Գնումներ» (AS-021, B-CLIENT-10): every sale and return, newest first
            'purchases' => ExitViews::purchases($client->id),
            'makes' => Views::makes(),
            // C5 from a car's row (AS-022): the owner picker, read on a partial reload with `?client_q=` (B-CAR-7)
            'clientOptions' => Inertia::optional(fn () => Views::options((string) $request->query('client_q', ''))),
        ]);
    }

    /**
     * C6: the car's service book — its owner and past owners (who moved it, when), its work orders by date with the mileage at
     * each; `clientOptions` is C5's picker, read only on a partial reload with `?client_q=` (no JSON API).
     */
    public function car(Request $request, Car $car): Response
    {
        $car->load(['model.make', 'client.phones']);
        $orders = WorkOrder::query()->where('car_id', $car->id)->with('client:id,name,kind', 'works:id,work_order_id,name')->orderByDesc('created_at')->orderByDesc('id')->get();
        $totals = Totals::of($orders->pluck('id')->all());

        return Inertia::render('Cars/Show', [
            'car' => [...Views::car($car), 'owner' => Views::client($car->client)],
            'owners' => CarOwnerChange::query()->where('car_id', $car->id)->with(['from:id,name', 'to:id,name', 'user:id,name'])->orderByDesc('id')->get()
                ->map(fn (CarOwnerChange $c) => [
                    'id' => $c->id, 'from' => ['id' => $c->from->id, 'name' => $c->from->name], 'to' => ['id' => $c->to->id, 'name' => $c->to->name],
                    'who' => (string) $c->user?->name, 'at' => Views::at($c->created_at),
                ])->all(),
            'workOrders' => $orders->map(fn (WorkOrder $o) => [
                ...self::orderRow($o, $totals[$o->id]['total']),
                'client' => ['id' => $o->client->id, 'name' => $o->client->name],
            ])->all(),
            'makes' => Views::makes(),
            'clientOptions' => Inertia::optional(fn () => Views::options((string) $request->query('client_q', ''))),
        ]);
    }

    /** @return array<string, mixed> */
    private static function orderRow(WorkOrder $o, int $total): array
    {
        return [
            'id' => $o->id, 'number' => $o->number, 'status' => $o->status, 'mileage' => $o->mileage, 'complaint' => $o->complaint,
            'car' => $o->relationLoaded('car') && $o->car ? ['id' => $o->car->id, 'plate' => $o->car->plate, 'model' => trim(($o->car->model?->make?->name ?? '').' '.($o->car->model?->name ?? ''))] : null,
            'total' => $total, 'at' => Views::at($o->created_at),
            // the service book's «Աշխատանքներ» column (C3, C6 — AS-022)
            'works' => $o->relationLoaded('works') ? $o->works->pluck('name')->all() : [],
        ];
    }
}
