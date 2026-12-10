<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use App\Warehouse\Places\DescriptionLibrary;
use App\Warehouse\Structure\StructureService;
use Illuminate\Database\Seeder;

/** The one warehouse (scenario A2), two rows with a few racks and cells, three places outside the cells (TR-695). Idempotent. */
class WarehouseSeeder extends Seeder
{
    public const DESCRIPTIONS = ['Պահեստի բակ, ծածկի տակ', 'Անիվների դարակ, պատի մոտ', 'Մարտկոցների սենյակ'];

    public function run(StructureService $structure, DescriptionLibrary $descriptions): void
    {
        $warehouse = Warehouse::query()->orderBy('id')->first()
            ?? Warehouse::query()->create(['name' => 'Գլխավոր պահեստ', 'address' => null]);

        foreach (['A' => 'Մուտքի մոտ', 'B' => 'Պատի երկայնքով'] as $rowCode => $rowName) {
            $row = $warehouse->rows()->where('code', $rowCode)->first() ?? $structure->createRow($warehouse, $rowCode, $rowName);
            foreach (['01', '02', '03'] as $rackCode) {
                $rack = $row->racks()->where('code', $rackCode)->first() ?? $structure->createRack($row, $rackCode, null);
                $structure->addCells($rack, StructureService::cellRange('1', '6'));
            }
        }

        foreach (self::DESCRIPTIONS as $text) {
            $descriptions->findOrCreate($warehouse, $text);
        }
    }
}
