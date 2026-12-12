<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A quantity held on its shelf for a work order's request (W2, clients' db.md § 4): it stays in `stock`, nobody else can take
 * it — the place's free quantity is its quantity less its reservations (B-EXIT-3). Open while the row exists: the handover
 * turns it into a sale line, a cancel releases it; both delete it (B-EXIT-8, -9). Never edited.
 */
#[Fillable(['work_order_part_id', 'stock_id', 'quantity', 'user_id', 'created_at'])]
class StockReservation extends Model
{
    public const UPDATED_AT = null;

    protected $dateFormat = 'Y-m-d H:i:sO';

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'created_at' => 'immutable_datetime'];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(WorkOrderPart::class, 'work_order_part_id');
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
