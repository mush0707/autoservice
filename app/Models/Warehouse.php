<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** db.md § 2: the warehouse (one, seeded); KKTK's `storages` without the storekeeper and the departments. */
#[Fillable(['name', 'address', 'is_active'])]
class Warehouse extends Model
{
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function rows(): HasMany
    {
        return $this->hasMany(WarehouseRow::class);
    }

    public function cells(): HasMany
    {
        return $this->hasMany(WarehouseCell::class);
    }

    public function descriptions(): HasMany
    {
        return $this->hasMany(PlaceDescription::class);
    }

    /** The one warehouse of the service (scenarios A2): the first one, created by the seeder. */
    public static function main(): self
    {
        return self::query()->orderBy('id')->firstOrFail();
    }
}
