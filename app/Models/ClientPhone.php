<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A client's phone, stored normalised (`+37491234567`, `App\Clients\Phone`), unique over every client; the first is the main one. */
#[Fillable(['client_id', 'phone', 'label', 'sort'])]
class ClientPhone extends Model
{
    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
