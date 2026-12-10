<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A part's quantity in one place — a cell or a described place, never both, never below zero (db.md § 4). */
#[Table('stock')]
#[Fillable(['part_id', 'cell_id', 'place_description_id', 'quantity'])]
class Stock extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function cell(): BelongsTo
    {
        return $this->belongsTo(WarehouseCell::class, 'cell_id');
    }

    public function description(): BelongsTo
    {
        return $this->belongsTo(PlaceDescription::class, 'place_description_id');
    }
}
