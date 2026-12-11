<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The car's section — the library's first level (12 seeded, D-PX-961, -964). */
#[Fillable(['name_hy', 'name_en', 'sort'])]
class PartSection extends Model
{
    /** The section whose parts are the materials (D-PX-967: no flag, the section covers it). */
    public const MATERIALS = 'Fluids and materials';

    public const ACCESSORIES = 'Accessories';

    public function kinds(): HasMany
    {
        return $this->hasMany(PartKind::class, 'section_id')->orderBy('sort')->orderBy('id');
    }
}
