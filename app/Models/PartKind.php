<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The part's kind — the library's second and last level. */
#[Fillable(['section_id', 'name_hy', 'name_en', 'sort'])]
class PartKind extends Model
{
    public function section(): BelongsTo
    {
        return $this->belongsTo(PartSection::class, 'section_id');
    }

    public function parts(): HasMany
    {
        return $this->hasMany(Part::class, 'kind_id');
    }
}
