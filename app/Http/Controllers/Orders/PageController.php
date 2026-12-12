<?php

namespace App\Http\Controllers\Orders;

use App\Models\DamagedItem;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\OrderLine;
use App\Models\OrderScenario;
use App\Models\OrderStatusChange;
use App\Models\Part;
use App\Models\Supplier;
use App\Orders\OrderService;
use App\Orders\RemainingService;
use App\Warehouse\Price\PriceService;
use App\Warehouse\Quantity;
use App\Warehouse\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Պատվերներ' Inertia answers (O1, O2 / O3, O5, O8, O10 — the pages AS-009 draws): the list with its filters and the page's
 * counts, the order's form, one order, one invoice, the general «Մնացած». Each prop is what the screen draws.
 * Every viewer with `orders.view` sees the invoice's prices (D-AS-13 Q3).
 */
final class PageController
{
    public const PER_PAGE = 25;

    public function __construct(private RemainingService $remaining) {}

    /** O1: newest first, paginated; filters status / supplier / scenario; one search over our number, the supplier's and the invoice's. */
    public function index(Request $request): Response
    {
        return Inertia::render('Orders/Index', $this->listProps($request));
    }

    /** O10: the list's page with the general «Մնացած» opened — over every order in an invoice, filtered by supplier (`?supplier=`). */
    public function remaining(Request $request): Response
    {
        $supplier = $request->integer('supplier') ?: null;

        return Inertia::render('Orders/Index', [
            ...$this->listProps($request),
            // O10's «Կցել պատվերին» (AS-023, B-REMAIN-9): the drafts and waiting orders the picked lines may join
            'remaining' => ['supplier' => $supplier, 'lines' => $lines = $this->remaining->list(null, $supplier), 'orders' => self::attachableFor($lines)],
        ]);
    }

    /**
     * O10's «Կցել պատվերին»: each remaining line's supplier's drafts and waiting orders, up to 50 each (B-REMAIN-9).
     *
     * @param  iterable<array<string, mixed>>  $lines
     * @return list<array<string, mixed>>
     */
    private static function attachableFor(iterable $lines): array
    {
        $ids = collect($lines)->map(fn ($l) => data_get($l, 'supplier.id'))->filter()->unique()->values();

        return $ids->flatMap(fn ($id) => \App\Orders\Views::attachable([(int) $id]))->values()->all();
    }

    /** O2: the new order's form — a page of its own (the approved design: the lines need the width and a draft its address). */
    public function create(): Response
    {
        return Inertia::render('Orders/Form', [
            'order' => null,
            'suppliers' => self::activeSuppliers(null),
            'scenarios' => OrderScenario::query()->orderBy('id')->get(['id', 'key', 'name_hy', 'name_en']),
        ]);
    }

    /** O3: the form of a draft or a waiting order; any other status is read-only — back to its page. */
    public function edit(Order $order): Response|RedirectResponse
    {
        if (! in_array($order->status, Order::EDITABLE, true)) {
            return redirect()->route('orders.show', $order);
        }
        $order->load(['scenario', 'supplier', 'lines.part' => fn ($q) => $q->select('id', 'name_hy', 'name_en', 'oem_code', 'unit')->with('models.make')]);

        return Inertia::render('Orders/Form', [
            'order' => [
                ...self::orderRow($order, null),
                'lines' => $order->lines->map(fn (OrderLine $l) => [
                    'id' => $l->id, 'part' => self::part($l->part), 'quantity' => Quantity::human(Quantity::toMilli($l->quantity)),
                ])->all(),
            ],
            'suppliers' => self::activeSuppliers($order->supplier_id),
            'scenarios' => OrderScenario::query()->orderBy('id')->get(['id', 'key', 'name_hy', 'name_en']),
        ]);
    }

