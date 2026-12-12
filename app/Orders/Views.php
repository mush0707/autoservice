<?php

namespace App\Orders;

use App\Models\Order;

/** The orders' rows other sections draw (props shaping only): what each screen needs, nothing more. */
final class Views
{
    /**
     * The orders a part may still be attached to (B-ORDER-9): `draft` or `waiting`, newest first, each with its supplier and
     * its lines' count — S6's step 2 (any supplier, the newest `$limit`) and the general «Մնացած»'s «Կցել պատվերին» (the remaining
     * lines' suppliers, `$limit` each — B-REMAIN-9).
     *
     * @return list<array{id: int, number: string, status: string, supplier: ?array{id: int, name: string}, lines: int}>
     */
    /** @param  list<int>|null  $supplierIds  only these suppliers' orders (O10: the suppliers of the remaining lines) */
    public static function attachable(?array $supplierIds = null, int $limit = 50): array
    {
        return Order::query()->whereIn('status', Order::EDITABLE)
            ->when($supplierIds !== null, fn ($q) => $q->whereIn('supplier_id', $supplierIds))
            ->with('supplier:id,name')->withCount('lines')->orderByDesc('id')->limit($limit)->get()
            ->map(fn (Order $o) => [
                'id' => $o->id, 'number' => $o->number, 'status' => $o->status,
                'supplier' => $o->supplier ? ['id' => $o->supplier->id, 'name' => $o->supplier->name] : null,
                'lines' => (int) $o->lines_count,
            ])->values()->all();
    }
}
