<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One code of a part (the OEM one included), searchable by `code_norm` — without spaces, dashes, dots, any case. */
#[Fillable(['part_id', 'code', 'code_norm', 'type'])]
class PartCode extends Model
{
    public const TYPES = ['oem', 'aftermarket', 'supplier'];

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }
}
