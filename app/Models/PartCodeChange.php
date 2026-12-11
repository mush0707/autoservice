<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One change of a part's main code (D-AS-10, K1): who, when, old → new; never edited (no `updated_at`). */
#[Fillable(['part_id', 'old_code', 'old_code_norm', 'new_code', 'user_id', 'created_at'])]
class PartCodeChange extends Model
{
    public const UPDATED_AT = null;

    /** Written with its offset, so `timestamptz` keeps the moment whatever the session's time zone. */
    protected $dateFormat = 'Y-m-d H:i:sO';

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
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
