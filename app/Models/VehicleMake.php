<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A car make of abcmotors' catalogue (Changan, Deepal, Nevo, BYD). */
#[Fillable(['name'])]
class VehicleMake extends Model
{
    public function models(): HasMany
    {
        return $this->hasMany(VehicleModel::class, 'make_id')->orderBy('name');
    }
}
