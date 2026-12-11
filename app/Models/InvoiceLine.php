<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row of the invoice's file (orders' db.md § 3): its order (by `ORDER NO`), that order's line (by the code), the price
 * and amount in the currency's minor units. An ignored row (D-AS-12) is kept, shown disabled, counted nowhere.
 */
#[Fillable(['invoice_id', 'row_no', 'order_id', 'order_line_id', 'part_id', 'is_ignored', 'code', 'description', 'quantity',
    'unit_price', 'amount', 'case_no', 'package_no', 'remark'])]
class InvoiceLine extends Model
{
    protected function casts(): array
    {
        return ['is_ignored' => 'boolean', 'quantity' => 'decimal:3', 'unit_price' => 'integer', 'amount' => 'integer', 'row_no' => 'integer'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderLine(): BelongsTo
    {
        return $this->belongsTo(OrderLine::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }
}
