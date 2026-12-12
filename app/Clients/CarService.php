<?php

namespace App\Clients;

use App\Models\Car;
use App\Models\CarOwnerChange;
use App\Models\Client;
use App\Models\User;
use App\Models\WorkOrder;
use App\Warehouse\Text;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * A car's life (C4, C5): create for a client, edit, move to a new owner with its history line. Every write in one transaction
 * with the car's (or its client's) row locked; a VIN another car holds is refused naming that car's owner (B-CAR-3).
 */
final class CarService
{
    /**
     * C4: a new car of `$client` (not archived — B-CAR-1). `$prefix` is where its fields stand in the form (`car.` when it is
     * the new client's first car, C2).
     *
     * @param  array{model_id: int, year?: ?int, plate?: ?string, vin?: ?string, mileage?: ?int, note?: ?string}  $data
     */
    public function create(Client $client, array $data, User $by, string $prefix = ''): Car
    {
        $fields = $this->checked($data, null, $prefix);

        return DB::transaction(function () use ($client, $fields, $prefix) {
            $owner = Client::query()->whereKey($client->id)->lockForUpdate()->firstOrFail();
            if ($owner->is_archived) {
                throw Refusal::on($prefix.'model_id', 'client_archived', ['name' => $owner->name]);
            }

            return $this->write(fn () => Car::query()->create(['client_id' => $owner->id, ...$fields]), $fields, null, $prefix);
        });
    }

    /**
     * C4: the car's edit. The mileage may be corrected, never below what its work orders recorded (B-CAR-5).
     *
     * @param  array{model_id: int, year?: ?int, plate?: ?string, vin?: ?string, mileage?: ?int, note?: ?string}  $data
     */
    public function update(Car $car, array $data): Car
    {
        $fields = $this->checked($data, $car->id, '');
        if (! isset($data['mileage']) || $data['mileage'] === '') {
            unset($fields['mileage']); // B-CAR-4: an edit without the mileage keeps it, never makes it 0
        }

        return DB::transaction(function () use ($car, $fields) {
            $locked = Car::query()->whereKey($car->id)->lockForUpdate()->firstOrFail();
            $recorded = (int) WorkOrder::query()->where('car_id', $locked->id)->where('status', '<>', WorkOrder::CANCELLED)->max('mileage');
            if (isset($fields['mileage']) && $fields['mileage'] < $recorded) {
                throw Refusal::on('mileage', 'mileage_below_orders', ['km' => number_format($recorded, 0, '.', ' ')]);
            }
            $this->write(fn () => $locked->update($fields), $fields, $locked->id, '');
            $car->setRawAttributes($locked->getAttributes(), true);

            return $car;
        });
    }

    /**
     * C5: the car moves to `$to` with its work orders; the line «who, when, from → to» stays on the car (B-CAR-6). Refused to
     * its own owner, to an archived client, and while a work order of the car is open (its client would no longer be the car's).
     */
    public function changeOwner(Car $car, Client $to, User $by): void
    {
        DB::transaction(function () use ($car, $to, $by) {
            // the client first, then the car — the order a work order's create locks them in (no deadlock between the two)
            $target = Client::query()->whereKey($to->id)->lockForUpdate()->firstOrFail();
            $locked = Car::query()->whereKey($car->id)->lockForUpdate()->firstOrFail();
            if ($target->id === $locked->client_id) {
                throw Refusal::on('client_id', 'owner_same', ['name' => $target->name]);
            }
            if ($target->is_archived) {
                throw Refusal::on('client_id', 'client_archived', ['name' => $target->name]);
            }
            $open = WorkOrder::query()->where('car_id', $locked->id)->whereIn('status', WorkOrder::OPEN)->orderBy('id')->value('number');
            if ($open !== null) {
                throw Refusal::on('client_id', 'car_has_open', ['number' => $open]);
            }
            CarOwnerChange::query()->create([
                'car_id' => $locked->id, 'from_client_id' => $locked->client_id, 'to_client_id' => $target->id, 'user_id' => $by->id, 'created_at' => now(),
            ]);
            $locked->update(['client_id' => $target->id]);
            $car->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /** A VIN as stored: letters and digits, upper case — «lgw ef4e-5…» is «LGWEF4E5…» (B-CAR-2). */
    public static function vin(?string $text): ?string
    {
        $vin = mb_strtoupper((string) preg_replace('/[\s\-]+/u', '', (string) $text));

        return $vin === '' ? null : $vin;
    }

    /** A plate as stored and shown: clean, upper case («35 os 350» → «35 OS 350»); compared by its letters and digits. */
    public static function plate(?string $text): ?string
    {
        $plate = mb_strtoupper(Text::clean((string) $text));

        return $plate === '' ? null : $plate;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{model_id: int, year: ?int, plate: ?string, vin: ?string, mileage: int, note: ?string}
     */
    private function checked(array $data, ?int $carId, string $prefix): array
    {
        $vin = self::vin($data['vin'] ?? null);
        // B-CAR-2: 17 characters, letters and digits without I, O, Q (ISO 3779)
        if ($vin !== null && preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $vin) !== 1) {
            throw Refusal::on($prefix.'vin', 'vin_format');
        }
        $year = isset($data['year']) && $data['year'] !== '' ? (int) $data['year'] : null;
        if ($year !== null && $year > (int) now()->year) {
            throw Refusal::on($prefix.'year', 'year_future', ['year' => now()->year]);
        }
        if ($vin !== null) {
            $this->refuseHeldVin($vin, $carId, $prefix);
        }

        return [
            'model_id' => (int) $data['model_id'],
            'year' => $year,
            'plate' => self::plate($data['plate'] ?? null),
            'vin' => $vin,
            'mileage' => (int) ($data['mileage'] ?? 0),
            'note' => ($data['note'] ?? '') !== '' ? (string) $data['note'] : null,
        ];
    }

    private function refuseHeldVin(string $vin, ?int $carId, string $prefix): void
    {
        $holder = Car::query()->where('vin', $vin)->when($carId, fn ($q) => $q->whereKeyNot($carId))->with('client:id,name')->first();
        if ($holder !== null) {
            throw Refusal::held($prefix.'vin', 'vin_taken', ['name' => $holder->client->name], [
                'kind' => 'car', 'id' => $holder->id, 'label' => $holder->plate ?? $holder->vin,
            ]);
        }
    }

    /**
     * The write in its own savepoint: a VIN saved by another person between the check and the write is refused as the check
     * refuses it, the outer transaction still usable.
     *
     * @template T
     *
     * @param  callable(): T  $write
     * @param  array<string, mixed>  $fields
     * @return T
     */
    private function write(callable $write, array $fields, ?int $carId, string $prefix): mixed
    {
        try {
            return DB::transaction($write);
        } catch (UniqueConstraintViolationException) {
            $this->refuseHeldVin((string) $fields['vin'], $carId, $prefix);
            throw Refusal::on($prefix.'vin', 'saved_meanwhile');
        }
    }
}
