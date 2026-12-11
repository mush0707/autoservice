<?php

namespace App\Warehouse\Library;

use App\Models\Part;
use App\Models\PartCode;
use App\Models\PartCodeChange;
use App\Models\Stock;
use App\Warehouse\Text;
use Illuminate\Database\Eloquent\Builder;

/**
 * The parts' search (scenario C2): by name (HY or EN), by any code without spaces or dashes — the main code's old values too
 * (D-AS-10: an old code still finds its part) —, by the model it fits, the section, the kind, «no main code» (Q1 (a));
 * archived parts hidden unless asked for; «Չդասավորված» — the parts with a quantity in no place (O12, AS-008).
 */
final class PartSearch
{
    /**
     * @param  array{q?: ?string, section?: ?int, kind?: ?int, model?: ?int, archived?: bool, nocode?: bool, unplaced?: bool}  $filters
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
                        $w->orWhereIn('id', PartCode::query()->select('part_id')->where('code_norm', 'like', '%'.Text::like($code).'%'))
                            ->orWhereIn('id', PartCodeChange::query()->select('part_id')->where('old_code_norm', 'like', '%'.Text::like($code).'%'));
                    }
                });
            })
            ->when($filters['kind'] ?? null, fn (Builder $query, $kind) => $query->where('kind_id', $kind))
            ->when($filters['section'] ?? null, fn (Builder $query, $section) => $query->whereHas('kind', fn ($k) => $k->where('section_id', $section)))
            ->when($filters['model'] ?? null, fn (Builder $query, $model) => $query->whereHas('models', fn ($m) => $m->whereKey($model)))
            ->when($filters['nocode'] ?? false, fn (Builder $query) => $query->whereNull('oem_code'))
            ->when($filters['unplaced'] ?? false, fn (Builder $query) => $query->whereIn('id', Stock::query()->select('part_id')->whereNull('cell_id')->whereNull('place_description_id')))
            ->when(! ($filters['archived'] ?? false), fn (Builder $query) => $query->where('is_archived', false))
            ->orderBy('name_hy')->orderBy('id');
    }

    /**
     * An empty part search (D-AS-27, B-AUTO-2): the parts last touched, newest first — the later of the part's creation
     * and the last change of its stock (an entry creates or raises a stock row; there are no movements, D-PX-968),
     * without stock its creation. Archived parts are hidden as in a search. One query: the stock's latest time is joined
     * as an aggregate.
     *
     * @return Builder<Part>
     */
    public function latest(int $limit): Builder
    {
        $touched = Stock::query()->selectRaw('part_id, max(updated_at) as stock_at')->groupBy('part_id');

        return Part::query()
            ->leftJoinSub($touched, 'touched', 'touched.part_id', '=', 'parts.id')
            ->where('parts.is_archived', false)
            ->orderByRaw('greatest(parts.created_at, touched.stock_at) desc nulls last') // greatest() skips a NULL
            ->orderByDesc('parts.id')
            ->limit($limit);
    }

    /**
     * «հին կոդ <old> → <current>» (D-AS-10): for each part found only by an old main code — none of its current codes
     * matches the typed code — the old code that matched.
     *
     * @param  list<int>  $ids
     * @return array<int, string> part id => the old code
     */
    public function oldHits(array $ids, ?string $q): array
    {
        $code = Text::code(Text::clean((string) $q));
        if ($code === '' || $ids === []) {
            return [];
        }
        $like = '%'.Text::like($code).'%';
        $current = PartCode::query()->whereIn('part_id', $ids)->where('code_norm', 'like', $like)->pluck('part_id')->flip();

        return PartCodeChange::query()->whereIn('part_id', $ids)->where('old_code_norm', 'like', $like)
            ->orderByDesc('created_at')->orderByDesc('id')->get(['part_id', 'old_code'])
            ->reject(fn (PartCodeChange $c) => isset($current[$c->part_id]))
            ->unique('part_id')->mapWithKeys(fn (PartCodeChange $c) => [$c->part_id => (string) $c->old_code])->all();
    }
}
