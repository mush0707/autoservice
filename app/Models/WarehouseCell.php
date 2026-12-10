<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A cell (բջիջ) — KKTK's StorageCell without its sizes (D-PX-967): a code in its rack, the full code «A-03-12». */
#[Fillable(['warehouse_id', 'rack_id', 'code', 'full_code', 'is_active'])]
class WarehouseCell extends Model
{
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function rack(): BelongsTo
    {
        return $this->belongsTo(WarehouseRack::class, 'rack_id');
    }

    public function stock(): HasMany
    {
        return $this->hasMany(Stock::class, 'cell_id');
    }

    /** A part may be put here only while the cell, its rack and its row are all switched on. */
    public function isUsable(): bool
    {
        $this->loadMissing('rack.row');

        return $this->is_active && $this->rack->is_active && $this->rack->row->is_active;
    }
}
