<?php

namespace App\Warehouse\Structure;

use App\Models\Stock;
use App\Models\Warehouse;
use App\Models\WarehouseCell;
use App\Models\WarehouseRack;
use App\Models\WarehouseRow;
use App\Warehouse\Quantity;
use App\Warehouse\Refusal;
use App\Warehouse\Text;
use Illuminate\Support\Facades\DB;

/**
 * The warehouse's places (scenarios A1–A6): KKTK's StorageDepthService / StorageDepthRepository lifted as a repair, its
 * department level dropped. A row, a rack or a cell is switched off, never deleted, and not while stock lies in it; a
 * code change that would relabel stock is refused (KKTK refused any update of a non-empty cell).
 */
final class StructureService
{
    /** The most cells one bulk generation makes. */
    public const MAX_CELLS = 500;

    public function updateWarehouse(Warehouse $warehouse, string $name, ?string $address): Warehouse
    {
        $warehouse->update(['name' => Text::clean($name), 'address' => $address === null ? null : Text::clean($address)]);

        return $warehouse;
    }

    public function createRow(Warehouse $warehouse, string $code, ?string $name): WarehouseRow
    {
        $code = Text::structureCode($code);
        $this->refuseTakenRow($warehouse->id, $code);

        return $warehouse->rows()->create(['code' => $code, 'name' => self::name($name)]);
    }

    public function updateRow(WarehouseRow $row, string $code, ?string $name): WarehouseRow
    {
        $code = Text::structureCode($code);

        return DB::transaction(function () use ($row, $code, $name) {
            $row->name = self::name($name);
            if ($code !== $row->code) {
                $this->refuseTakenRow($row->warehouse_id, $code, $row->id);
                $this->refuseRelabel('row_code_holds_stock', $this->occupancy(self::cellsOfRow($row->id)));
                $row->code = $code;
                $row->save();
                $this->rewriteFullCodes(self::cellsOfRow($row->id));
            }
            $row->save();

            return $row;
        });
    }

    public function setRowActive(WarehouseRow $row, bool $active): void
    {
        if (! $active) {
            $this->refuseSwitchOff('row_holds_stock', $this->occupancy(self::cellsOfRow($row->id)));
        }
        $row->update(['is_active' => $active]);
    }

    public function createRack(WarehouseRow $row, string $code, ?string $name): WarehouseRack
    {
        $code = Text::structureCode($code);
        $this->refuseTakenRack($row, $code);

        return $row->racks()->create(['code' => $code, 'name' => self::name($name)]);
    }

    public function updateRack(WarehouseRack $rack, string $code, ?string $name): WarehouseRack
    {
        $code = Text::structureCode($code);

        return DB::transaction(function () use ($rack, $code, $name) {
            $rack->name = self::name($name);
            if ($code !== $rack->code) {
                $this->refuseTakenRack($rack->row, $code, $rack->id);
                $this->refuseRelabel('rack_code_holds_stock', $this->occupancy(self::cellsOfRack($rack->id)));
                $rack->code = $code;
                $rack->save();
                $this->rewriteFullCodes(self::cellsOfRack($rack->id));
            }
            $rack->save();

            return $rack;
        });
    }

    public function setRackActive(WarehouseRack $rack, bool $active): void
    {
        if (! $active) {
            $this->refuseSwitchOff('rack_holds_stock', $this->occupancy(self::cellsOfRack($rack->id)));
        }
        $rack->update(['is_active' => $active]);
    }

    /**
     * Adds the cells `$codes` to the rack (scenario A5); a code the rack already has is skipped and named.
     *
     * @param  list<string>  $codes
     * @return array{created: list<string>, skipped: list<string>} full codes
     */
    public function addCells(WarehouseRack $rack, array $codes): array
    {
        $rack->loadMissing('row');
        $prefix = "{$rack->row->code}-{$rack->code}-";

        return DB::transaction(function () use ($rack, $codes, $prefix) {
            WarehouseRack::query()->whereKey($rack->id)->lockForUpdate()->first();
            $have = WarehouseCell::query()->where('rack_id', $rack->id)->pluck('code')->all();
            $created = $skipped = [];
            foreach ($codes as $code) {
                $code = Text::structureCode($code);
                if ($code === '' || in_array($code, $have, true)) {
                    if ($code !== '' && ! in_array($prefix.$code, $skipped, true)) {
                        $skipped[] = $prefix.$code;
                    }

                    continue;
                }
                WarehouseCell::query()->create([
                    'warehouse_id' => $rack->row->warehouse_id, 'rack_id' => $rack->id, 'code' => $code, 'full_code' => $prefix.$code,
                ]);
                $have[] = $code;
                $created[] = $prefix.$code;
            }

            return ['created' => $created, 'skipped' => $skipped];
        });
    }

    /**
     * The codes «from … to» of a bulk generation: «1 → 12» is 01 … 12 (zero-padded to `$width`).
     *
     * @return list<string>
     */
    public static function cellRange(string $from, string $to, int $width = 2): array
    {
        $a = (int) $from;
        $b = (int) $to;
        if ($b < $a) {
            throw Refusal::on('to', 'range_reversed');
        }
        if ($b - $a + 1 > self::MAX_CELLS) {
            throw Refusal::on('to', 'range_too_long', ['max' => self::MAX_CELLS]);
        }

        return array_map(fn (int $n) => str_pad((string) $n, $width, '0', STR_PAD_LEFT), range($a, $b));
    }

