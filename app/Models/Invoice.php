<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The shipment's document (orders' db.md § 3): one supplier, several orders found by the file's `ORDER NO`s; its steps
 * `pickup` → `at_customs` → `received` move all its orders (D-AS-12 Q1). The file is kept as uploaded.
 */
#[Fillable(['number', 'supplier_id', 'currency', 'file_path', 'original_name', 'status', 'uploaded_by'])]
class Invoice extends Model
{
    public const PICKUP = 'pickup';

    public const AT_CUSTOMS = 'at_customs';

    public const RECEIVED = 'received';

    protected $attributes = ['status' => self::PICKUP];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('row_no')->orderBy('id');
    }
}
