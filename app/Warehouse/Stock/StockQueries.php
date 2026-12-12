<?php

namespace App\Warehouse\Stock;

use App\Models\Part;
use App\Models\Stock;
use App\Models\StockReservation;
use App\Warehouse\Quantity;
use Illuminate\Support\Facades\DB;

/**
 * What lies where (scenarios A7, D4, D5): a part's places and total, the parts' totals, the low-stock list — and what of it is
 * free (AS-021, B-STOCK-27): a place's quantity less its open reservations (`stock_reservations`, W2).
 */
final class StockQueries
{
    /**
     * Every place of the part with its quantity, and the total (D4). The «no place» row (received, not placed yet — O12) comes
     * first, with neither a cell nor a description and `unplaced` true.
     *
     * Each place also says what is held there for work orders (`reserved`) and what is `free` (B-STOCK-27).
     *
     * @return array{total: string, free: string, places: list<array{id: int, quantity: string, reserved: string, free: string, unplaced: bool, cell: ?array{id: int, full_code: string}, description: ?array{id: int, text: string}}>}
     */
    public function placesOf(Part $part): array
    {
        $rows = Stock::query()->where('part_id', $part->id)->with(['cell:id,full_code', 'description:id,text'])->get()
            ->sortBy(fn (Stock $s) => [$s->cell !== null ? 1 : ($s->description !== null ? 2 : 0), $s->cell?->full_code ?? $s->description?->text ?? ''])->values();
        $reserved = $this->reserved($rows->pluck('id')->all());
        $free = fn (Stock $s) => Quantity::toMilli($s->quantity) - ($reserved[$s->id] ?? 0);

        return [
            'total' => Quantity::human($rows->sum(fn (Stock $s) => Quantity::toMilli($s->quantity))),
            'free' => Quantity::human($rows->sum($free)),
            'places' => $rows->map(fn (Stock $s) => [
                'id' => $s->id,
                'quantity' => Quantity::human(Quantity::toMilli($s->quantity)),
                'reserved' => Quantity::human($reserved[$s->id] ?? 0),
                'free' => Quantity::human($free($s)),
                'unplaced' => $s->cell_id === null && $s->place_description_id === null,
                'cell' => $s->cell ? ['id' => $s->cell->id, 'full_code' => $s->cell->full_code] : null,
                'description' => $s->description ? ['id' => $s->description->id, 'text' => $s->description->text] : null,
            ])->all(),
        ];
    }

    /**
     * What lies in a cell or at a description (A7): each part with its codes and quantity.
     *
     * @return list<array<string, mixed>>
     */
    public function contents(string $column, int $id): array
    {
        $rows = Stock::query()->where($column, $id)->with(['part.codes:id,part_id,code', 'part:id,name_hy,name_en,unit,oem_code,brand'])->get();
        $held = $this->reserved($rows->pluck('id')->all());

        return $rows->sortBy(fn (Stock $s) => $s->part->name_hy)->values()
            ->map(fn (Stock $s) => [
                'id' => $s->id,
                'quantity' => Quantity::human(Quantity::toMilli($s->quantity)),
                // B-STOCK-27: what a work order holds here, and what may move
                'reserved' => Quantity::human($held[$s->id] ?? 0),
                'free' => Quantity::human(Quantity::toMilli($s->quantity) - ($held[$s->id] ?? 0)),
                'part' => [
                    'id' => $s->part->id, 'name_hy' => $s->part->name_hy, 'name_en' => $s->part->name_en, 'unit' => $s->part->unit,
                    'brand' => $s->part->brand, 'codes' => $s->part->codes->pluck('code')->all(),
                ],
            ])->all();
    }

    /**
     * O12 «Չդասավորված»: each part's «no place» row — what an invoice brought in and nobody placed yet.
     *
     * @param  list<int>  $partIds
     * @return array<int, array{stock_id: int, quantity: string, free: string}>
     */
    public function unplaced(array $partIds): array
    {
        $rows = Stock::query()->whereIn('part_id', $partIds)->whereNull('cell_id')->whereNull('place_description_id')->get(['id', 'part_id', 'quantity']);
        $held = $this->reserved($rows->pluck('id')->all());

        // B-STOCK-27: «Տեղադրել» offers what is free of it
        return $rows->mapWithKeys(fn (Stock $s) => [$s->part_id => [
            'stock_id' => $s->id, 'quantity' => Quantity::human(Quantity::toMilli($s->quantity)),
            'free' => Quantity::human(Quantity::toMilli($s->quantity) - ($held[$s->id] ?? 0)),
        ]])->all();
    }

