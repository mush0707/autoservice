<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One change of a part's sale price (D-AS-3): who, when, old → new; never edited (no `updated_at`). */
#[Fillable(['part_id', 'old_price', 'new_price', 'user_id', 'created_at'])]
class PartPriceChange extends Model
{
    public const UPDATED_AT = null;

    /** Written with its offset, so `timestamptz` keeps the moment whatever the session's time zone. */
    protected $dateFormat = 'Y-m-d H:i:sO';

    protected function casts(): array
    {
        return ['old_price' => 'integer', 'new_price' => 'integer', 'created_at' => 'immutable_datetime'];
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
