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
        $sale->loadMissing(['client', 'workOrder', 'user', 'lines.part', 'lines.stock', 'returns.lines', 'returns.user', 'returns.client', 'returns.sale']);
        $back = ReturnService::returned($sale->lines->pluck('id')->all());

        return [
            ...self::sale($sale),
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
    public static function damagedOpen(): array
    {
        $items = DamagedItem::query()
            ->whereRaw('damaged_items.quantity > coalesce((select sum(w.quantity) from write_offs w where w.damaged_item_id = damaged_items.id), 0)')
            ->with(['part', 'invoiceLine.invoice:id,number'])->orderBy('id')->get();
        $left = WriteOffService::damagedLeft($items->pluck('id')->all());

        return $items->filter(fn (DamagedItem $d) => ($left[$d->id] ?? 0) > 0)->values()->map(fn (DamagedItem $d) => [
            'id' => $d->id, 'part' => self::part($d->part), 'invoice' => $d->invoiceLine?->invoice?->number,
            'quantity' => Quantity::human(Quantity::toMilli($d->quantity)), 'left' => Quantity::human($left[$d->id]),
        ])->all();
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
