<?php

namespace App\Warehouse\Library;

use App\Models\Part;
use App\Models\PartCode;
use App\Warehouse\Text;
use Illuminate\Database\Eloquent\Builder;

/**
 * The parts' search (scenario C2): by name (HY or EN), by any code without spaces or dashes, by the model it fits, the
 * section, the kind; archived parts hidden unless asked for.
 */
final class PartSearch
{
    /**
     * @param  array{q?: ?string, section?: ?int, kind?: ?int, model?: ?int, archived?: bool}  $filters
     * @return Builder<Part>
     */
    public function query(array $filters): Builder
    {
        $q = Text::clean((string) ($filters['q'] ?? ''));

        return Part::query()
            ->when($q !== '', function (Builder $query) use ($q) {
                $like = '%'.Text::like(mb_strtolower($q)).'%';
                $code = Text::code($q);
                $query->where(function (Builder $w) use ($like, $code) {
                    $w->whereRaw('lower(name_hy) like ?', [$like])->orWhereRaw('lower(name_en) like ?', [$like]);
                    if ($code !== '') {
                        $w->orWhereIn('id', PartCode::query()->select('part_id')->where('code_norm', 'like', '%'.Text::like($code).'%'));
                    }
                });
            })
            ->when($filters['kind'] ?? null, fn (Builder $query, $kind) => $query->where('kind_id', $kind))
            ->when($filters['section'] ?? null, fn (Builder $query, $section) => $query->whereHas('kind', fn ($k) => $k->where('section_id', $section)))
            ->when($filters['model'] ?? null, fn (Builder $query, $model) => $query->whereHas('models', fn ($m) => $m->whereKey($model)))
            ->when(! ($filters['archived'] ?? false), fn (Builder $query) => $query->where('is_archived', false))
            ->orderBy('name_hy')->orderBy('id');
    }
}
