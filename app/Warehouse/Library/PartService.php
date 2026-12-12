<?php

namespace App\Warehouse\Library;

use App\Models\Part;
use App\Models\PartCode;
use App\Models\Stock;
use App\Warehouse\Quantity;
use App\Warehouse\Refusal;
use App\Warehouse\Text;
use Illuminate\Support\Facades\DB;

/**
 * A part's add, edit, archive and delete (scenarios C3–C5). Every code of a part — the OEM one too — is a `part_codes` row
 * searchable without spaces or dashes; a code is unique among the parts of one brand, and a refusal names the holder.
 * The sale price is never set here (D-AS-3): a new part starts at 0, an edit keeps it — `PriceService` changes it.
 * The main code (`oem_code`) is required for a new part and never changed by an edit (D-AS-10, C3 / C4 changed): only
 * `CodeService` changes it, with its history.
 */
final class PartService
{
    /**
     * @param  array{kind_id: int, name_hy: string, name_en?: ?string, oem_code?: ?string, brand?: ?string, unit?: string,
     *               image_url?: ?string, min_stock?: string|int, codes?: list<array{code: string, type: string}>,
     *               model_ids?: list<int>}  $data
     * @param  string  $prefix  the form's field names' prefix a refusal lands on (`new_part.` in the entry — G-UX-05)
     */
    public function create(array $data, string $prefix = ''): Part
    {
        if (Text::code((string) ($data['oem_code'] ?? '')) === '') {
            throw Refusal::on($prefix.'oem_code', trim((string) ($data['oem_code'] ?? '')) === '' ? 'code_required' : 'code_letters');
        }

        return DB::transaction(function () use ($data, $prefix) {
            $part = new Part;
            $this->fill($part, $data);
            $this->syncCodes($part, $data['oem_code'], $data['codes'] ?? [], $prefix);
            $part->models()->sync($data['model_ids'] ?? []);

            return $part;
        });
    }

    /**
     * @param  array<string, mixed>  $data  the same keys as create(); `codes` and `model_ids` replace the old ones; an
     *                                      `oem_code` is ignored — the part keeps its main code (K1 changes it)
     */
    public function update(Part $part, array $data): Part
    {
        return DB::transaction(function () use ($part, $data) {
            $data['oem_code'] = $part->oem_code;
            $this->fill($part, $data);
            $this->syncCodes($part, $part->oem_code, $data['codes'] ?? []);
            $part->models()->sync($data['model_ids'] ?? []);

            return $part;
        });
    }

    /** Archived parts drop out of the search unless asked for; a part with stock is archived, never deleted. */
    public function setArchived(Part $part, bool $archived): void
    {
        $part->update(['is_archived' => $archived]);
    }

    /**
     * Deletes a part that lies nowhere (scenario C5). Without movements (D-PX-968) «never lay anywhere» is read as «lies
     * nowhere now»: a place set to 0 is removed from `stock`.
     */
    public function delete(Part $part): void
    {
        DB::transaction(function () use ($part) {
            Part::query()->whereKey($part->id)->lockForUpdate()->first();
            $positions = Stock::query()->where('part_id', $part->id)->count();
            if ($positions > 0) {
                throw Refusal::on('part', 'part_holds_stock', ['positions' => $positions]);
            }
            // an order or an invoice names it (AS-008, B-PARTS-12): its history stays — archive it instead
            if (($refs = self::namedIn($part->id)) !== null) {
                throw Refusal::on('part', 'part_in_orders', ['refs' => $refs]);
            }
            $part->models()->detach();
            $part->delete();
        });
    }

    /**
     * The code `$code` of a part of `$brand` held by another part, or null — the rule «a code unique per brand» (C4).
     * A part without a brand is compared with the other parts without one.
     */
    public static function holder(string $code, ?string $brand, ?int $except = null): ?Part
    {
        $norm = Text::code($code);
        if ($norm === '') {
            return null;
        }
        $brand = mb_strtolower(Text::clean((string) $brand));

        $ids = PartCode::query()->where('code_norm', $norm)->pluck('part_id')->all();
        if ($ids === []) {
            return null;
        }

        return Part::query()->whereKey($ids)
            ->whereRaw("lower(coalesce(brand, '')) = ?", [$brand])
            ->when($except, fn ($q) => $q->whereKeyNot($except))
            ->orderBy('id')->first();
    }

