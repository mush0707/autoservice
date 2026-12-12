<?php

namespace App\Http\Controllers\Service;

use App\Clients\Phone;
use App\Clients\Views;
use App\Models\Car;
use App\Models\Client;
use App\Models\ClientPhone;
use App\Models\Sale;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Models\WorkOrderStatusChange;
use App\Models\WorkOrderWork;
use App\Service\Totals;
use App\Service\WorkOrderService;
use App\Warehouse\Quantity;
use App\Warehouse\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Տեխսպասարկում' Inertia answers (S1, S2, S8, S9 — the pages AS-022 draws; until then interim pages show the props): the list
 * with its search and filters, the work order's page, the services library. Each prop is what the screen draws.
 */
final class PageController
{
    public const PER_PAGE = 25;

    /** S1's parts filter: a request the warehouse has not answered; a line answered with less than asked (D-AS-25 (6)). */
    public const PARTS = ['waiting', 'missing'];

    /**
     * S1: open ones first, then newest; paginated; filters status and the parts' state; one search over the number, the
     * client, a phone, a plate, a VIN (B-WORK-14); the library (S9) and the filters' counts, computed only when a visit asks
     * for them.
     */
    public function index(Request $request): Response
    {
        $filters = [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100),
            'status' => in_array($request->query('status'), WorkOrder::STATUSES, true) ? $request->query('status') : null,
            'parts' => in_array($request->query('parts'), self::PARTS, true) ? $request->query('parts') : null,
        ];
        $page = $this->search($filters)->with(['client:id,name,kind', 'car:id,plate,model_id', 'car.model.make'])
            ->orderByRaw("case when status in ('".implode("','", WorkOrder::OPEN)."') then 0 else 1 end")
            ->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();
        $ids = $page->getCollection()->pluck('id')->all();
        $totals = Totals::of($ids);
        $states = self::partsStates($ids);

