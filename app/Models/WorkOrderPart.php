<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A part of a work order — **a request to the warehouse** (S4, D-AS-24): the quantity asked, the price (the part's sale price at
 * adding, editable), `requested` until the warehouse answers (AS-021: `answered` with `issued_quantity`); missing = quantity −
 * issued, kept after the order closes (D-AS-25 (6)).
 */
#[Fillable(['work_order_id', 'part_id', 'quantity', 'price', 'status', 'issued_quantity', 'order_line_id'])]
class WorkOrderPart extends Model
{
    public const REQUESTED = 'requested';

    public const ANSWERED = 'answered';

    protected $attributes = ['status' => self::REQUESTED, 'issued_quantity' => '0.000'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'issued_quantity' => 'decimal:3', 'price' => 'integer'];
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    /** What the warehouse holds for it on the shelves until the handover (W2). */
    public function reservations(): HasMany
    {
        return $this->hasMany(StockReservation::class)->orderBy('id');
    }

    public function orderLine(): BelongsTo
    {
        return $this->belongsTo(OrderLine::class);
    }
}
