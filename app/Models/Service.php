<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A work of the services library (S9): its default price in whole drams — a work order copies it; archived, never deleted. */
#[Fillable(['group_id', 'name_hy', 'name_en', 'price', 'is_archived'])]
class Service extends Model
{
    protected $attributes = ['price' => 0, 'is_archived' => false];

    protected function casts(): array
    {
        return ['price' => 'integer', 'is_archived' => 'boolean'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ServiceGroup::class, 'group_id');
    }
}
