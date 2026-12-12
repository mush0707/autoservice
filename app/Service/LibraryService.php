<?php

namespace App\Service;

use App\Models\Service;
use App\Models\ServiceGroup;
use App\Warehouse\Text;
use Illuminate\Support\Facades\DB;

/**
 * The services library (S9, D-AS-24 (3)): groups and their works with a default price in whole drams; a work is archived,
 * never deleted — a work order keeps the name and price it copied (B-SERVICE-3).
 */
final class LibraryService
{
    /** @param array{name_hy: string, name_en: string, sort?: ?int} $data */
    public function saveGroup(?ServiceGroup $group, array $data): ServiceGroup
    {
        $names = ['name_hy' => Text::clean($data['name_hy']), 'name_en' => Text::clean($data['name_en'])];

        return DB::transaction(function () use ($group, $names, $data) {
            // one writer of the groups at a time: two people adding «Շարժիչ» at once — the second is refused (B-SERVICE-2)
            DB::select("select pg_advisory_xact_lock(hashtext('service_groups'))");
            $other = ServiceGroup::query()->whereRaw('lower(name_hy) = ?', [mb_strtolower($names['name_hy'])])->when($group, fn ($q) => $q->whereKeyNot($group->id))->exists();
            if ($other) {
                throw Refusal::on('name_hy', 'group_taken', ['name' => $names['name_hy']]);
            }
            $group ??= new ServiceGroup(['sort' => (int) ServiceGroup::query()->max('sort') + 1]);
            $group->fill($names + (isset($data['sort']) ? ['sort' => (int) $data['sort']] : []))->save();

            return $group;
        });
    }

    /** @param array{group_id: int, name_hy: string, name_en: string, price: int} $data */
    public function saveService(?Service $service, array $data): Service
    {
        $fields = [
            'group_id' => (int) $data['group_id'], 'name_hy' => Text::clean($data['name_hy']), 'name_en' => Text::clean($data['name_en']), 'price' => (int) $data['price'],
        ];

        return DB::transaction(function () use ($service, $fields) {
            // the group locked: two people adding one name to one group at once — the second is refused
            ServiceGroup::query()->whereKey($fields['group_id'])->lockForUpdate()->firstOrFail();
            $other = Service::query()->where('group_id', $fields['group_id'])->whereRaw('lower(name_hy) = ?', [mb_strtolower($fields['name_hy'])])
                ->when($service, fn ($q) => $q->whereKeyNot($service->id))->first();
            if ($other !== null) {
                throw Refusal::on('name_hy', $other->is_archived ? 'service_taken_archived' : 'service_taken', ['name' => $other->name_hy]);
            }
            $service ??= new Service;
            $service->fill($fields)->save();

            return $service;
        });
    }

    public function setArchived(Service $service, bool $archived): void
    {
        $service->update(['is_archived' => $archived]);
    }
}
