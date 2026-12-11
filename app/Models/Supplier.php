<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A supplier the orders are bought from (orders' db.md § 1, O11); an archived one (`is_active` false) is not offered for a new order. */
#[Fillable(['name', 'country', 'phone', 'email', 'note', 'is_active'])]
class Supplier extends Model
{
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
