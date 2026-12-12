<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A client's car (clients' db.md § 1): the warehouse's model (its make through it), the VIN unique when given, the plate, the
 * last known mileage — raised by a work order's arrival, never lowered. It moves to a new owner with its history
 * (`car_owner_changes`); its work orders stay with it.
 */
#[Fillable(['client_id', 'vin', 'model_id', 'year', 'plate', 'mileage', 'note'])]
class Car extends Model
{
    protected $attributes = ['mileage' => 0];

    protected function casts(): array
    {
        return ['year' => 'integer', 'mileage' => 'integer'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(VehicleModel::class, 'model_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function ownerChanges(): HasMany
    {
        return $this->hasMany(CarOwnerChange::class)->orderBy('id');
    }
}
