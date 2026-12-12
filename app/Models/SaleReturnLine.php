<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line of a return: the sale line it comes back from, the quantity, the amount at the sale's price; a good one went back to
 * stock with no place, a broken one carries its write-off (`write_off_id`, reason `damaged`). Never edited.
 */
#[Fillable(['sale_return_id', 'sale_line_id', 'part_id', 'quantity', 'amount', 'write_off_id'])]
class SaleReturnLine extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'amount' => 'integer'];
    }

    public function saleReturn(): BelongsTo
    {
        return $this->belongsTo(SaleReturn::class);
    }

    public function saleLine(): BelongsTo
    {
        return $this->belongsTo(SaleLine::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function writeOff(): BelongsTo
    {
        return $this->belongsTo(WriteOff::class);
    }
}
