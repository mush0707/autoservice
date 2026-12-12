<?php

namespace App\Warehouse\Exit;

use App\Clients\Views as ClientViews;
use App\Models\DamagedItem;
use App\Models\Part;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\WorkOrderPart;
use App\Models\WriteOff;
use App\Warehouse\Quantity;
use App\Warehouse\Stock\StockQueries;

/** The «Ելք» block's rows (W1–W6) and a client's purchases (C3 «Գնումներ»): what each screen draws, nothing more. */
final class Views
{
    /**
     * W1 «Հարցումներ» / W2: a request with its work order, car, part, the quantity asked, and the places holding the part with
     * their free quantity — the fullest first, as the answer prefills (B-EXIT-5).
     *
     * @param  iterable<WorkOrderPart>  $lines  loaded with workOrder.car.model.make, workOrder.client, part
     * @return list<array<string, mixed>>
     */
    public static function requests(iterable $lines): array
    {
        $lines = collect($lines);
        $stock = Stock::query()->whereIn('part_id', $lines->pluck('part_id')->unique()->all())->with(['cell:id,full_code', 'description:id,text'])->get();
        $held = app(StockQueries::class)->reserved($stock->pluck('id')->all());
        $places = $stock->groupBy('part_id');

        return $lines->map(function (WorkOrderPart $l) use ($places, $held) {
            $rows = ($places[$l->part_id] ?? collect())->map(fn (Stock $s) => [
                'stock_id' => $s->id, 'place' => $s->placeLabel(), 'unplaced' => $s->cell_id === null && $s->place_description_id === null,
                'quantity' => Quantity::toMilli($s->quantity), 'free' => Quantity::toMilli($s->quantity) - ($held[$s->id] ?? 0),
            ])->sortByDesc('free')->values();
            $o = $l->workOrder;

            return [
                'id' => $l->id, 'at' => ClientViews::at($l->created_at),
                'work_order' => ['id' => $o->id, 'number' => $o->number, 'status' => $o->status, 'client' => ['id' => $o->client->id, 'name' => $o->client->name]],
                'car' => ['id' => $o->car->id, 'plate' => $o->car->plate, 'make' => $o->car->model?->make?->name, 'model' => $o->car->model?->name],
                'part' => self::part($l->part),
                'quantity' => Quantity::human(Quantity::toMilli($l->quantity)), 'price' => $l->price,
                'free' => Quantity::human(max(0, $rows->sum('free'))),
                'places' => $rows->map(fn ($r) => [...$r, 'quantity' => Quantity::human($r['quantity']), 'free' => Quantity::human(max(0, $r['free']))])->all(),
            ];
        })->all();
    }

    /** @return array<string, mixed> a sale's row (W1 «Վաճառք», W6, C3) — loaded with client, workOrder, user */
    public static function sale(Sale $s): array
    {
        return [
            'id' => $s->id, 'number' => $s->number, 'total' => $s->total, 'at' => ClientViews::at($s->created_at), 'who' => (string) $s->user?->name,
            'client' => ['id' => $s->client->id, 'name' => $s->client->name],
            'work_order' => $s->workOrder ? ['id' => $s->workOrder->id, 'number' => $s->workOrder->number] : null,
        ];
    }

    /** @return array<string, mixed> a return's row — loaded with sale, client, user, lines */
    public static function saleReturn(SaleReturn $r): array
    {
        return [
            'id' => $r->id, 'number' => $r->number, 'at' => ClientViews::at($r->created_at), 'who' => (string) $r->user?->name, 'note' => $r->note,
            'sale' => ['id' => $r->sale->id, 'number' => $r->sale->number],
            'client' => ['id' => $r->client->id, 'name' => $r->client->name],
            'total' => (int) $r->lines->sum('amount'),
        ];
    }

