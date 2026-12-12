<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A line of a sale: the part, the place it left from (null once that place was emptied), quantity × price = amount. Never edited. */
#[Fillable(['sale_id', 'part_id', 'stock_id', 'quantity', 'price', 'amount'])]
class SaleLine extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'price' => 'integer', 'amount' => 'integer'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    public function returnLines(): HasMany
    {
        return $this->hasMany(SaleReturnLine::class);
    }
}
