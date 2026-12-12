<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A sale (clients' db.md § 4): `S-0001`, always a client (D-AS-30) — a work order's handover (`work_order_id`, its client) or a
 * direct sale in «Ելք» (no work order); the total of its lines in drams. Never edited: a return is its own row (D-AS-32).
 */
#[Fillable(['number', 'work_order_id', 'client_id', 'total', 'user_id', 'created_at'])]
class Sale extends Model
{
    public const UPDATED_AT = null;

    protected $dateFormat = 'Y-m-d H:i:sO';

    protected function casts(): array
    {
        return ['total' => 'integer', 'created_at' => 'immutable_datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SaleLine::class)->orderBy('id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class)->orderBy('id');
    }
}
