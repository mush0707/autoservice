<?php

namespace App\Http\Controllers\Warehouse;

use App\Models\Part;
use App\Models\PartCode;
use App\Models\PartSection;
use App\Models\PlaceDescription;
use App\Models\VehicleMake;
use App\Models\Warehouse;
use App\Models\WarehouseCell;
use App\Warehouse\Code\CodeService;
use App\Warehouse\Library\PartSearch;
use App\Warehouse\Library\PartService;
use App\Warehouse\Places\DescriptionLibrary;
use App\Warehouse\Price\PriceService;
use App\Warehouse\Quantity;
use App\Warehouse\Stock\StockQueries;
use App\Warehouse\Structure\StructureService;
use App\Warehouse\Text;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The warehouse page's Inertia answers (TR-703 draws them): its three tabs — Պահեստամասեր (parts), Տեղեր (places),
 * Քիչ մնացորդ (low stock) — and one part's card. Each prop is what the screen draws, nothing more.
 */
final class PageController
{
    public const PER_PAGE = 25;

    /** The header a page's partial reload names the part of the price window with (E2) — a list's row; never the URL (B-BASE-13). */
    public const PRICE_PART = 'X-Price-Part';

    /** The same for the main code's window (K1, D-AS-10). */
    public const CODE_PART = 'X-Code-Part';

    public function __construct(private StockQueries $stock) {}

    /** Scenarios C1, C2, C6, D4 (totals): the library's search with its filters. */
    public function parts(Request $request, PartSearch $search, StructureService $structure): Response
    {
        $filters = [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100),
            'section' => $request->integer('section') ?: null,
            'kind' => $request->integer('kind') ?: null,
            'model' => $request->integer('model') ?: null,
            'archived' => $request->boolean('archived'),
            'nocode' => $request->query('code') === 'none',
            // O12 «Չդասավորված» (AS-008): the parts received with no place yet
            'unplaced' => $request->query('place') === 'none',
        ];
        $page = $search->query($filters)->with(['kind:id,section_id,name_hy', 'kind.section:id,name_hy', 'codes:id,part_id,code', 'models.make'])
            ->paginate(self::PER_PAGE)->withQueryString();
        $ids = $page->getCollection()->pluck('id')->all();
        $totals = $this->stock->totals($ids);
        $old = $search->oldHits($ids, $filters['q']);
        $unplaced = $this->stock->unplaced($ids);

