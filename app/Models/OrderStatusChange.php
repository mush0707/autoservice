<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One step of an order (orders' db.md § 2): from → to, who, when; never edited (no `updated_at`). */
#[Fillable(['order_id', 'from_status', 'to_status', 'user_id', 'created_at'])]
class OrderStatusChange extends Model
{
    public const UPDATED_AT = null;

    /** Written with its offset, so `timestamptz` keeps the moment whatever the session's time zone. */
    protected $dateFormat = 'Y-m-d H:i:sO';

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
