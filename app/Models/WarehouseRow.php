<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/** A row (շարք) — KKTK's StorageSection: a code unique in its warehouse («A»), a name. */
#[Fillable(['warehouse_id', 'code', 'name', 'is_active'])]
class WarehouseRow extends Model
{
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function racks(): HasMany
    {
        return $this->hasMany(WarehouseRack::class, 'row_id');
    }

    public function cells(): HasManyThrough
    {
        return $this->hasManyThrough(WarehouseCell::class, WarehouseRack::class, 'row_id', 'rack_id');
    }
}
