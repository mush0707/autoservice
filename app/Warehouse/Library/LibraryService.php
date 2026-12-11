<?php

namespace App\Warehouse\Library;

use App\Models\PartKind;
use App\Models\PartSection;
use App\Models\VehicleMake;
use App\Models\VehicleModel;
use App\Warehouse\Refusal;
use App\Warehouse\Text;
use Illuminate\Support\Facades\DB;

/** The library's levels and the cars (scenarios C1, C6): sections renamed, kinds added / renamed / ordered, makes and models. */
final class LibraryService
{
    public function renameSection(PartSection $section, string $nameHy, string $nameEn): PartSection
    {
        $nameEn = Text::clean($nameEn);
        if (PartSection::query()->whereRaw('lower(name_en) = ?', [mb_strtolower($nameEn)])->whereKeyNot($section->id)->exists()) {
            throw Refusal::on('name_en', 'section_taken', ['name' => $nameEn]);
        }
        $section->update(['name_hy' => Text::clean($nameHy), 'name_en' => $nameEn]);

        return $section;
    }

    public function createKind(PartSection $section, string $nameHy, string $nameEn): PartKind
    {
        $nameEn = Text::clean($nameEn);
        $this->refuseTakenKind($section, $nameEn);

        return $section->kinds()->create([
            'name_hy' => Text::clean($nameHy), 'name_en' => $nameEn, 'sort' => (int) $section->kinds()->max('sort') + 1,
        ]);
    }

    public function renameKind(PartKind $kind, string $nameHy, string $nameEn): PartKind
    {
        $nameEn = Text::clean($nameEn);
        $this->refuseTakenKind($kind->section, $nameEn, $kind->id);
        $kind->update(['name_hy' => Text::clean($nameHy), 'name_en' => $nameEn]);

        return $kind;
    }

    /** @param list<int> $ids every kind of the section, in the new order */
    public function orderKinds(PartSection $section, array $ids): void
    {
        $have = $section->kinds()->pluck('id')->all();
        $ids = array_map('intval', $ids);
        if (count($ids) !== count(array_unique($ids)) || array_diff($have, $ids) !== [] || array_diff($ids, $have) !== []) {
            throw Refusal::on('ids', 'kinds_order_mismatch');
        }
        DB::transaction(function () use ($ids) {
            foreach ($ids as $sort => $id) {
                PartKind::query()->whereKey($id)->update(['sort' => $sort + 1]);
            }
        });
    }

    public function saveMake(?VehicleMake $make, string $name): VehicleMake
    {
        $name = Text::clean($name);
        if (VehicleMake::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->when($make, fn ($q) => $q->whereKeyNot($make->id))->exists()) {
            throw Refusal::on('name', 'make_taken', ['name' => $name]);
        }
        $make ??= new VehicleMake;
        $make->fill(['name' => $name])->save();

        return $make;
    }

    public function saveModel(VehicleMake $make, ?VehicleModel $model, string $name, ?int $yearFrom, ?int $yearTo): VehicleModel
    {
        $name = Text::clean($name);
        if ($make->models()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->when($model, fn ($q) => $q->whereKeyNot($model->id))->exists()) {
            throw Refusal::on('name', 'model_taken', ['name' => $name]);
        }
        if ($yearFrom !== null && $yearTo !== null && $yearTo < $yearFrom) {
            throw Refusal::on('year_to', 'years_reversed');
        }
        $model ??= new VehicleModel(['make_id' => $make->id]);
        $model->fill(['name' => $name, 'year_from' => $yearFrom, 'year_to' => $yearTo])->save();

        return $model;
    }

    private function refuseTakenKind(PartSection $section, string $nameEn, ?int $except = null): void
    {
        if ($section->kinds()->whereRaw('lower(name_en) = ?', [mb_strtolower($nameEn)])->when($except, fn ($q) => $q->whereKeyNot($except))->exists()) {
            throw Refusal::on('name_en', 'kind_taken', ['name' => $nameEn]);
        }
    }
}
