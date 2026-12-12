<?php

namespace App\Http\Controllers\Warehouse;

use App\Models\Part;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Models\WarehouseCell;
use App\Warehouse\Library\PartSearch;
use App\Warehouse\Places\DescriptionLibrary;
use App\Warehouse\Quantity;
use App\Warehouse\Stock\StockQueries;
use App\Warehouse\Text;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The three JSON answers the warehouse page fetches while a person types (TR-702): the places' autocomplete (B3), the
 * part search of a picker (C2), the cell search by its code (A8). Everything else is an Inertia page.
 */
final class LookupController
{
    public const LIMIT = 20;

    /** What an empty part search offers (D-AS-27). */
    public const LATEST = 10;

    private static function q(Request $request): string
    {
        return mb_substr(trim((string) $request->query('q', '')), 0, 100);
    }

    public function descriptions(Request $request, DescriptionLibrary $library): JsonResponse
    {
        return response()->json(['data' => $library->suggest(Warehouse::main(), self::q($request))]);
    }

    public function parts(Request $request, PartSearch $search, StockQueries $stock): JsonResponse
    {
        $q = self::q($request);
        $columns = ['id', 'name_hy', 'name_en', 'oem_code', 'brand', 'unit', 'sale_price'];
        // an empty field offers the 10 latest parts, not a search (D-AS-27, B-AUTO-2)
        $parts = ($q === ''
            ? $search->latest(self::LATEST)->get(array_map(fn ($c) => "parts.{$c}", $columns))
            : $search->query(['q' => $q])->limit(self::LIMIT)->get($columns)
        )->load('models.make');
        $ids = $parts->pluck('id')->all();
        $old = $search->oldHits($ids, $q);
        $totals = $stock->totals($ids);
        // S4 / W3: what is free of it — the total less what work orders hold (B-STOCK-27)
        $free = $stock->freeTotals($ids);
        // The entry window's result line (E1, B-STOCK-12: «A-03-12-ում արդեն կա 4 → կդառնա 6») needs what lies where.
        $where = Stock::query()->whereIn('part_id', $ids)->get(['id', 'part_id', 'cell_id', 'place_description_id', 'quantity'])->groupBy('part_id');
        $held = $stock->reserved($where->flatten()->pluck('id')->all());

        return response()->json(['data' => $parts->map(fn (Part $p) => [
            'id' => $p->id, 'name_hy' => $p->name_hy, 'name_en' => $p->name_en, 'oem_code' => $p->oem_code, 'brand' => $p->brand,
            'unit' => $p->unit, 'total' => Quantity::human($totals[$p->id]), 'free' => Quantity::human(max(0, $free[$p->id])), 'sale_price' => $p->sale_price,
            // D-AS-10: found by a code it no longer has («հին կոդ … → …»); a part without its main code cannot be entered
            'old_code' => $old[$p->id] ?? null,
            // the order's part search draws the models it fits as chips (AS-009, the approved design D-AS-14)
            'models' => $p->models->map(fn ($m) => $m->make->name.' '.$m->name)->sort()->values()->all(),
            'places' => ($where[$p->id] ?? collect())->map(fn (Stock $s) => [
                'stock_id' => $s->id, 'cell_id' => $s->cell_id, 'description_id' => $s->place_description_id, 'quantity' => Quantity::human(Quantity::toMilli($s->quantity)),
                'free' => Quantity::human(Quantity::toMilli($s->quantity) - ($held[$s->id] ?? 0)),
            ])->values()->all(),
        ])->all()]);
    }

    /** A8: «a0312», «A-03-1», «03-12» all find A-03-12; only cells a part may be put in (it, its rack and its row on). */
    public function cells(Request $request): JsonResponse
    {
        $code = Text::like(Text::code(self::q($request)));
        $cells = WarehouseCell::query()
            ->join('warehouse_racks', 'warehouse_racks.id', '=', 'warehouse_cells.rack_id')
            ->join('warehouse_rows', 'warehouse_rows.id', '=', 'warehouse_racks.row_id')
            ->where('warehouse_cells.warehouse_id', Warehouse::main()->id)
            ->where('warehouse_cells.is_active', true)->where('warehouse_racks.is_active', true)->where('warehouse_rows.is_active', true)
            ->whereRaw("upper(replace(warehouse_cells.full_code, '-', '')) like ?", ["%{$code}%"])
            ->orderByRaw("CASE WHEN upper(replace(warehouse_cells.full_code, '-', '')) LIKE ? THEN 0 ELSE 1 END", ["{$code}%"])
            ->orderBy('warehouse_cells.full_code')
            ->limit(self::LIMIT)
            ->get(['warehouse_cells.id', 'warehouse_cells.full_code']);

        return response()->json(['data' => $cells->map(fn ($c) => ['id' => $c->id, 'full_code' => $c->full_code])->all()]);
    }
}
