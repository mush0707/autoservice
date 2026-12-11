<?php

namespace App\Warehouse\Places;

use App\Models\PlaceDescription;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Warehouse\Refusal;
use App\Warehouse\Text;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * The places outside a cell (D-PX-961, scenarios B1–B3): a library of short texts. The same text with another case or
 * other spaces is the same place; the autocomplete offers the most used first.
 */
final class DescriptionLibrary
{
    public const SUGGESTIONS = 10;

    /** The description of `$text` in the warehouse — the existing one when the normalised text matches, else a new one. */
    public function findOrCreate(Warehouse $warehouse, string $text): PlaceDescription
    {
        $norm = Text::norm($text);
        $found = PlaceDescription::query()->where('warehouse_id', $warehouse->id)->where('text_norm', $norm)->first();
        if ($found !== null) {
            return $found;
        }

        try {
            return DB::transaction(fn () => PlaceDescription::query()->create([
                'warehouse_id' => $warehouse->id, 'text' => Text::clean($text), 'text_norm' => $norm, 'used_count' => 0,
            ]));
        } catch (UniqueConstraintViolationException) {
            // Two people typed the same new text at once: the other one's row is the place.
            return PlaceDescription::query()->where('warehouse_id', $warehouse->id)->where('text_norm', $norm)->firstOrFail();
        }
    }

    /** One more use of the description (a part was put or moved there): it rises in the autocomplete. */
    public function markUsed(PlaceDescription $description): void
    {
        PlaceDescription::query()->whereKey($description->id)->increment('used_count');
    }

    /**
     * The autocomplete (scenario B3): texts that start with `$q` first, then those containing it; inside each, the most used
     * first. An empty `$q` gives the most used.
     *
     * @return list<array{id: int, text: string, used_count: int}>
     */
    public function suggest(Warehouse $warehouse, string $q, int $limit = self::SUGGESTIONS): array
    {
        $norm = Text::norm($q);
        $like = Text::like($norm);

        return PlaceDescription::query()
            ->where('warehouse_id', $warehouse->id)
            ->when($norm !== '', fn ($query) => $query->where('text_norm', 'like', "%{$like}%")
                ->orderByRaw('CASE WHEN text_norm LIKE ? THEN 0 ELSE 1 END', ["{$like}%"]))
            ->orderByDesc('used_count')->orderBy('text_norm')
            ->limit($limit)
            ->get(['id', 'text', 'used_count'])
            ->map(fn (PlaceDescription $d) => ['id' => $d->id, 'text' => $d->text, 'used_count' => $d->used_count])
            ->all();
    }

    /**
     * The library with how many parts lie at each description (scenario B1), the most used first.
     *
     * @return list<array{id: int, text: string, used_count: int, parts: int}>
     */
    public function list(Warehouse $warehouse): array
    {
        return PlaceDescription::query()->where('warehouse_id', $warehouse->id)->withCount('stock')
            ->orderByDesc('used_count')->orderBy('text_norm')->get()
            ->map(fn (PlaceDescription $d) => ['id' => $d->id, 'text' => $d->text, 'used_count' => $d->used_count, 'parts' => $d->stock_count])
            ->all();
    }

    /** A new text for the description (scenario B2): fixes a typo everywhere it is used; never two with the same text. */
    public function rename(PlaceDescription $description, string $text): PlaceDescription
    {
        $norm = Text::norm($text);
        $other = PlaceDescription::query()->where('warehouse_id', $description->warehouse_id)->where('text_norm', $norm)
            ->whereKeyNot($description->id)->first();
        if ($other !== null) {
            throw Refusal::on('text', 'description_taken', ['text' => $other->text]);
        }
        $description->update(['text' => Text::clean($text), 'text_norm' => $norm]);

        return $description;
    }

    /** Deletes a description that holds nothing (scenario B2). */
    public function delete(PlaceDescription $description): void
    {
        $positions = Stock::query()->where('place_description_id', $description->id)->count();
        if ($positions > 0) {
            throw Refusal::on('text', 'description_holds_stock', ['positions' => $positions]);
        }
        $description->delete();
    }
}
