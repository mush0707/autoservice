<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A rack (դարակաշար) — KKTK's StorageShelf: a code unique in its row («03»), a name. */
#[Fillable(['row_id', 'code', 'name', 'is_active'])]
class WarehouseRack extends Model
{
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function row(): BelongsTo
    {
        return $this->belongsTo(WarehouseRow::class, 'row_id');
    }

    public function cells(): HasMany
    {
        return $this->hasMany(WarehouseCell::class, 'rack_id');
    }
}
