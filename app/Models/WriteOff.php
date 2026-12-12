<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A write-off (W5, D-AS-25 (8)): the part, the place it left from (none for an order's damaged item or a broken return — they
 * never lay in stock), the quantity, the reason from the fixed list (a note for «Այլ»). Never edited.
 */
#[Fillable(['part_id', 'stock_id', 'quantity', 'reason', 'note', 'damaged_item_id', 'user_id', 'created_at'])]
class WriteOff extends Model
{
    public const UPDATED_AT = null;

    public const DAMAGED = 'damaged';

    public const LOST = 'lost';

    public const INTERNAL_USE = 'internal_use';

    public const OTHER = 'other';

    public const REASONS = [self::DAMAGED, self::LOST, self::INTERNAL_USE, self::OTHER];

    protected $dateFormat = 'Y-m-d H:i:sO';

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'created_at' => 'immutable_datetime'];
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    public function damagedItem(): BelongsTo
    {
        return $this->belongsTo(DamagedItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
