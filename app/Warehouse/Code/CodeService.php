<?php

namespace App\Warehouse\Code;

use App\Models\Part;
use App\Models\PartCode;
use App\Models\PartCodeChange;
use App\Models\User;
use App\Warehouse\Library\PartService;
use App\Warehouse\Price\PriceService;
use App\Warehouse\Refusal;
use App\Warehouse\Text;
use Illuminate\Support\Facades\DB;

/**
 * A part's main code and its history (D-AS-10, K1 of program/analysis/warehouse/codes.md) — the price window's mechanism
 * (AS-006) for the code. The code lives in `parts.oem_code` and, like every code of a part, as a `part_codes` row of type
 * `oem`; every change writes one `part_code_changes` row (who, when, old → new) in the same transaction, with the part's
 * row locked. The old main code leaves `part_codes` (it is no longer the part's code — C4 holds against current codes only)
 * and stays findable through the history's `old_code_norm`. The same code (ignoring case, spaces and dashes) writes nothing.
 */
final class CodeService
{
    public const MAX = 64;

    /**
     * The person's new main code for the part; null when it was the same and nothing was written. `$field` is the form's
     * field a refusal lands on (G-UX-05).
     */
    public function change(Part $part, string $code, User $by, string $field = 'code'): ?PartCodeChange
    {
        $code = Text::clean($code);
        $norm = Text::code($code);
        if ($code === '') {
            throw Refusal::on($field, 'code_required');
        }
        if ($norm === '') {
            throw Refusal::on($field, 'code_letters');
        }
        if (mb_strlen($code) > self::MAX) {
            throw Refusal::on($field, 'code_long', ['max' => self::MAX]);
        }

        return DB::transaction(function () use ($part, $code, $norm, $by, $field) {
            $locked = Part::query()->whereKey($part->id)->lockForUpdate()->firstOrFail();
            $old = $locked->oem_code;
            $oldNorm = $old === null ? '' : Text::code($old);
            if ($oldNorm === $norm) {
                return null;
            }
            $holder = PartService::holder($norm, $locked->brand, $locked->id);
            if ($holder !== null) {
                throw Refusal::on($field, 'code_taken', [
                    'code' => $code, 'part' => $holder->name_hy, 'brand' => $holder->brand ?? __('app.warehouse.no_brand'),
                ]);
            }

            $locked->update(['oem_code' => $code]);
            $part->setRawAttributes($locked->getAttributes(), true);
            if ($oldNorm !== '') {
                PartCode::query()->where('part_id', $locked->id)->where('code_norm', $oldNorm)->delete();
            }
            // the new code may already be one of the part's other codes: it becomes the main one
            PartCode::query()->updateOrCreate(['part_id' => $locked->id, 'code_norm' => $norm], ['code' => $code, 'type' => 'oem']);

            return PartCodeChange::query()->create([
                'part_id' => $locked->id, 'old_code' => $old, 'old_code_norm' => $oldNorm === '' ? null : $oldNorm,
                'new_code' => $code, 'user_id' => $by->id,
            ]);
        });
    }

    /**
     * The history, newest first, as the code window draws it: when (Asia/Yerevan), who, old → new.
     *
     * @return list<array{id: int, at: string, who: string, old: ?string, new: string}>
     */
    public function history(Part $part): array
    {
        return PartCodeChange::query()->where('part_id', $part->id)->with('user:id,name')
            ->orderByDesc('created_at')->orderByDesc('id')->get()
            ->map(fn (PartCodeChange $c) => [
                'id' => $c->id,
                'at' => $c->created_at->setTimezone(PriceService::CLOCK)->format('d.m.Y H:i'),
                'who' => (string) $c->user?->name,
                'old' => $c->old_code,
                'new' => $c->new_code,
            ])->all();
    }
}
