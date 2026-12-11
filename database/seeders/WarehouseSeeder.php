<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use App\Warehouse\Places\DescriptionLibrary;
use App\Warehouse\Structure\StructureService;
use Illuminate\Database\Seeder;

/** The one warehouse (scenario A2); into an empty one, two rows with a few racks and cells and three places outside the cells (TR-695). */
class WarehouseSeeder extends Seeder
{
    public const DESCRIPTIONS = ['Պահեստի բակ, ծածկի տակ', 'Անիվների դարակ, պատի մոտ', 'Մարտկոցների սենյակ'];

    public function run(StructureService $structure, DescriptionLibrary $descriptions): void
    {
        $warehouse = Warehouse::query()->orderBy('id')->first()
            ?? Warehouse::query()->create(['name' => 'Գլխավոր պահեստ', 'address' => null]);

        // Only into an empty warehouse: `db:seed` also syncs the permissions, and must never bring demo places back into a
        // warehouse whose people renamed or switched them off.
        if ($warehouse->rows()->exists() || $warehouse->descriptions()->exists()) {
            return;
        }
        foreach (['A' => 'Մուտքի մոտ', 'B' => 'Պատի երկայնքով'] as $rowCode => $rowName) {
            $row = $structure->createRow($warehouse, $rowCode, $rowName);
            foreach (['01', '02', '03'] as $rackCode) {
                $structure->addCells($structure->createRack($row, $rackCode, null), StructureService::cellRange('1', '6'));
            }
        }
        foreach (self::DESCRIPTIONS as $text) {
            $descriptions->findOrCreate($warehouse, $text);
        }
    }
}
