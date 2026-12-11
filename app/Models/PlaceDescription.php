<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A place outside a cell (D-PX-961): a short text kept as a library, the autocomplete's source (scenarios B1–B3). */
#[Fillable(['warehouse_id', 'text', 'text_norm', 'used_count'])]
class PlaceDescription extends Model
{
    protected $attributes = ['used_count' => 0];

    protected function casts(): array
    {
        return ['used_count' => 'integer'];
    }

    public function stock(): HasMany
    {
        return $this->hasMany(Stock::class, 'place_description_id');
    }
}