    /**
     * B-PARTS-12: the orders, the work orders, the sales, the invoices and the write-offs that name the part, for the person
     * («P-0011, T-0004, S-0002, ինվոյս 7781 +2»), or
     * null when none does — such a part is never deleted, only archived.
     */
    public static function namedIn(int $partId): ?string
    {
        $orders = DB::table('order_lines')->join('orders', 'orders.id', '=', 'order_lines.order_id')
            ->where('order_lines.part_id', $partId)->distinct()->orderBy('orders.number')->pluck('orders.number');
        $invoices = DB::table('invoice_lines')->join('invoices', 'invoices.id', '=', 'invoice_lines.invoice_id')
            ->where('invoice_lines.part_id', $partId)->distinct()->orderBy('invoices.number')->pluck('invoices.number')
            ->map(fn ($n) => __('app.warehouse.invoice_ref', ['number' => $n]));
        // a work order's part request (AS-020) keeps the part as an order's line does
        $workOrders = DB::table('work_order_parts')->join('work_orders', 'work_orders.id', '=', 'work_order_parts.work_order_id')
            ->where('work_order_parts.part_id', $partId)->distinct()->orderBy('work_orders.number')->pluck('work_orders.number');
        // a sale, a return or a write-off (AS-021) keeps its part: the «Ելք»'s history is never edited
        $sales = DB::table('sale_lines')->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
            ->where('sale_lines.part_id', $partId)->distinct()->orderBy('sales.number')->pluck('sales.number');
        $writeOffs = DB::table('write_offs')->where('part_id', $partId)->orderBy('id')->pluck('id')
            ->map(fn ($id) => __('app.warehouse.write_off_ref', ['id' => $id]));
        $all = $orders->concat($workOrders)->concat($sales)->concat($invoices)->concat($writeOffs);
        if ($all->isEmpty()) {
            return null;
        }

        return $all->take(3)->implode(', ').($all->count() > 3 ? ' +'.($all->count() - 3) : '');
    }

    /** Whether any quantity of the part — in stock, an order's line, an invoice's row, the damaged — holds a fraction (D-AS-16). */
    public static function holdsFraction(int $partId): bool
    {
        foreach (Part::QUANTITY_COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                if (Part::quantityRows($table)->where('part_id', $partId)->whereRaw("{$column} <> trunc({$column})")->exists()) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @param array<string, mixed> $data */
    private function fill(Part $part, array $data): void
    {
        $clean = fn (?string $v) => ($v = Text::clean((string) $v)) === '' ? null : $v;
        $unit = $data['unit'] ?? $part->unit ?? 'հատ';
        $min = Quantity::toMilli((string) ($data['min_stock'] ?? $part->min_stock ?? '0'));
        // D-AS-16: the minimum of a part counted in whole units is whole; a part becomes one only when none of its
        // quantities (stock, order lines, invoice rows, damaged) holds a fraction
        Quantity::refuseFraction($min, $unit, 'min_stock');
        if ($part->exists && $unit !== $part->unit && Part::countsWhole($unit) && self::holdsFraction($part->id)) {
            throw Refusal::on('unit', 'unit_fraction', ['unit' => __('app.units.'.$unit)]);
        }
        $part->fill([
            'kind_id' => $data['kind_id'],
            'name_hy' => Text::clean($data['name_hy']),
            'name_en' => $clean($data['name_en'] ?? null),
            'oem_code' => $clean($data['oem_code'] ?? null),
            'brand' => $clean($data['brand'] ?? null),
            'unit' => $unit,
            'image_url' => $clean($data['image_url'] ?? null),
            'min_stock' => Quantity::format($min),
        ]);
        $part->save();
    }

    /**
     * The part's codes become exactly the OEM code plus `$codes` (one row per normalised code; the OEM type wins a tie).
     *
     * @param  list<array{code: string, type: string}>  $codes
     */
    private function syncCodes(Part $part, ?string $oem, array $codes, string $prefix = ''): void
    {
        $wanted = [];
        $fields = [];
        if ($oem !== null && Text::code($oem) !== '') {
            $wanted[Text::code($oem)] = ['code' => Text::clean($oem), 'type' => 'oem'];
            $fields[Text::code($oem)] = 'oem_code';
        }
        foreach (array_values($codes) as $i => $code) {
            $norm = Text::code((string) $code['code']);
            if ($norm !== '' && ! isset($wanted[$norm])) {
                $wanted[$norm] = ['code' => Text::clean((string) $code['code']), 'type' => $code['type']];
                $fields[$norm] = "codes.{$i}.code";
            }
        }

        foreach ($wanted as $norm => $code) {
            $holder = self::holder($norm, $part->brand, $part->id);
            if ($holder !== null) {
                throw Refusal::on($prefix.$fields[$norm], 'code_taken', [
                    'code' => $code['code'], 'part' => $holder->name_hy, 'brand' => $holder->brand ?? __('app.warehouse.no_brand'),
                ]);
            }
        }

        $part->codes()->whereNotIn('code_norm', array_keys($wanted))->delete();
        foreach ($wanted as $norm => $code) {
            PartCode::query()->updateOrCreate(['part_id' => $part->id, 'code_norm' => (string) $norm], $code);
        }
    }
}