        return Inertia::render('Service/Index', [
            'filters' => $filters,
            'workOrders' => $page->through(fn (WorkOrder $o) => [
                'id' => $o->id, 'number' => $o->number, 'status' => $o->status,
                'client' => ['id' => $o->client->id, 'name' => $o->client->name, 'kind' => $o->client->kind],
                'car' => ['id' => $o->car->id, 'plate' => $o->car->plate, 'make' => $o->car->model?->make?->name, 'model' => $o->car->model?->name],
                'total' => $totals[$o->id]['total'],
                'waiting' => $o->isOpen() && ($states[$o->id]['waiting'] ?? false),
                'missing' => $states[$o->id]['missing'] ?? false,
                'at' => Views::at($o->created_at),
            ]),
            'statuses' => WorkOrder::STATUSES,
            'library' => fn () => self::library(true),
            'counts' => fn () => $this->counts($filters),
        ]);
    }

    /**
     * S2, the new work order's page (AS-022, the approved design: a page with its sticky foot, the client and the car made in
     * place). `?client=` (and `?car=`) pick them — from the client's or the car's page, or after «+ Նոր հաճախորդ» /
     * «+ Նոր մեքենա» answered their ids (B-CLIENT-7, B-WORK-15); an archived client is never picked (B-CLIENT-8).
     * `clientOptions` is the picker, read on a partial reload with `?client_q=`.
     */
    public function create(Request $request): Response
    {
        $client = $request->integer('client') > 0
            ? Client::query()->where('is_archived', false)->with(['phones', 'cars.model.make'])->find($request->integer('client'))
            : null;

        return Inertia::render('Service/New', [
            'client' => $client ? [...Views::client($client), 'cars' => $client->cars->map(fn (Car $car) => Views::car($car))->all()] : null,
            'carId' => $client && $client->cars->contains('id', $request->integer('car')) ? $request->integer('car') : null,
            'makes' => Views::makes(),
            'clientOptions' => Inertia::optional(fn () => Views::options((string) $request->query('client_q', ''))),
        ]);
    }

    /**
     * S8: the header (client, car, mileage, complaint, status), the steps with who and when, the works, the parts (asked,
     * issued, missing, the order link, price, amount), the total; the library's active works for S3.
     */
    public function show(WorkOrder $workOrder): Response
    {
        $o = $workOrder->load(['client.phones', 'car.model.make', 'creator:id,name', 'works', 'parts.part:id,name_hy,name_en,oem_code,unit', 'parts.orderLine.order:id,number']);
        $works = $o->works->map(fn (WorkOrderWork $w) => [
            'id' => $w->id, 'service_id' => $w->service_id, 'name' => $w->name, 'price' => $w->price, 'note' => $w->note,
        ]);
        $parts = $o->parts->map(function (WorkOrderPart $p) {
            $asked = Quantity::toMilli($p->quantity);
            $issued = Quantity::toMilli($p->issued_quantity);

            return [
                'id' => $p->id, 'status' => $p->status,
                'part' => ['id' => $p->part->id, 'name_hy' => $p->part->name_hy, 'name_en' => $p->part->name_en, 'oem_code' => $p->part->oem_code, 'unit' => $p->part->unit],
                'quantity' => Quantity::human($asked), 'issued' => Quantity::human($issued),
                // D-AS-25 (6): what the warehouse could not give stays on the line, after the order closes too
                'missing' => $p->status === WorkOrderPart::ANSWERED ? Quantity::human($asked - $issued) : '0',
                'order' => $p->orderLine?->order ? ['id' => $p->orderLine->order->id, 'number' => $p->orderLine->order->number] : null,
                'price' => $p->price, 'amount' => WorkOrderService::partAmount($p->issued_quantity, $p->price),
            ];
        });
        $worksTotal = (int) $works->sum('price');
        $partsTotal = (int) $parts->sum('amount');

        return Inertia::render('Service/Show', [
            'workOrder' => [
                'id' => $o->id, 'number' => $o->number, 'status' => $o->status, 'is_open' => $o->isOpen(),
                'client' => [...Views::client($o->client), 'phones' => $o->client->phones->map(fn (ClientPhone $p) => ['phone' => $p->phone, 'display' => Phone::human($p->phone)])->all()],
                'car' => Views::car($o->car),
                'mileage' => $o->mileage, 'complaint' => $o->complaint, 'cancel_reason' => $o->cancel_reason,
                'created_by' => $o->creator?->name, 'at' => Views::at($o->created_at), 'handed_over_at' => Views::at($o->handed_over_at),
                'history' => WorkOrderStatusChange::query()->where('work_order_id', $o->id)->with('user:id,name')->orderBy('id')->get()
                    ->map(fn (WorkOrderStatusChange $c) => ['id' => $c->id, 'from' => $c->from_status, 'to' => $c->to_status, 'who' => (string) $c->user?->name, 'at' => Views::at($c->created_at)])->all(),
                'works' => $works->all(),
                'parts' => $parts->all(),
                // B-WORK-11: works + what the warehouse issued × its price
                'totals' => ['works' => $worksTotal, 'parts' => $partsTotal, 'total' => $worksTotal + $partsTotal],
                // S8: after «Հանձնել» its sale with a link (AS-021, B-EXIT-8)
                'sale' => ($sale = Sale::query()->where('work_order_id', $o->id)->first(['id', 'number', 'total'])) ? ['id' => $sale->id, 'number' => $sale->number, 'total' => $sale->total] : null,
            ],
            // S3's picker offers the active works; S9's window, opened from this page too, shows the archived marked (B-SERVICE-3)
            'library' => fn () => self::library(true),
            // S6's step 2 (AS-023, B-EXIT-17): the drafts and waiting orders the missing may be attached to — on a partial reload
            'openOrders' => Inertia::optional(fn () => request()->user()?->hasPermission('orders.manage') ? \App\Orders\Views::attachable() : null),
        ]);
    }

    /**
     * S1's filter counts (AS-022, the design's numbers beside each option): each filter's options counted under the search and
     * the other filter, so a number says what its press would show (B-WORK-17).
     *
     * @param  array{q: string, status: ?string, parts: ?string}  $f
     * @return array{status: array<string, int>, parts: array{waiting: int, missing: int}}
     */
    private function counts(array $f): array
    {
        return [
            'status' => $this->search(['status' => null] + $f)->groupBy('status')->selectRaw('status, count(*) as n')->pluck('n', 'status')->map(fn ($n) => (int) $n)->all(),
            'parts' => [
                'waiting' => $this->search(['parts' => 'waiting'] + $f)->count(),
                'missing' => $this->search(['parts' => 'missing'] + $f)->count(),
            ],
        ];
    }

    /**
     * The services library by group (S3's picker, S9's window): `$archived` keeps the archived works (the window shows them
     * marked); S3 offers only the active ones (B-SERVICE-3).
     *
     * @return list<array<string, mixed>>
     */
    private static function library(bool $archived): array
    {
        $used = WorkOrderWork::query()->whereNotNull('service_id')->groupBy('service_id')
            ->selectRaw('service_id, count(distinct work_order_id) as n')->pluck('n', 'service_id');

        return ServiceGroup::query()->orderBy('sort')->orderBy('id')
            ->with(['services' => fn ($q) => $q->when(! $archived, fn ($s) => $s->where('is_archived', false))])->get()
            ->map(fn (ServiceGroup $g) => [
                'id' => $g->id, 'name_hy' => $g->name_hy, 'name_en' => $g->name_en, 'sort' => $g->sort,
                'services' => $g->services->map(fn (Service $s) => [
                    'id' => $s->id, 'name_hy' => $s->name_hy, 'name_en' => $s->name_en, 'price' => $s->price, 'is_archived' => $s->is_archived,
                    // S9's «Օգտագործված»: in how many work orders (AS-022)
                    'used' => (int) ($used[$s->id] ?? 0),
                ])->all(),
            ])->all();
    }

    /** @param array{q: string, status: ?string, parts: ?string} $filters @return Builder<WorkOrder> */
    private function search(array $filters): Builder
    {
        $q = Text::clean($filters['q']);

        return WorkOrder::query()
            ->when($filters['status'], fn (Builder $query, $status) => $query->where('status', $status))
            // a request left at the handover is history, not waiting (B-EXIT-10)
            ->when($filters['parts'] === 'waiting', fn (Builder $query) => $query->whereIn('status', WorkOrder::OPEN)->whereHas('parts', fn ($p) => $p->where('status', WorkOrderPart::REQUESTED)))
            ->when($filters['parts'] === 'missing', fn (Builder $query) => $query->whereHas('parts', fn ($p) => $p->where('status', WorkOrderPart::ANSWERED)->whereColumn('issued_quantity', '<', 'quantity')))
            ->when($q !== '', function (Builder $query) use ($q) {
                $like = '%'.Text::like(mb_strtolower($q)).'%';
                $digits = Phone::searchDigits($q);
                $code = Text::code($q);
                $query->where(function (Builder $w) use ($like, $digits, $code) {
                    $w->whereRaw('lower(number) like ?', [$like])
                        ->orWhereHas('client', fn ($c) => $c->whereRaw('lower(name) like ?', [$like]));
                    if ($digits !== '') {
                        $w->orWhereIn('client_id', ClientPhone::query()->select('client_id')->where('phone', 'like', '%'.$digits.'%'));
                    }
                    if (mb_strlen($code) >= 2) {
                        $w->orWhereIn('car_id', Views::carsMatching($code)->select('id'));
                    }
                });
            });
    }

    /** @param list<int> $ids @return array<int, array{waiting: bool, missing: bool}> */
    private static function partsStates(array $ids): array
    {
        $out = [];
        WorkOrderPart::query()->whereIn('work_order_id', $ids)
            ->selectRaw("work_order_id, bool_or(status = 'requested') as waiting, bool_or(status = 'answered' and issued_quantity < quantity) as missing")
            ->groupBy('work_order_id')->get()
            ->each(function ($r) use (&$out) {
                $out[$r->work_order_id] = ['waiting' => (bool) $r->waiting, 'missing' => (bool) $r->missing];
            });

        return $out;
    }
}