        return Inertia::render('Warehouse/Parts', [
            'filters' => $filters,
            'parts' => $page->through(fn (Part $part) => [
                ...self::partRow($part, $totals[$part->id] ?? 0), 'old_code' => $old[$part->id] ?? null,
                // its «no place» row, the source of «Տեղադրել» — the move window (D3, O12)
                'unplaced' => $unplaced[$part->id] ?? null,
            ]),
            // Q1 (a): the filter «Կոդ չկա» with its count — what it lists under the other filters (B-FILTER-* counts)
            'noCodeCount' => $search->query(['nocode' => true] + $filters)->reorder()->count(),
            // O12: the filter «Չդասավորված» with its count, under the other filters as «Կոդ չկա»'s
            'unplacedCount' => $search->query(['unplaced' => true] + $filters)->reorder()->count(),
            ...$this->library(),
            'lowStockCount' => $this->stock->lowStockCount(),
            'priceHistory' => $this->priceHistory($request, null),
            'codeHistory' => $this->codeHistory($request, null),
            // the entry window's place picker «Ծառից» (E1) — only when it asks
            'tree' => Inertia::optional(fn () => $structure->tree(Warehouse::main())),
        ]);
    }

    /** Scenarios A1, A2, A7, B1: the tree with counts, the descriptions, and the opened cell or description (`?cell=` / `?description=`). */
    public function places(Request $request, StructureService $structure, DescriptionLibrary $descriptions): Response
    {
        $warehouse = Warehouse::main();
        $cell = $request->integer('cell') ? WarehouseCell::query()->where('warehouse_id', $warehouse->id)->find($request->integer('cell')) : null;
        $description = $request->integer('description')
            ? PlaceDescription::query()->where('warehouse_id', $warehouse->id)->find($request->integer('description')) : null;

        return Inertia::render('Warehouse/Places', [
            'warehouse' => ['id' => $warehouse->id, 'name' => $warehouse->name, 'address' => $warehouse->address],
            'tree' => $structure->tree($warehouse),
            'descriptions' => $descriptions->list($warehouse),
            'openCell' => $cell ? [
                'id' => $cell->id, 'full_code' => $cell->full_code, 'is_active' => $cell->is_active,
                'stock' => $this->stock->contents('cell_id', $cell->id),
            ] : null,
            'openDescription' => $description ? [
                'id' => $description->id, 'text' => $description->text,
                'stock' => $this->stock->contents('place_description_id', $description->id),
            ] : null,
            'lowStockCount' => $this->stock->lowStockCount(),
            // a cell's entry window may add a part by its name and kind (E1, Q1 (a)) — for whom keeps the library
            'sections' => $request->user()->hasPermission('warehouse.parts.manage') ? $this->sections() : [],
        ]);
    }

    /** Scenario D5. */
    public function lowStock(): Response
    {
        $parts = $this->stock->lowStock();

        return Inertia::render('Warehouse/LowStock', ['parts' => $parts, 'lowStockCount' => count($parts)]);
    }

    /**
     * Scenarios C4, D4: one part — its fields for the edit form, every place it lies with the quantity, the total.
     * `tree` (the place picker's «Ծառից», D1 / D3 — AS-003) comes only when the page asks for it (a partial reload).
     */
    public function part(Request $request, Part $part, StructureService $structure): Response
    {
        $part->load(['kind:id,section_id,name_hy', 'kind.section:id,name_hy', 'codes', 'models.make']);
        $where = $this->stock->placesOf($part);

        return Inertia::render('Warehouse/Part', [
            'part' => [
                ...self::partRow($part, $this->stock->totals([$part->id])[$part->id]),
                // Every code but the one the form shows as `oem_code` (an import may hold several OEM codes): sent back
                // unchanged, PartService::update() keeps them all.
                'codes' => $part->codes->reject(fn (PartCode $c) => $c->code_norm === Text::code((string) $part->oem_code))
                    ->values()->map(fn (PartCode $c) => ['code' => $c->code, 'type' => $c->type])->all(),
                'model_ids' => $part->models->pluck('id')->all(),
            ],
            'places' => $where['places'],
            // what is not held for a work order (B-STOCK-27); each place says its own `reserved` and `free`
            'free' => $where['free'],
            // B-PARTS-12: the orders / invoices naming the part — «Ջնջել» then offers archiving with that reason, no confirm
            'deleteRefused' => ($refs = PartService::namedIn($part->id)) === null ? null : __('app.warehouse.part_in_orders', ['refs' => $refs]),
            ...$this->library(),
            'tree' => Inertia::optional(fn () => $structure->tree(Warehouse::main())),
            'priceHistory' => $this->priceHistory($request, $part),
            'codeHistory' => $this->codeHistory($request, $part),
            // W6 / B-028 (AS-023): its sales, returns and write-offs in its movements
            'movements' => fn () => \App\Warehouse\Exit\Views::partMovements($part->id,
                withClient: (bool) ($request->user()?->hasPermission('clients.view') || $request->user()?->hasPermission('warehouse.exit'))),
        ]);
    }

    /**
     * The sale price's history (E2, B-PRICE-*): only when the price window asks for it by a partial reload — the part's own,
     * or (on the list) the row's part named by the header.
     */
    private function priceHistory(Request $request, ?Part $part): mixed
    {
        return Inertia::optional(function () use ($request, $part) {
            $part ??= Part::query()->find((int) $request->header(self::PRICE_PART));

            return $part ? ['part_id' => $part->id, 'sale_price' => $part->sale_price, 'rows' => app(PriceService::class)->history($part)] : null;
        });
    }

    /**
     * The main code's history (K1, D-AS-10) — as the price's: only when the code window asks for it by a partial reload.
     * It carries the current code and the part's other codes (a part without a main code may take one of them — K1).
     */
    private function codeHistory(Request $request, ?Part $part): mixed
    {
        return Inertia::optional(function () use ($request, $part) {
            $part ??= Part::query()->find((int) $request->header(self::CODE_PART));
            if (! $part) {
                return null;
            }
            $main = Text::code((string) $part->oem_code);

            return [
                'part_id' => $part->id, 'oem_code' => $part->oem_code, 'brand' => $part->brand,
                'others' => $part->codes()->get()->reject(fn (PartCode $c) => $c->code_norm === $main)
                    ->values()->map(fn (PartCode $c) => ['code' => $c->code, 'type' => $c->type])->all(),
                'rows' => app(CodeService::class)->history($part),
            ];
        });
    }

    /** @return array<string, mixed> one row of the parts' list */
    public static function partRow(Part $part, int $totalMilli): array
    {
        $min = Quantity::toMilli($part->min_stock);

        return [
            'id' => $part->id, 'name_hy' => $part->name_hy, 'name_en' => $part->name_en, 'oem_code' => $part->oem_code,
            'brand' => $part->brand, 'unit' => $part->unit, 'image_url' => $part->image_url, 'sale_price' => $part->sale_price,
            'min_stock' => Quantity::human($min), 'is_archived' => $part->is_archived,
            'kind_id' => $part->kind_id, 'section_id' => $part->kind->section_id, 'kind' => $part->kind->name_hy, 'section' => $part->kind->section->name_hy,
            'all_codes' => $part->codes->pluck('code')->all(),
            'models' => $part->models->map(fn ($m) => ['id' => $m->id, 'name' => $m->make->name.' '.$m->name])->sortBy('name')->values()->all(),
            'total' => Quantity::human($totalMilli),
            'low' => $min > 0 && $totalMilli < $min,
        ];
    }

    /** @return list<array<string, mixed>> the library's sections with their kinds (a filter, the part form, a new part's kind) */
    private function sections(): array
    {
        return PartSection::query()->orderBy('sort')->orderBy('id')->with(['kinds' => fn ($q) => $q->withCount('parts')])->get()
            ->map(fn (PartSection $s) => [
                'id' => $s->id, 'name_hy' => $s->name_hy, 'name_en' => $s->name_en, 'sort' => $s->sort,
                'kinds' => $s->kinds->map(fn ($k) => ['id' => $k->id, 'name_hy' => $k->name_hy, 'name_en' => $k->name_en, 'sort' => $k->sort, 'parts' => $k->parts_count])->all(),
            ])->all();
    }

    /** @return array<string, mixed> the library's lists a filter or a form picks from */
    private function library(): array
    {
        return [
            'sections' => $this->sections(),
            'makes' => VehicleMake::query()->orderBy('name')->with(['models' => fn ($q) => $q->withCount('parts')])->get()
                ->map(fn (VehicleMake $m) => [
                    'id' => $m->id, 'name' => $m->name,
                    'models' => $m->models->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'year_from' => $v->year_from, 'year_to' => $v->year_to, 'parts' => $v->parts_count])->all(),
                ])->all(),
            'units' => Part::UNITS,
            'codeTypes' => PartCode::TYPES,
        ];
    }
}