    /** O5: the header, the steps with the history, the lines with the invoice's price, the files, its «Մնացած». */
    public function show(Order $order): Response
    {
        $order->load(['scenario', 'supplier', 'creator:id,name', 'lines.part' => fn ($q) => $q->select('id', 'name_hy', 'name_en', 'oem_code', 'unit')->with('models.make'), 'lines.carriedTo.order:id,number']);
        $invoice = $order->invoice();
        $prices = InvoiceLine::query()->where('order_id', $order->id)->where('is_ignored', false)->orderBy('row_no')->get()->groupBy('order_line_id');
        // what «Ստացված» set aside as damaged, per line (the page's red badge under «Հաստատված», AS-009)
        $lineOf = $prices->flatten(1)->pluck('order_line_id', 'id');
        $damaged = DamagedItem::query()->whereIn('invoice_line_id', $lineOf->keys())->get()
            ->groupBy(fn (DamagedItem $d) => $lineOf[$d->invoice_line_id]);

        return Inertia::render('Orders/Show', [
            'order' => [
                ...self::orderRow($order, $invoice),
                'cancel_reason' => $order->cancel_reason,
                'created_by' => $order->creator?->name,
                'lines' => $order->lines->map(fn (OrderLine $l) => [
                    'id' => $l->id,
                    'part' => self::part($l->part),
                    'quantity' => Quantity::human(Quantity::toMilli($l->quantity)),
                    'damaged' => isset($damaged[$l->id]) ? Quantity::human($damaged[$l->id]->sum(fn (DamagedItem $d) => Quantity::toMilli($d->quantity))) : null,
                    'confirmed' => Quantity::human(Quantity::toMilli($l->confirmed_quantity)),
                    'remaining' => Quantity::human($l->is_filled ? 0 : RemainingService::remainingMilli($l)),
                    'is_filled' => $l->is_filled,
                    'carried_to' => $l->carriedTo ? ['id' => $l->carriedTo->order->id, 'number' => $l->carriedTo->order->number] : null,
                    // the invoice's price for it (D-AS-10 (4)): the first row's unit price, the rows' amount
                    'price' => isset($prices[$l->id]) ? [
                        'unit_price' => $prices[$l->id]->first()->unit_price, 'amount' => $prices[$l->id]->sum('amount'), 'currency' => $invoice?->currency,
                    ] : null,
                ])->all(),
                'history' => OrderStatusChange::query()->where('order_id', $order->id)->with('user:id,name')->orderBy('id')->get()
                    ->map(fn (OrderStatusChange $c) => [
                        'id' => $c->id, 'from' => $c->from_status, 'to' => $c->to_status, 'who' => (string) $c->user?->name, 'at' => self::at($c->created_at),
                    ])->all(),
                'files' => OrderFile::query()->where('order_id', $order->id)->with('user:id,name')->orderBy('id')->get()
                    ->map(fn (OrderFile $f) => [
                        'id' => $f->id, 'kind' => $f->kind, 'original_name' => $f->original_name, 'size' => $f->size, 'who' => (string) $f->user?->name, 'at' => self::at($f->created_at),
                    ])->all(),
            ],
            'remaining' => in_array($order->status, Order::INVOICED, true) ? $this->remaining->list($order->id) : [],
        ]);
    }

