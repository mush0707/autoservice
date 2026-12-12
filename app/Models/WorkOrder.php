<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A work order (Տեխսպասարկում, clients' db.md § 3): `T-0001`, the client and its car at creation, the arrival mileage, the
 * complaint; `accepted` → `in_work` → `ready` → `handed_over`, or `cancelled` with its reason before `handed_over` —
 * `App\Service\WorkOrderService` moves it.
 */
#[Fillable(['number', 'client_id', 'car_id', 'mileage', 'complaint', 'status', 'cancel_reason', 'created_by', 'handed_over_at'])]
class WorkOrder extends Model
{
    public const ACCEPTED = 'accepted';

    public const IN_WORK = 'in_work';

    public const READY = 'ready';

    public const HANDED_OVER = 'handed_over';

    public const CANCELLED = 'cancelled';

    public const STATUSES = [self::ACCEPTED, self::IN_WORK, self::READY, self::HANDED_OVER, self::CANCELLED];

    /** Open: its works and parts change, it may step or be cancelled; closed — read-only (B-WORK-12). */
    public const OPEN = [self::ACCEPTED, self::IN_WORK, self::READY];

    protected $attributes = ['status' => self::ACCEPTED];

    protected function casts(): array
    {
        return ['mileage' => 'integer', 'handed_over_at' => 'immutable_datetime'];
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function works(): HasMany
    {
        return $this->hasMany(WorkOrderWork::class)->orderBy('id');
    }

    public function parts(): HasMany
    {
        return $this->hasMany(WorkOrderPart::class)->orderBy('id');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(WorkOrderStatusChange::class)->orderBy('id');
    }
}