    public function updateCell(WarehouseCell $cell, string $code): WarehouseCell
    {
        $code = Text::structureCode($code);
        if ($code === $cell->code) {
            return $cell;
        }
        $cell->loadMissing('rack.row');
        if (WarehouseCell::query()->where('rack_id', $cell->rack_id)->where('code', $code)->whereKeyNot($cell->id)->exists()) {
            throw Refusal::on('code', 'cell_taken', ['code' => "{$cell->rack->row->code}-{$cell->rack->code}-{$code}"]);
        }
        $this->refuseRelabel('cell_code_holds_stock', $this->occupancy([$cell->id]));
        $cell->update(['code' => $code, 'full_code' => "{$cell->rack->row->code}-{$cell->rack->code}-{$code}"]);

        return $cell;
    }

    public function setCellActive(WarehouseCell $cell, bool $active): void
    {
        if (! $active) {
            $this->refuseSwitchOff('cell_holds_stock', $this->occupancy([$cell->id]));
        }
        $cell->update(['is_active' => $active]);
    }

    /**
     * The warehouse as a tree (scenario A1): rows → racks → cells, each with how many parts lie in it; a cell also with
     * the quantity. Four queries, whatever the size.
     *
     * @return list<array<string, mixed>>
     */
    public function tree(Warehouse $warehouse): array
    {
        $rows = $warehouse->rows()->orderBy('code')->with(['racks' => fn ($q) => $q->orderBy('code'), 'racks.cells' => fn ($q) => $q->orderBy('code')])->get();
        $byCell = Stock::query()->whereNotNull('cell_id')
            ->whereIn('cell_id', WarehouseCell::query()->select('id')->where('warehouse_id', $warehouse->id))
            ->get(['cell_id', 'part_id', 'quantity'])->groupBy('cell_id');

        $parts = fn ($cells) => collect($cells)->flatMap(fn ($c) => ($byCell[$c->id] ?? collect())->pluck('part_id'))->unique()->count();

        return $rows->map(fn (WarehouseRow $row) => [
            'id' => $row->id, 'code' => $row->code, 'name' => $row->name, 'is_active' => $row->is_active,
            'parts' => $parts($row->racks->flatMap->cells),
            'racks' => $row->racks->map(fn (WarehouseRack $rack) => [
                'id' => $rack->id, 'code' => $rack->code, 'name' => $rack->name, 'is_active' => $rack->is_active,
                'parts' => $parts($rack->cells),
                'cells' => $rack->cells->map(fn (WarehouseCell $cell) => [
                    'id' => $cell->id, 'code' => $cell->code, 'full_code' => $cell->full_code, 'is_active' => $cell->is_active,
                    'parts' => ($byCell[$cell->id] ?? collect())->count(),
                    'quantity' => Quantity::human(($byCell[$cell->id] ?? collect())->sum(fn ($s) => Quantity::toMilli($s->quantity))),
                ])->all(),
            ])->all(),
        ])->all();
    }

    /** @return array{cells: int, positions: int} how many of the cells hold stock, and how many (part, cell) rows */
    private function occupancy(iterable $cellIds): array
    {
        $rows = Stock::query()->whereIn('cell_id', $cellIds)->get(['cell_id']);

        return ['cells' => $rows->pluck('cell_id')->unique()->count(), 'positions' => $rows->count()];
    }

    private function refuseSwitchOff(string $key, array $occupancy): void
    {
        if ($occupancy['positions'] > 0) {
            throw Refusal::on('is_active', $key, $occupancy);
        }
    }

    private function refuseRelabel(string $key, array $occupancy): void
    {
        if ($occupancy['positions'] > 0) {
            throw Refusal::on('code', $key, $occupancy);
        }
    }

    private function refuseTakenRow(int $warehouseId, string $code, ?int $except = null): void
    {
        if (WarehouseRow::query()->where('warehouse_id', $warehouseId)->where('code', $code)->when($except, fn ($q) => $q->whereKeyNot($except))->exists()) {
            throw Refusal::on('code', 'row_taken', ['code' => $code]);
        }
    }

    private function refuseTakenRack(WarehouseRow $row, string $code, ?int $except = null): void
    {
        if ($row->racks()->where('code', $code)->when($except, fn ($q) => $q->whereKeyNot($except))->exists()) {
            throw Refusal::on('code', 'rack_taken', ['code' => $code, 'row' => $row->code]);
        }
    }

    /** @param list<int> $cellIds */
    private function rewriteFullCodes(array $cellIds): void
    {
        WarehouseCell::query()->whereKey($cellIds)->with('rack.row')->get()->each(fn (WarehouseCell $cell) => $cell->update([
            'full_code' => "{$cell->rack->row->code}-{$cell->rack->code}-{$cell->code}",
        ]));
    }

    /** @return list<int> */
    private static function cellsOfRow(int $rowId): array
    {
        return WarehouseCell::query()->whereIn('rack_id', WarehouseRack::query()->select('id')->where('row_id', $rowId))->pluck('id')->all();
    }

    /** @return list<int> */
    private static function cellsOfRack(int $rackId): array
    {
        return WarehouseCell::query()->where('rack_id', $rackId)->pluck('id')->all();
    }

    private static function name(?string $name): ?string
    {
        $name = $name === null ? '' : Text::clean($name);

        return $name === '' ? null : $name;
    }
}