    /**
     * W4: a sale with its lines, what came back of each and what may still come back.
     *
     * @return array<string, mixed>
     */
    public static function saleWithLines(Sale $sale): array
    {
        $sale->loadMissing(['client', 'workOrder.car:id,plate', 'user', 'lines.part', 'lines.stock.cell:id,full_code', 'lines.stock.description:id,text', 'returns.lines', 'returns.user', 'returns.client', 'returns.sale']);
        $back = ReturnService::returned($sale->lines->pluck('id')->all());

        return [
            ...self::sale($sale),
            'plate' => $sale->workOrder?->car?->plate,
            'lines' => $sale->lines->map(fn (SaleLine $l) => [
                'id' => $l->id, 'part' => self::part($l->part), 'place' => $l->stock?->placeLabel(),
                'quantity' => Quantity::human(Quantity::toMilli($l->quantity)), 'price' => $l->price, 'amount' => $l->amount,
                'returned' => Quantity::human($back[$l->id] ?? 0),
                'returnable' => Quantity::human(max(0, Quantity::toMilli($l->quantity) - ($back[$l->id] ?? 0))),
            ])->all(),
            'returns' => $sale->returns->map(fn (SaleReturn $r) => self::saleReturn($r))->all(),
        ];
    }

    /** @return array<string, mixed> a write-off's row (W1 «Դուրսգրում», W6) — loaded with part, stock, user, damagedItem */
    public static function writeOff(WriteOff $w): array
    {
        return [
            'id' => $w->id, 'at' => ClientViews::at($w->created_at), 'who' => (string) $w->user?->name,
            'part' => self::part($w->part), 'place' => $w->stock?->placeLabel(), 'quantity' => Quantity::human(Quantity::toMilli($w->quantity)),
            'reason' => $w->reason, 'note' => $w->note, 'damaged_item_id' => $w->damaged_item_id,
        ];
    }

    /**
     * W5: the orders' damaged items not written off yet (D-AS-6 (2)), each with what is left — offered with «Դուրս գրել».
     *
     * @return list<array<string, mixed>>
     */
    public static function damagedOpen(int $limit = 50): array
    {
        $items = self::damagedOpenQuery()->with(['part', 'invoiceLine.invoice:id,number'])->orderBy('id')->limit($limit)->get();
        $left = WriteOffService::damagedLeft($items->pluck('id')->all());

        return $items->map(fn (DamagedItem $d) => [
            'id' => $d->id, 'part' => self::part($d->part), 'invoice' => $d->invoiceLine?->invoice?->number,
            'quantity' => Quantity::human(Quantity::toMilli($d->quantity)), 'left' => Quantity::human($left[$d->id]),
        ])->all();
    }

