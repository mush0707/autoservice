<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A file kept with an order (orders' db.md § 2): the supplier's PO contract (kept, not read — D-AS-11 (6)) or another; never edited. */
#[Fillable(['order_id', 'kind', 'path', 'original_name', 'size', 'user_id', 'created_at'])]
class OrderFile extends Model
{
    public const PO_CONTRACT = 'po_contract';

    public const KINDS = [self::PO_CONTRACT, 'other'];

    public const UPDATED_AT = null;

    protected $dateFormat = 'Y-m-d H:i:sO';

    protected function casts(): array
    {
        return ['size' => 'integer', 'created_at' => 'immutable_datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
