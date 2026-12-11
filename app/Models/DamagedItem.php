<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A damaged quantity entered at «Ստացված» (D-AS-6 (2)): apart from the order's line, its fate decided later; never edited. */
#[Fillable(['invoice_line_id', 'part_id', 'quantity', 'user_id', 'created_at'])]
class DamagedItem extends Model
{
    public const UPDATED_AT = null;

    protected $dateFormat = 'Y-m-d H:i:sO';

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'created_at' => 'immutable_datetime'];
    }

    public function invoiceLine(): BelongsTo
    {
        return $this->belongsTo(InvoiceLine::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }
}