    /**
     * W6 / B-028: a part's sales, returns and write-offs, newest first (the last `$limit`): the kind, its number (a sale's or a
     * return's; a write-off has its id), the sale it belongs to (the link opens the sale's window), the quantity, whether a
     * returned part came back broken, the write-off's reason, who and when.
     *
     * @return list<array<string, mixed>>
     */
    public static function partMovements(int $partId, int $limit = 30, bool $withClient = true): array
    {
        $sold = SaleLine::query()->where('sale_lines.part_id', $partId)->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
            ->leftJoin('users', 'users.id', '=', 'sales.user_id')->leftJoin('clients', 'clients.id', '=', 'sales.client_id')
            ->orderByDesc('sales.created_at')->orderByDesc('sale_lines.id')->limit($limit)
            ->get(['sale_lines.id', 'sale_lines.quantity', 'sales.id as sale_id', 'sales.number', 'sales.created_at', 'users.name as who', 'clients.name as client'])
            ->map(fn ($r) => ['kind' => 'sale', 'from_stock' => true, 'key' => 'sale-'.$r->id, 'number' => $r->number, 'sale_id' => $r->sale_id, 'quantity' => Quantity::human(Quantity::toMilli((string) $r->quantity)),
                'client' => $r->client, 'broken' => null, 'reason' => null, 'who' => (string) $r->who, 'ts' => (string) $r->created_at, 'at' => ClientViews::at(\Illuminate\Support\Carbon::parse($r->created_at))]);
        $back = \App\Models\SaleReturnLine::query()->where('sale_return_lines.part_id', $partId)->join('sale_returns', 'sale_returns.id', '=', 'sale_return_lines.sale_return_id')
            ->leftJoin('users', 'users.id', '=', 'sale_returns.user_id')->leftJoin('clients', 'clients.id', '=', 'sale_returns.client_id')
            ->orderByDesc('sale_returns.created_at')->orderByDesc('sale_return_lines.id')->limit($limit)
            ->get(['sale_return_lines.id', 'sale_return_lines.quantity', 'sale_return_lines.write_off_id', 'sale_returns.sale_id', 'sale_returns.number', 'sale_returns.created_at', 'users.name as who', 'clients.name as client'])
            ->map(fn ($r) => ['kind' => 'return', 'from_stock' => $r->write_off_id === null, 'key' => 'return-'.$r->id, 'number' => $r->number, 'sale_id' => $r->sale_id, 'quantity' => Quantity::human(Quantity::toMilli((string) $r->quantity)),
                'client' => $r->client, 'broken' => $r->write_off_id !== null, 'reason' => null, 'who' => (string) $r->who, 'ts' => (string) $r->created_at, 'at' => ClientViews::at(\Illuminate\Support\Carbon::parse($r->created_at))]);
        $gone = WriteOff::query()->where('write_offs.part_id', $partId)->leftJoin('users', 'users.id', '=', 'write_offs.user_id')
            ->orderByDesc('write_offs.created_at')->orderByDesc('write_offs.id')->limit($limit)
            ->get(['write_offs.id', 'write_offs.quantity', 'write_offs.reason', 'write_offs.damaged_item_id', 'write_offs.created_at', 'users.name as who'])
            ->map(fn ($r) => ['kind' => 'write_off', 'from_stock' => $r->damaged_item_id === null, 'key' => 'write_off-'.$r->id, 'number' => null, 'id' => $r->id, 'sale_id' => null, 'quantity' => Quantity::human(Quantity::toMilli((string) $r->quantity)),
                'client' => null, 'broken' => null, 'reason' => $r->reason, 'who' => (string) $r->who, 'ts' => (string) $r->getRawOriginal('created_at'), 'at' => ClientViews::at($r->created_at)]);

        // a client's name only to one whose keys show clients or sales (the part's page is `warehouse.view`'s)
        return $sold->concat($back)->concat($gone)->sortByDesc('ts')->take($limit)
            ->map(fn (array $m) => ['client' => $withClient ? $m['client'] : null] + array_diff_key($m, ['ts' => true]))->values()->all();
    }

    /** How many of the orders' damaged items still wait for a write-off (the tab's count — B-029). */
    public static function damagedOpenCount(): int
    {
        return self::damagedOpenQuery()->count();
    }

    /** @return \Illuminate\Database\Eloquent\Builder<DamagedItem> */
    private static function damagedOpenQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return DamagedItem::query()
            ->whereRaw('damaged_items.quantity > coalesce((select sum(w.quantity) from write_offs w where w.damaged_item_id = damaged_items.id), 0)');
    }

    /** @return array{id: int, name_hy: string, name_en: ?string, oem_code: ?string, unit: string} */
    public static function part(Part $p): array
    {
        return ['id' => $p->id, 'name_hy' => $p->name_hy, 'name_en' => $p->name_en, 'oem_code' => $p->oem_code, 'unit' => $p->unit];
    }

    /** @return array{sales: list<array<string, mixed>>, returns: list<array<string, mixed>>} a client's purchases (C3 «Գնումներ», B-CLIENT-10) */
    public static function purchases(int $clientId): array
    {
        return [
            'sales' => Sale::query()->where('client_id', $clientId)->with(['client', 'workOrder:id,number', 'user:id,name'])->orderByDesc('id')->get()
                ->map(fn (Sale $s) => self::sale($s))->all(),
            'returns' => SaleReturn::query()->where('client_id', $clientId)->with(['client', 'sale:id,number', 'user:id,name', 'lines'])->orderByDesc('id')->get()
                ->map(fn (SaleReturn $r) => self::saleReturn($r))->all(),
        ];
    }
}
