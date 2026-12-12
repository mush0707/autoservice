<?php

namespace App\Clients;

use App\Models\Client;
use App\Models\ClientPhone;
use App\Models\User;
use App\Models\WorkOrder;
use App\Warehouse\Text;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * A client's life (C2, C3, D-AS-23, -30): create with its phones (and, optionally, its first car), edit, archive and restore.
 * Every write runs in one transaction; a phone or a ՀՎՀՀ another client holds is refused on its field naming that client
 * (B-CLIENT-4, -5, -6); an archive waits for the client's open work orders (B-CLIENT-8).
 */
final class ClientService
{
    public function __construct(private CarService $cars) {}

    /**
     * C2: a new client, or the client's edit — its phones replaced by the given list (the first is the main one).
     *
     * @param  array{kind: string, name: string, tax_number?: ?string, email?: ?string, note?: ?string, phones: list<array{phone: string, label?: ?string}>, car?: ?array<string, mixed>}  $data
     */
    public function save(?Client $client, array $data, User $by): Client
    {
        $kind = $data['kind'];
        $fields = [
            'kind' => $kind,
            'name' => Text::clean($data['name']),
            // B-CLIENT-3: the ՀՎՀՀ is a company's only — a person's is dropped, not kept hidden
            'tax_number' => $kind === Client::COMPANY && ($data['tax_number'] ?? '') !== '' ? $data['tax_number'] : null,
            'email' => ($data['email'] ?? '') !== '' ? mb_strtolower($data['email']) : null,
            'note' => ($data['note'] ?? '') !== '' ? $data['note'] : null,
        ];
        if ($fields['name'] === '') {
            throw Refusal::on('name', 'name_required');
        }
        $phones = $this->checkedPhones($data['phones'], $client?->id);
        if ($fields['tax_number'] !== null) {
            $holder = Client::query()->where('tax_number', $fields['tax_number'])->when($client, fn ($q) => $q->whereKeyNot($client->id))->first();
            if ($holder !== null) {
                throw Refusal::held('tax_number', 'tax_number_taken', ['name' => $holder->name], self::link($holder));
            }
        }
        $car = $client === null && ! empty($data['car']) ? $data['car'] : null;

        try {
            return DB::transaction(function () use ($client, $fields, $phones, $car, $by) {
                if ($client === null) {
                    $client = Client::query()->create($fields);
                } else {
                    Client::query()->whereKey($client->id)->lockForUpdate()->firstOrFail();
                    $client->update($fields);
                    $client->phones()->delete();
                }
                foreach ($phones as $i => $phone) {
                    ClientPhone::query()->create(['client_id' => $client->id, 'phone' => $phone['phone'], 'label' => $phone['label'], 'sort' => $i]);
                }
                if ($car !== null) {
                    $this->cars->create($client, $car, $by, 'car.');
                }

                return $client;
            });
        } catch (UniqueConstraintViolationException $e) {
            // another person saved the same phone or ՀՎՀՀ between the check and the write: the check again names its holder
            $this->checkedPhones($data['phones'], $client?->id);
            throw Refusal::on(str_contains($e->getMessage(), 'tax_number') ? 'tax_number' : 'phones', 'saved_meanwhile');
        }
    }

    /** C3: archive (refused while a work order of the client is open — B-CLIENT-8) or restore. */
    public function setArchived(Client $client, bool $archived): void
    {
        DB::transaction(function () use ($client, $archived) {
            $locked = Client::query()->whereKey($client->id)->lockForUpdate()->firstOrFail();
            if ($archived) {
                $open = WorkOrder::query()->where('client_id', $locked->id)->whereIn('status', WorkOrder::OPEN)->orderBy('id')->pluck('number');
                if ($open->isNotEmpty()) {
                    throw Refusal::on('is_archived', 'client_has_open', ['numbers' => $open->implode(', ')]);
                }
            }
            $locked->update(['is_archived' => $archived]);
            $client->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /** The link a refusal carries to the record that holds the value (B-CLIENT-5). @return array{kind: 'client', id: int, label: string} */
    public static function link(Client $client): array
    {
        return ['kind' => 'client', 'id' => $client->id, 'label' => $client->name];
    }

    /**
     * B-CLIENT-4: at least one phone, each a phone, none twice, none held by another client (its name and link said).
     *
     * @param  list<array{phone: string, label?: ?string}>  $phones
     * @return list<array{phone: string, label: ?string}>
     */
    private function checkedPhones(array $phones, ?int $clientId): array
    {
        if ($phones === []) {
            throw Refusal::on('phones', 'phone_required');
        }
        $out = [];
        foreach (array_values($phones) as $i => $row) {
            $phone = Phone::normalise((string) $row['phone']);
            if ($phone === null) {
                throw Refusal::on("phones.{$i}.phone", 'phone_format');
            }
            if (in_array($phone, array_column($out, 'phone'), true)) {
                throw Refusal::on("phones.{$i}.phone", 'phone_twice');
            }
            $out[] = ['phone' => $phone, 'label' => ($row['label'] ?? '') !== '' ? Text::clean((string) $row['label']) : null];
        }
        $held = ClientPhone::query()->whereIn('phone', array_column($out, 'phone'))
            ->when($clientId, fn ($q) => $q->where('client_id', '<>', $clientId))->with('client:id,name')->get()->keyBy('phone');
        foreach ($out as $i => $row) {
            if (isset($held[$row['phone']])) {
                $holder = $held[$row['phone']]->client;
                throw Refusal::held("phones.{$i}.phone", 'phone_taken', ['name' => $holder->name], self::link($holder));
            }
        }

        return $out;
    }
}
