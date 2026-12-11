<?php

namespace App\Warehouse\Price;

use App\Models\Part;
use App\Models\PartPriceChange;
use App\Models\User;
use App\Warehouse\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * A part's sale price and its history (D-AS-3, E1 / E2 of program/analysis/warehouse/entry-and-price.md). The price lives in
 * `parts.sale_price`; every change of it writes one `part_price_changes` row (who, when, old → new) in the same
 * transaction, with the part's row locked, so two people changing it at once leave two honest rows. The same price writes
 * nothing. The first price (a part at 0 with no history yet) is written with no old price («—»).
 */
final class PriceService
{
    public const MAX = 2_000_000_000;

    /** The service's own clock (the shop is in Yerevan): the database keeps the moment, this only says how it reads. */
    public const CLOCK = 'Asia/Yerevan';

    /**
     * The person's price for the part, in whole drams; null when it was the same and nothing was written. `$field` is the
     * form's field a refusal lands on (`price` in the price window, `sale_price` in the entry — G-UX-05).
     */
    public function change(Part $part, int $drams, User $by, string $field = 'price'): ?PartPriceChange
    {
        if ($drams < 0 || $drams > self::MAX) {
            throw Refusal::on($field, 'price_whole');
        }

        return DB::transaction(function () use ($part, $drams, $by) {
            $locked = Part::query()->whereKey($part->id)->lockForUpdate()->firstOrFail();
            $old = $locked->sale_price;
            if ($old === $drams) {
                return null;
            }
            $first = $old === 0 && ! PartPriceChange::query()->where('part_id', $locked->id)->exists();
            $locked->update(['sale_price' => $drams]);
            $part->setRawAttributes($locked->getAttributes(), true);

            return PartPriceChange::query()->create([
                'part_id' => $locked->id, 'old_price' => $first ? null : $old, 'new_price' => $drams, 'user_id' => $by->id,
            ]);
        });
    }

    /**
     * The history, newest first, as the price window draws it: when (Asia/Yerevan, the clock on the wall), who, old → new.
     *
     * @return list<array{id: int, at: string, who: string, old: ?int, new: int}>
     */
    public function history(Part $part): array
    {
        return PartPriceChange::query()->where('part_id', $part->id)->with('user:id,name')
            ->orderByDesc('created_at')->orderByDesc('id')->get()
            ->map(fn (PartPriceChange $c) => [
                'id' => $c->id,
                'at' => $c->created_at->setTimezone(self::CLOCK)->format('d.m.Y H:i'),
                'who' => (string) $c->user?->name,
                'old' => $c->old_price,
                'new' => $c->new_price,
            ])->all();
    }
}
