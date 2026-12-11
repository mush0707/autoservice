<?php

namespace Tests\Warehouse;

use App\Models\Part;
use App\Models\PartKind;
use App\Models\PartSection;
use App\Models\PlaceDescription;
use App\Models\Stock;
use App\Models\VehicleMake;
use App\Models\VehicleModel;
use App\Models\Warehouse;
use App\Models\WarehouseCell;
use App\Models\WarehouseRack;
use App\Models\WarehouseRow;
use App\Warehouse\Text;

/** Small builders of the warehouse's records for the tests (no factories: the shapes are few and explicit). */
trait Builds
{
    protected function warehouse(): Warehouse
    {
        return Warehouse::query()->orderBy('id')->first()
            ?? Warehouse::query()->create(['name' => 'Գլխավոր պահեստ', 'address' => 'Երևան']);
    }

    protected function row(string $code = 'A'): WarehouseRow
    {
        return $this->warehouse()->rows()->create(['code' => $code, 'name' => "Շարք {$code}"]);
    }

    protected function rack(WarehouseRow $row, string $code = '01'): WarehouseRack
    {
        return $row->racks()->create(['code' => $code]);
    }

    protected function cell(WarehouseRack $rack, string $code = '01'): WarehouseCell
    {
        $rack->loadMissing('row');

        return WarehouseCell::query()->create([
            'warehouse_id' => $rack->row->warehouse_id,
            'rack_id' => $rack->id,
            'code' => $code,
            'full_code' => "{$rack->row->code}-{$rack->code}-{$code}",
        ]);
    }

    /** A cell «A-01-01» (or the given codes) with its row and rack, made when missing. */
    protected function aCell(string $row = 'A', string $rack = '01', string $cell = '01'): WarehouseCell
    {
        $r = WarehouseRow::query()->where('code', $row)->first() ?? $this->row($row);
        $k = $r->racks()->where('code', $rack)->first() ?? $this->rack($r, $rack);

        return $this->cell($k, $cell);
    }

    protected function description(string $text = 'Պահեստի բակ, ծածկի տակ', int $used = 0): PlaceDescription
    {
        return PlaceDescription::query()->create([
            'warehouse_id' => $this->warehouse()->id, 'text' => $text, 'text_norm' => Text::norm($text), 'used_count' => $used,
        ]);
    }

    protected function kind(string $section = 'Brakes', string $kind = 'Brake pads'): PartKind
    {
        $s = PartSection::query()->firstOrCreate(['name_en' => $section], ['name_hy' => $section, 'sort' => 1]);

        return PartKind::query()->firstOrCreate(['section_id' => $s->id, 'name_en' => $kind], ['name_hy' => $kind, 'sort' => 1]);
    }

    protected function model(string $make = 'Deepal', string $model = 'S07'): VehicleModel
    {
        $m = VehicleMake::query()->firstOrCreate(['name' => $make]);

        return VehicleModel::query()->firstOrCreate(['make_id' => $m->id, 'name' => $model]);
    }

    private static int $partSeq = 0;

    /** @param array<string, mixed> $attributes @param list<string> $codes */
    protected function part(array $attributes = [], array $codes = []): Part
    {
        // a part has its main code (D-AS-10); `['oem_code' => null]` makes one of the first import's parts without it
        $part = Part::query()->create($attributes + [
            'kind_id' => $this->kind()->id, 'name_hy' => 'Արգելակային կոճղակ', 'name_en' => 'Brake pad', 'brand' => 'Deepal', 'unit' => 'հատ',
            'oem_code' => 'TEST-'.(++self::$partSeq),
        ]);
        foreach ($codes as $code) {
            $part->codes()->create(['code' => $code, 'code_norm' => Text::code($code), 'type' => 'oem']);
        }

        return $part;
    }

    protected function lay(Part $part, WarehouseCell|PlaceDescription $place, string $quantity): Stock
    {
        return Stock::query()->create([
            'part_id' => $part->id,
            'cell_id' => $place instanceof WarehouseCell ? $place->id : null,
            'place_description_id' => $place instanceof PlaceDescription ? $place->id : null,
            'quantity' => $quantity,
        ]);
    }
}
