<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A part ordered (orders' db.md § 2): the quantity ordered, the invoice's confirmed quantity, `is_filled` (D-AS-6 (5)) —
 * true when the confirmed covers the ordered or its remaining went into a new order (`carried_to_line_id`).
 */
#[Fillable(['order_id', 'part_id', 'quantity', 'confirmed_quantity', 'is_filled', 'carried_to_line_id'])]
class OrderLine extends Model
{
    protected $attributes = ['confirmed_quantity' => '0.000', 'is_filled' => false];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'confirmed_quantity' => 'decimal:3', 'is_filled' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function carriedTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'carried_to_line_id');
    }

    public function invoiceLines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('row_no');
    }
}
