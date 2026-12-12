<?php

namespace App\Clients;

use App\Models\Car;
use App\Models\Client;
use App\Models\ClientPhone;
use App\Models\VehicleMake;
use App\Warehouse\Price\PriceService;
use App\Warehouse\Text;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/** The clients' and the service's shared props: a client's and a car's row, the search over them, the makes for the car's form. */
final class Views
{
    /** How many clients a picker offers while a person types (S2, C5). */
    public const OPTIONS = 10;

    /**
     * The search of C1 (and S2's client picker): the name, a phone (by its digits, B-CLIENT-4), a plate or a VIN (by their
     * letters and digits).
     *
     * @param  Builder<Client>  $clients
     */
    public static function search(Builder $clients, string $q): void
    {
        $q = Text::clean($q);
        if ($q === '') {
            return;
        }
        $like = '%'.Text::like(mb_strtolower($q)).'%';
        $digits = Phone::searchDigits($q);
        $code = Text::code($q);
        $clients->where(function (Builder $w) use ($like, $digits, $code) {
            $w->whereRaw('lower(clients.name) like ?', [$like]);
            if ($digits !== '') {
                $w->orWhereIn('clients.id', ClientPhone::query()->select('client_id')->where('phone', 'like', '%'.$digits.'%'));
            }
            if (mb_strlen($code) >= 2) {
                $w->orWhereIn('clients.id', self::carsMatching($code)->select('client_id'));
            }
        });
    }

    /** @return Builder<Car> the cars whose plate or VIN holds `$code` (letters and digits, upper case) */
    public static function carsMatching(string $code): Builder
    {
        $like = '%'.Text::like($code).'%';

        return Car::query()->where(fn (Builder $c) => $c->whereRaw("upper(regexp_replace(coalesce(plate, ''), '[^[:alnum:]]', '', 'g')) like ?", [$like])
            ->orWhere('vin', 'like', $like));
    }

    /**
     * S2 / C5: the clients a picker offers for `$q` — not archived (B-CLIENT-8), each with its main phone and its cars.
     *
     * @return list<array<string, mixed>>
     */
    public static function options(string $q): array
    {
        $query = Client::query()->where('is_archived', false)->with(['phones', 'cars.model.make']);
        self::search($query, $q);

        return $query->orderByDesc('id')->limit(self::OPTIONS)->get()->map(fn (Client $c) => [
            ...self::client($c),
            'cars' => $c->cars->map(fn (Car $car) => self::car($car))->all(),
        ])->all();
    }

    /** @return array{id: int, kind: string, name: string, phone: ?string, is_archived: bool} */
    public static function client(Client $client): array
    {
        $main = $client->relationLoaded('phones') ? $client->phones->first() : $client->phones()->first();

        return [
            'id' => $client->id, 'kind' => $client->kind, 'name' => $client->name,
            'phone' => $main ? Phone::human($main->phone) : null, 'is_archived' => $client->is_archived,
        ];
    }

    /** @return array<string, mixed> a car with its make and model, needs `model.make` */
    public static function car(Car $car): array
    {
        return [
            'id' => $car->id, 'client_id' => $car->client_id, 'model_id' => $car->model_id,
            'make' => $car->model?->make?->name, 'model' => $car->model?->name,
            'year' => $car->year, 'plate' => $car->plate, 'vin' => $car->vin, 'mileage' => $car->mileage, 'note' => $car->note,
        ];
    }

    /** C4's make → model: every make with its models, by name. @return list<array{id: int, name: string, models: list<array{id: int, name: string}>}> */
    public static function makes(): array
    {
        return VehicleMake::query()->orderBy('name')->with(['models' => fn ($q) => $q->orderBy('name')])->get()
            ->map(fn (VehicleMake $m) => ['id' => $m->id, 'name' => $m->name, 'models' => $m->models->map(fn ($v) => ['id' => $v->id, 'name' => $v->name])->all()])->all();
    }

    /** «12.12.2026 14:05», Asia/Yerevan (the prices' clock). */
    public static function at(?DateTimeInterface $at): ?string
    {
        return $at === null ? null : CarbonImmutable::instance($at)->setTimezone(PriceService::CLOCK)->format('d.m.Y H:i');
    }
}
