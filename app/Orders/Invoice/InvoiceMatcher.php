<?php

namespace App\Orders\Invoice;

use App\Models\Order;
use App\Models\OrderLine;
use App\Models\PartCode;
use App\Models\PartCodeChange;
use App\Models\Supplier;
use App\Orders\Refusal;
use App\Warehouse\Quantity;
use App\Warehouse\Text;
use Illuminate\Support\Collection;

/**
 * Finds what each row of the file is (O7, D-AS-12): its order by `ORDER NO` = an `active` order's supplier number (compared
 * ignoring case, spaces and dashes), its line by the code — a current code of the line's part first, then an old main code
 * (AS-007: the invoice may carry a code the part has left). A row that does not fit is kept and ignored, with its reason:
 * `order_unknown` (no order of ours has that number), `order_not_active` (ours, but not waiting for an invoice),
 * `code_not_in_order` (no line of that order has the code), `code_ambiguous` (two lines of it have it), `quantity_whole`
 * (its quantity has a fraction and the line's part is counted in whole units — D-AS-16, B-INVOICE-11). Refused (nothing
 * kept): no row of an active order; the orders of two suppliers in one file.
 */
final class InvoiceMatcher
{
    /**
     * @param  bool  $lock  the matched orders locked (the save; the preview only reads)
     * @return array{supplier: Supplier, orders: Collection<int, Order>, rows: list<array{row: InvoiceRow, order: ?Order, line: ?OrderLine, part_id: ?int, old_code: bool, reason: ?string, other: ?Order}>}
     */
    public function match(InvoiceFile $file, bool $lock = false): array
    {
        $norms = collect($file->rows)->map(fn (InvoiceRow $r) => Text::code($r->orderNo))->unique()->values()->all();
        $found = Order::query()
            ->whereRaw("upper(regexp_replace(supplier_order_no, '[^[:alnum:]]', '', 'g')) in (".implode(',', array_fill(0, count($norms), '?')).')', $norms)
            ->orderBy('id')->when($lock, fn ($q) => $q->lockForUpdate())->get()
            ->groupBy(fn (Order $o) => Text::code((string) $o->supplier_order_no));

        $active = [];
        foreach ($found as $norm => $orders) {
            $open = $orders->where('status', Order::ACTIVE);
            if ($open->count() > 1) {
                throw self::twoSuppliers($open);
            }
            if ($open->isNotEmpty()) {
                $active[$norm] = $open->first();
            }
        }

        $lines = OrderLine::query()->whereIn('order_id', collect($active)->pluck('id'))->with('part:id,unit')->get()->groupBy('order_id');
        $codes = collect($file->rows)->map(fn (InvoiceRow $r) => Text::code($r->code))->unique()->values()->all();
        $current = PartCode::query()->whereIn('code_norm', $codes)->get(['part_id', 'code_norm'])->groupBy('code_norm')
            ->map(fn ($c) => $c->pluck('part_id')->unique()->values()->all());
        $old = PartCodeChange::query()->whereIn('old_code_norm', $codes)->get(['part_id', 'old_code_norm'])->groupBy('old_code_norm')
            ->map(fn ($c) => $c->pluck('part_id')->unique()->values()->all());

        $rows = [];
        foreach ($file->rows as $row) {
            $orderNorm = Text::code($row->orderNo);
            $codeNorm = Text::code($row->code);
            $byCode = $current[$codeNorm] ?? [];
            $out = ['row' => $row, 'order' => null, 'line' => null, 'part_id' => count($byCode) === 1 ? $byCode[0] : null, 'old_code' => false, 'reason' => null, 'other' => null];
            $order = $active[$orderNorm] ?? null;
            if ($order === null) {
                $out['other'] = ($found[$orderNorm] ?? collect())->last();
                $out['reason'] = $out['other'] !== null ? 'order_not_active' : 'order_unknown';
                $rows[] = $out;

                continue;
            }
            $out['order'] = $order;
            $of = $lines[$order->id] ?? collect();
            $hits = $of->whereIn('part_id', $byCode);
            if ($hits->isEmpty()) {
                $hits = $of->whereIn('part_id', $old[$codeNorm] ?? []);
                $out['old_code'] = $hits->isNotEmpty();
            }
            if ($hits->count() === 1 && ! Quantity::fits($row->quantityMilli, $hits->first()->part->unit)) {
                // D-AS-16: a fraction for a part counted in whole units — the row is its line's, but it counts nowhere
                $out['part_id'] = $hits->first()->part_id;
                $out['reason'] = 'quantity_whole';
                $out['old_code'] = false;
            } elseif ($hits->count() === 1) {
                $out['line'] = $hits->first();
                $out['part_id'] = $out['line']->part_id;
            } else {
                $out['reason'] = $hits->isEmpty() ? 'code_not_in_order' : 'code_ambiguous';
                $out['old_code'] = false;
            }
            $rows[] = $out;
        }

        $orders = collect($rows)->filter(fn ($r) => $r['line'] !== null)->pluck('order')->unique('id')->keyBy('id');
        if ($orders->isEmpty() && collect($rows)->contains(fn ($r) => $r['reason'] === 'quantity_whole')) {
            // D-AS-16: the rows found their lines, only their quantities are fractions of whole units — say that, not «no order»
            throw Refusal::on('file', 'file_rows_whole', ['rows' => collect($rows)->where('reason', 'quantity_whole')->map(fn ($r) => $r['row']->rowNo)->take(5)->implode(', ')]);
        }
        if ($orders->isEmpty()) {
            throw Refusal::on('file', 'file_no_order', ['numbers' => collect($file->rows)->pluck('orderNo')->unique()->take(5)->implode(', ')]);
        }
        if ($orders->pluck('supplier_id')->unique()->count() > 1) {
            throw self::twoSuppliers($orders);
        }

        return ['supplier' => Supplier::query()->findOrFail($orders->first()->supplier_id), 'orders' => $orders, 'rows' => $rows];
    }

    /** @param Collection<int, Order> $orders */
    private static function twoSuppliers(Collection $orders): \Illuminate\Validation\ValidationException
    {
        $names = Supplier::query()->whereKey($orders->pluck('supplier_id')->unique())->orderBy('name')->pluck('name')->implode(', ');

        return Refusal::on('file', 'file_two_suppliers', ['suppliers' => $names]);
    }
}
