<?php

namespace Database\Seeders;

use App\Models\PartKind;
use App\Models\PartSection;
use App\Models\VehicleMake;
use App\Models\VehicleModel;
use App\Warehouse\Library\Catalogue;
use Illuminate\Database\Seeder;

/**
 * The library's 12 sections with their kinds (D-PX-961, -964) and abcmotors' makes and models (Catalogue). Idempotent: a
 * record found by its English name is left as the person edited it; only the missing ones are added.
 */
class PartsLibrarySeeder extends Seeder
{
    public function run(): void
    {
        $sort = 0;
        foreach (Catalogue::SECTIONS as $nameEn => $section) {
            $model = PartSection::query()->firstOrCreate(['name_en' => $nameEn], ['name_hy' => $section['hy'], 'sort' => ++$sort]);
            $kindSort = 0;
            foreach ($section['kinds'] as $kindEn => $kind) {
                PartKind::query()->firstOrCreate(['section_id' => $model->id, 'name_en' => $kindEn], ['name_hy' => $kind['hy'], 'sort' => ++$kindSort]);
            }
        }

        foreach (Catalogue::MODELS as $makeName => $models) {
            $make = VehicleMake::query()->firstOrCreate(['name' => $makeName]);
            foreach ($models as $name) {
                VehicleModel::query()->firstOrCreate(['make_id' => $make->id, 'name' => $name]);
            }
        }
    }
}