    /**
     * The total of each part (D4) in thousandths; a part lying nowhere is 0.
     *
     * @param  list<int>  $partIds
     * @return array<int, int>
     */
    public function totals(array $partIds): array
    {
        $sums = Stock::query()->whereIn('part_id', $partIds)->groupBy('part_id')
            ->get(['part_id', DB::raw('sum(quantity) as total')])->pluck('total', 'part_id');

        return collect($partIds)->mapWithKeys(fn ($id) => [$id => isset($sums[$id]) ? Quantity::toMilli((string) $sums[$id]) : 0])->all();
    }

    /**
     * What the open reservations hold on each stock row (W2), in thousandths; a row with none is left out.
     *
     * @param  list<int>  $stockIds
     * @return array<int, int>
     */
    public function reserved(array $stockIds): array
    {
        if ($stockIds === []) {
            return [];
        }

        return StockReservation::query()->whereIn('stock_id', $stockIds)->groupBy('stock_id')
            ->get(['stock_id', DB::raw('sum(quantity) as held')])
            ->mapWithKeys(fn ($r) => [(int) $r->stock_id => Quantity::toMilli((string) $r->getAttribute('held'))])->all();
    }

    /**
     * The free total of each part (B-STOCK-27): its total less its open reservations, in thousandths.
     *
     * @param  list<int>  $partIds
     * @return array<int, int>
     */
    public function freeTotals(array $partIds): array
    {
        $held = StockReservation::query()->join('stock', 'stock.id', '=', 'stock_reservations.stock_id')
            ->whereIn('stock.part_id', $partIds)->groupBy('stock.part_id')
            ->get(['stock.part_id', DB::raw('sum(stock_reservations.quantity) as held')])
            ->mapWithKeys(fn ($r) => [(int) $r->part_id => Quantity::toMilli((string) $r->getAttribute('held'))]);

        return collect($this->totals($partIds))->map(fn (int $total, int $id) => $total - ($held[$id] ?? 0))->all();
    }

    /**
     * The parts whose total is below their minimum (D5), the furthest below first; archived parts and those with no minimum
     * are left out.
     *
     * @return list<array<string, mixed>>
     */
    public function lowStock(?int $limit = null): array
    {
        $totals = Stock::query()->select('part_id', DB::raw('sum(quantity) as total'))->groupBy('part_id');

        return Part::query()
            ->leftJoinSub($totals, 't', 't.part_id', '=', 'parts.id')
            ->where('parts.is_archived', false)->where('parts.min_stock', '>', 0)
            ->whereRaw('coalesce(t.total, 0) < parts.min_stock')
            ->orderByRaw('coalesce(t.total, 0) / parts.min_stock')->orderBy('parts.name_hy')
            ->with(['kind:id,section_id,name_hy', 'kind.section:id,name_hy'])
            ->when($limit, fn ($q) => $q->limit($limit))
            ->get(['parts.*', DB::raw('coalesce(t.total, 0) as total')])
            ->map(fn (Part $p) => [
                'id' => $p->id, 'name_hy' => $p->name_hy, 'name_en' => $p->name_en, 'oem_code' => $p->oem_code, 'brand' => $p->brand,
                'unit' => $p->unit, 'kind' => $p->kind->name_hy, 'section' => $p->kind->section->name_hy,
                'min_stock' => Quantity::human(Quantity::toMilli($p->min_stock)),
                'total' => Quantity::human(Quantity::toMilli((string) $p->getAttribute('total'))),
                'short' => Quantity::human(Quantity::toMilli($p->min_stock) - Quantity::toMilli((string) $p->getAttribute('total'))),
            ])->all();
    }

    public function lowStockCount(): int
    {
        $totals = Stock::query()->select('part_id', DB::raw('sum(quantity) as total'))->groupBy('part_id');

        return Part::query()->leftJoinSub($totals, 't', 't.part_id', '=', 'parts.id')
            ->where('parts.is_archived', false)->where('parts.min_stock', '>', 0)
            ->whereRaw('coalesce(t.total, 0) < parts.min_stock')->count();
    }
}
