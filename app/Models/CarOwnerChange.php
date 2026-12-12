<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A car moved to a new owner (C5): who, when, from → to. Never edited. */
#[Table('car_owner_changes')]
#[Fillable(['car_id', 'from_client_id', 'to_client_id', 'user_id', 'created_at'])]
class CarOwnerChange extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'from_client_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'to_client_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
