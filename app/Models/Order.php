<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An order to a supplier (orders' db.md § 2): our number `P-0001`, its scenario, its supplier, its status
 * (`draft` → `waiting` → `active` → `pickup` → `at_customs` → `received`, or `cancelled`) — `App\Orders\OrderService` moves it.
 */
#[Fillable(['number', 'scenario_id', 'supplier_id', 'status', 'supplier_order_no', 'cancel_reason', 'created_by'])]
class Order extends Model
{
    public const DRAFT = 'draft';

    public const WAITING = 'waiting';

    public const ACTIVE = 'active';

    public const PICKUP = 'pickup';

    public const AT_CUSTOMS = 'at_customs';

    public const RECEIVED = 'received';

    public const CANCELLED = 'cancelled';

    public const STATUSES = [self::DRAFT, self::WAITING, self::ACTIVE, self::PICKUP, self::AT_CUSTOMS, self::RECEIVED, self::CANCELLED];

    /** Lines, supplier and quantities change only here (D-AS-4, O3). */
    public const EDITABLE = [self::DRAFT, self::WAITING];

    /** Cancelled only before an invoice (D-AS-13 Q1). */
    public const CANCELLABLE = [self::DRAFT, self::WAITING, self::ACTIVE];

    /** In an invoice: its «Մնացած» is what the invoice did not bring (O9). */
    public const INVOICED = [self::PICKUP, self::AT_CUSTOMS, self::RECEIVED];

    protected $attributes = ['status' => self::DRAFT];

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(OrderScenario::class, 'scenario_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class)->orderBy('id');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(OrderStatusChange::class)->orderBy('id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(OrderFile::class)->orderBy('id');
    }

    /** The invoice that brought it (one order in one invoice only — D-AS-12 Q3), through its rows that were not ignored. */
    public function invoice(): ?Invoice
    {
        return Invoice::query()->whereIn('id', InvoiceLine::query()->select('invoice_id')
            ->where('order_id', $this->id)->where('is_ignored', false))->first();
    }
}
