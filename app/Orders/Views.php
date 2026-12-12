<?php

namespace App\Orders;

use App\Models\Order;

/** The orders' rows other sections draw (props shaping only): what each screen needs, nothing more. */
final class Views
{
    /**
     * The orders a part may still be attached to (B-ORDER-9): `draft` or `waiting`, newest first, each with its supplier and
     * its lines' count — S6's step 2 (any supplier) and the general «Մնացած»'s «Կցել պատվերին» (one supplier, B-REMAIN-9).
     *
     * @return list<array{id: int, number: string, status: string, supplier: ?array{id: int, name: string}, lines: int}>
     */
    public static function attachable(?int $supplierId = null, int $limit = 50): array
    {
        return Order::query()->whereIn('status', Order::EDITABLE)
            ->when($supplierId !== null, fn ($q) => $q->where('supplier_id', $supplierId))
            ->with('supplier:id,name')->withCount('lines')->orderByDesc('id')->limit($limit)->get()
            ->map(fn (Order $o) => [
                'id' => $o->id, 'number' => $o->number, 'status' => $o->status,
                'supplier' => $o->supplier ? ['id' => $o->supplier->id, 'name' => $o->supplier->name] : null,
                'lines' => (int) $o->lines_count,
            ])->values()->all();
    }
}
