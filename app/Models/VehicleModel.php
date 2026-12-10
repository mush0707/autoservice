<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A car model a part fits. */
#[Fillable(['make_id', 'name', 'year_from', 'year_to'])]
class VehicleModel extends Model
{
    protected function casts(): array
    {
        return ['year_from' => 'integer', 'year_to' => 'integer'];
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(VehicleMake::class, 'make_id');
    }

    public function parts(): BelongsToMany
    {
        return $this->belongsToMany(Part::class, 'part_vehicle_model')->withTimestamps();
    }
}