    /** O8: the invoice — its orders, every row (ignored ones with their reason), the totals of what counts, the damaged. */
    public function invoice(Invoice $invoice): Response
    {
        $invoice->load(['supplier:id,name', 'uploader:id,name']);
        $rows = InvoiceLine::query()->where('invoice_id', $invoice->id)->with(['part:id,name_hy,name_en,oem_code,unit', 'order:id,number,status'])
            ->orderBy('row_no')->orderBy('id')->get();
        $kept = $rows->where('is_ignored', false);
        $orders = Order::query()->whereKey($kept->pluck('order_id')->unique())->orderBy('id')->get(['id', 'number', 'supplier_order_no', 'status']);
        $damaged = DamagedItem::query()->whereIn('invoice_line_id', $rows->pluck('id'))->get()->groupBy('invoice_line_id');
        // the parts each order of an ignored row has a line of: a fraction is the reason only for a row of its own line
        $ordered = OrderLine::query()->whereIn('order_id', $rows->where('is_ignored', true)->pluck('order_id')->filter()->unique())
            ->get(['order_id', 'part_id'])->map(fn (OrderLine $l) => $l->order_id.':'.$l->part_id)->flip();

        return Inertia::render('Orders/Invoice', [
            'invoice' => [
                'id' => $invoice->id, 'number' => $invoice->number, 'currency' => $invoice->currency, 'status' => $invoice->status,
                'supplier' => ['id' => $invoice->supplier->id, 'name' => $invoice->supplier->name],
                'original_name' => $invoice->original_name, 'uploaded_by' => $invoice->uploader?->name, 'at' => self::at($invoice->created_at),
                'size' => self::fileSize($invoice->file_path),
                // the steps line's who / when (O8): an invoice's step moves all its orders at once, so its first order's changes tell it
                'history' => OrderStatusChange::query()->whereIn('order_id', $orders->pluck('id'))->whereIn('to_status', Order::INVOICED)
                    ->with('user:id,name')->orderBy('id')->get()->unique('to_status')
                    ->map(fn (OrderStatusChange $c) => ['to' => $c->to_status, 'who' => (string) $c->user?->name, 'at' => self::at($c->created_at)])->values()->all(),
                'orders' => $orders->map(fn (Order $o) => ['id' => $o->id, 'number' => $o->number, 'supplier_order_no' => $o->supplier_order_no, 'status' => $o->status])->all(),
                'lines' => $rows->map(fn (InvoiceLine $l) => [
                    'id' => $l->id, 'row_no' => $l->row_no, 'code' => $l->code, 'description' => $l->description,
                    'quantity' => Quantity::human(Quantity::toMilli($l->quantity)), 'unit_price' => $l->unit_price, 'amount' => $l->amount,
                    'case_no' => $l->case_no, 'package_no' => $l->package_no, 'remark' => $l->remark,
                    'is_ignored' => $l->is_ignored,
                    'reason' => ! $l->is_ignored ? null : match (true) {
                        $l->order_id === null => __('app.orders.ignored.order_not_ours'),
                        // D-AS-16 (B-INVOICE-11): the row's part is known and counted whole, its quantity is not — that is the reason
                        $l->part !== null && isset($ordered[$l->order_id.':'.$l->part_id]) && ! Quantity::fits(Quantity::toMilli($l->quantity), $l->part->unit) => __('app.orders.ignored.quantity_whole', ['unit' => __('app.units.'.$l->part->unit)]),
                        default => __('app.orders.ignored.code_unmatched', ['order' => $l->order?->number]),
                    },
                    'order' => $l->order ? ['id' => $l->order->id, 'number' => $l->order->number] : null,
                    'part' => $l->part ? ['id' => $l->part->id, 'name_hy' => $l->part->name_hy, 'name_en' => $l->part->name_en, 'oem_code' => $l->part->oem_code, 'unit' => $l->part->unit] : null,
                    'damaged' => isset($damaged[$l->id]) ? Quantity::human($damaged[$l->id]->sum(fn (DamagedItem $d) => Quantity::toMilli($d->quantity))) : null,
                ])->all(),
                'totals' => [
                    'rows' => $kept->count(), 'ignored' => $rows->count() - $kept->count(),
                    'quantity' => Quantity::human($kept->sum(fn (InvoiceLine $l) => Quantity::toMilli($l->quantity))),
                    'amount' => (int) $kept->sum('amount'),
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function listProps(Request $request): array
    {
        $filters = [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100),
            'status' => in_array($request->query('status'), Order::STATUSES, true) ? $request->query('status') : null,
            'supplier' => $request->integer('supplier') ?: null,
            'scenario' => $request->integer('scenario') ?: null,
        ];
        $page = $this->search($filters)->with(['scenario', 'supplier:id,name'])->withCount('lines')
            ->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();
        $ids = $page->getCollection()->pluck('id')->all();
        $invoices = self::invoicesOf($ids);
        $counts = $this->remaining->counts($ids);
        $manages = $request->user()->hasPermission('suppliers.manage');

        return [
            'filters' => $filters,
            'orders' => $page->through(fn (Order $o) => [
                ...self::orderRow($o, $invoices[$o->id] ?? null),
                'lines_count' => $o->lines_count,
                'remaining_count' => $counts[$o->id] ?? 0,
            ]),
            'statuses' => Order::STATUSES,
            'scenarios' => OrderScenario::query()->orderBy('id')->get(['id', 'key', 'name_hy', 'name_en']),
            // the filter's list (every supplier, the archived marked); the contacts only for the suppliers' window (O11)
            'suppliers' => Supplier::query()->withCount('orders')->orderBy('name')->get()
                ->map(fn (Supplier $s) => ['id' => $s->id, 'name' => $s->name, 'is_active' => $s->is_active, ...($manages ? [
                    'country' => $s->country, 'phone' => $s->phone, 'email' => $s->email, 'note' => $s->note, 'orders' => $s->orders_count,
                ] : [])])->all(),
            // the filters' counts (the design's dropdowns): each filter's options counted under the search and the other filters
            'counts' => [
                'status' => $this->facet($filters, 'status'),
                'supplier' => $this->facet($filters, 'supplier', 'supplier_id'),
                'scenario' => $this->facet($filters, 'scenario', 'scenario_id'),
            ],
            // the general «Մնացած» button's count (O10)
            'remainingCount' => $this->remaining->query()->count(),
        ];
    }

    /** @param array{q: string, status: ?string, supplier: ?int, scenario: ?int} $filters @return array<string|int, int> a filter's value => its orders under the other filters */
    private function facet(array $filters, string $key, ?string $column = null): array
    {
        $column ??= $key;

        return $this->search([...$filters, $key => null])->whereNotNull($column)->groupBy($column)
            ->selectRaw("{$column} as v, count(*) as n")->pluck('n', 'v')->map(fn ($n) => (int) $n)->all();
    }

    /** @param array{q: string, status: ?string, supplier: ?int, scenario: ?int} $filters @return Builder<Order> */
    private function search(array $filters): Builder
    {
        $q = Text::clean($filters['q']);

        return Order::query()
            ->when($q !== '', function (Builder $query) use ($q) {
                $like = '%'.Text::like(mb_strtolower($q)).'%';
                $query->where(fn (Builder $w) => $w->whereRaw('lower(number) like ?', [$like])
                    ->orWhereRaw('lower(supplier_order_no) like ?', [$like])
                    ->orWhereIn('id', InvoiceLine::query()->select('invoice_lines.order_id')->where('invoice_lines.is_ignored', false)
                        ->join('invoices', 'invoices.id', '=', 'invoice_lines.invoice_id')->whereRaw('lower(invoices.number) like ?', [$like])));
            })
            ->when($filters['status'], fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filters['supplier'], fn (Builder $query, $supplier) => $query->where('supplier_id', $supplier))
            ->when($filters['scenario'], fn (Builder $query, $scenario) => $query->where('scenario_id', $scenario));
    }

    /** @param list<int> $orderIds @return array<int, Invoice> order id => the invoice that brought it */
    private static function invoicesOf(array $orderIds): array
    {
        $pairs = InvoiceLine::query()->whereIn('order_id', $orderIds)->where('is_ignored', false)->distinct()->get(['order_id', 'invoice_id']);
        $invoices = Invoice::query()->whereKey($pairs->pluck('invoice_id')->unique())->get(['id', 'number', 'currency', 'status'])->keyBy('id');

        return $pairs->mapWithKeys(fn ($p) => [$p->order_id => $invoices[$p->invoice_id]])->all();
    }

    /** @return array<string, mixed> an order as the list's row and the page's header draw it */
    private static function orderRow(Order $order, ?Invoice $invoice): array
    {
        return [
            'id' => $order->id, 'number' => $order->number, 'status' => $order->status,
            'scenario' => ['id' => $order->scenario->id, 'key' => $order->scenario->key, 'name_hy' => $order->scenario->name_hy, 'name_en' => $order->scenario->name_en],
            'supplier' => $order->supplier ? ['id' => $order->supplier->id, 'name' => $order->supplier->name] : null,
            'supplier_order_no' => $order->supplier_order_no,
            'invoice' => $invoice ? ['id' => $invoice->id, 'number' => $invoice->number, 'status' => $invoice->status] : null,
            'created_at' => $order->created_at->setTimezone(PriceService::CLOCK)->format('d.m.Y'),
        ];
    }

    /** @return list<array{id: int, name: string, is_active: bool}> the active suppliers, and the order's own when archived */
    private static function activeSuppliers(?int $own): array
    {
        return Supplier::query()->where(fn ($q) => $q->where('is_active', true)->when($own, fn ($w) => $w->orWhere('id', $own)))
            ->orderBy('name')->get(['id', 'name', 'is_active'])
            ->map(fn (Supplier $s) => ['id' => $s->id, 'name' => $s->name, 'is_active' => $s->is_active])->all();
    }

    /** @return array{id: int, name_hy: string, name_en: ?string, oem_code: ?string, unit: string, models: list<string>} */
    private static function part(Part $part): array
    {
        return [
            'id' => $part->id, 'name_hy' => $part->name_hy, 'name_en' => $part->name_en, 'oem_code' => $part->oem_code, 'unit' => $part->unit,
            'models' => $part->relationLoaded('models') ? $part->models->map(fn ($m) => $m->make->name.' '.$m->name)->sort()->values()->all() : [],
        ];
    }

    private static function fileSize(?string $path): ?int
    {
        return $path !== null && Storage::disk(OrderService::DISK)->exists($path) ? Storage::disk(OrderService::DISK)->size($path) : null;
    }

    private static function at(\DateTimeInterface $at): string
    {
        return \Carbon\CarbonImmutable::instance($at)->setTimezone(PriceService::CLOCK)->format('d.m.Y H:i');
    }
}
