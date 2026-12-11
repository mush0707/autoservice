<?php

namespace App\Orders\Invoice;

use App\Models\DamagedItem;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Part;
use App\Models\Supplier;
use App\Models\User;
use App\Orders\OrderService;
use App\Orders\Refusal;
use App\Warehouse\Quantity;
use App\Warehouse\Stock\Place;
use App\Warehouse\Stock\StockService;
use App\Warehouse\Text;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The invoice — the shipment (O7, O8; D-AS-10…13): the preview of an uploaded file grouped by the orders it names, its save
 * (the file kept, its orders → `pickup`, each line's confirmed quantity and `is_filled`), «Հասել է մաքսային» and «Ստացված»
 * (the good quantity into the warehouse with no place, the damaged apart) — each step over the invoice and all its orders,
 * in one transaction with the rows locked.
 */
final class InvoiceService
{
    public function __construct(
        private InvoiceReader $reader,
        private InvoiceMatcher $matcher,
        private OrderService $orders,
        private StockService $stock,
    ) {}

    /**
     * O7's preview: what «Հաստատել» would save — nothing is written. The number prefilled from the file's name.
     *
     * @return array<string, mixed>
     */
    public function preview(UploadedFile $file): array
    {
        $read = $this->reader->read($file->getRealPath());
        $match = $this->matcher->match($read);
        $number = InvoiceReader::numberFromName($file->getClientOriginalName());

        return [
            'file_name' => $file->getClientOriginalName(),
            'number' => $number,
            'number_taken' => $number !== '' && self::numberTaken($match['supplier']->id, $number),
            'supplier' => ['id' => $match['supplier']->id, 'name' => $match['supplier']->name],
            'currency' => $read->currency,
            ...self::grouped($match['rows'], $read->currency),
        ];
    }

    /** O7's «Հաստատել»: the same file read and matched again under the locks, saved with the person's number. */
    public function save(UploadedFile $file, string $number, User $by): Invoice
    {
        $number = Text::clean($number);
        if ($number === '') {
            throw Refusal::on('number', 'invoice_number_required');
        }
        $read = $this->reader->read($file->getRealPath());

        $path = null;
        try {
            return DB::transaction(function () use ($file, $read, $number, $by, &$path) {
                $match = $this->matcher->match($read, lock: true);
                $supplier = $match['supplier'];
                // the supplier's row locked: two uploads of one number at once — the second is refused on its field
                Supplier::query()->whereKey($supplier->id)->lockForUpdate()->first();
                if (self::numberTaken($supplier->id, $number)) {
                    throw Refusal::on('number', 'invoice_number_taken', ['number' => $number, 'supplier' => $supplier->name]);
                }

                $path = $file->store('invoices', OrderService::DISK);
                if ($path === false) {
                    throw Refusal::on('file', 'file_not_saved');
                }
                $invoice = Invoice::query()->create([
                    'number' => $number, 'supplier_id' => $supplier->id, 'currency' => $read->currency, 'file_path' => $path,
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'status' => Invoice::PICKUP, 'uploaded_by' => $by->id,
                ]);
                $confirmed = [];
                foreach ($match['rows'] as $m) {
                    $row = $m['row'];
                    InvoiceLine::query()->create([
                        'invoice_id' => $invoice->id, 'row_no' => $row->rowNo, 'order_id' => $m['order']?->id, 'order_line_id' => $m['line']?->id,
                        'part_id' => $m['part_id'], 'is_ignored' => $m['line'] === null, 'code' => $row->code, 'description' => $row->description,
                        'quantity' => Quantity::format($row->quantityMilli), 'unit_price' => $row->unitPrice, 'amount' => $row->amount,
                        'case_no' => $row->caseNo, 'package_no' => $row->packageNo, 'remark' => $row->remark,
                    ]);
                    if ($m['line'] !== null) {
                        $confirmed[$m['line']->id] = ($confirmed[$m['line']->id] ?? 0) + $row->quantityMilli;
                    }
                }
                foreach ($match['orders'] as $order) {
                    $this->orders->step($order, Order::PICKUP, $by);
                    foreach (OrderLine::query()->where('order_id', $order->id)->get() as $line) {
                        $milli = $confirmed[$line->id] ?? 0;
                        $line->update([
                            'confirmed_quantity' => Quantity::format($milli),
                            'is_filled' => $line->carried_to_line_id !== null || $milli >= Quantity::toMilli($line->quantity),
                        ]);
                    }
                }

                return $invoice;
            });
        } catch (UniqueConstraintViolationException) {
            $path && Storage::disk(OrderService::DISK)->delete($path);
            throw Refusal::on('number', 'invoice_number_taken', ['number' => $number, 'supplier' => '—']);
        } catch (Throwable $e) {
            $path && Storage::disk(OrderService::DISK)->delete($path);
            throw $e;
        }
    }

    /** O8 «Հասել է մաքսային»: the invoice and all its orders → `at_customs` (D-AS-12 Q1). */
    public function customs(Invoice $invoice, User $by): void
    {
        DB::transaction(function () use ($invoice, $by) {
            $locked = $this->lockedAt($invoice, Invoice::PICKUP, Invoice::AT_CUSTOMS);
            foreach ($this->lockedOrders($locked) as $order) {
                $this->orders->step($order, Order::AT_CUSTOMS, $by);
            }
            $locked->update(['status' => Invoice::AT_CUSTOMS]);
            $invoice->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /**
     * O8 «Ստացված»: per row that was not ignored, the damaged quantity (0 … the row's; missing = 0) goes to `damaged_items`,
     * the rest into the warehouse with no place (D-AS-6 (1), (2)); the invoice and its orders → `received`. One transaction:
     * a refusal or a failure leaves no stock and no damaged row.
     *
     * @param  array<int|string, int>  $damaged  invoice line id => the damaged quantity in thousandths
     * @return array{stocked: int, damaged: int} what went in, in thousandths
     */
    public function receive(Invoice $invoice, array $damaged, User $by): array
    {
        return DB::transaction(function () use ($invoice, $damaged, $by) {
            $locked = $this->lockedAt($invoice, Invoice::AT_CUSTOMS, Invoice::RECEIVED);
            $rows = InvoiceLine::query()->where('invoice_id', $locked->id)->where('is_ignored', false)->orderBy('row_no')->get()->keyBy('id');
            foreach (array_keys($damaged) as $id) {
                if (! $rows->has((int) $id)) {
                    throw Refusal::on("damaged.{$id}", 'damaged_row_unknown');
                }
            }
            $parts = Part::query()->whereKey($rows->pluck('part_id')->unique())->get()->keyBy('id');
            $total = ['stocked' => 0, 'damaged' => 0];
            foreach ($rows as $row) {
                $have = Quantity::toMilli($row->quantity);
                $bad = (int) ($damaged[$row->id] ?? 0);
                if ($bad < 0 || $bad > $have) {
                    throw Refusal::on("damaged.{$row->id}", 'damaged_above', ['max' => Quantity::human($have)]);
                }
                Quantity::refuseFraction($bad, $parts[$row->part_id]->unit, "damaged.{$row->id}"); // D-AS-16
                if ($have - $bad > 0) {
                    $this->stock->put($parts[$row->part_id], Place::none(), $have - $bad);
                }
                if ($bad > 0) {
                    DamagedItem::query()->create([
                        'invoice_line_id' => $row->id, 'part_id' => $row->part_id, 'quantity' => Quantity::format($bad), 'user_id' => $by->id, 'created_at' => now(),
                    ]);
                }
                $total['stocked'] += $have - $bad;
                $total['damaged'] += $bad;
            }
            foreach ($this->lockedOrders($locked) as $order) {
                $this->orders->step($order, Order::RECEIVED, $by);
            }
            $locked->update(['status' => Invoice::RECEIVED]);
            $invoice->setRawAttributes($locked->getAttributes(), true);

            return $total;
        });
    }

    public static function numberTaken(int $supplierId, string $number): bool
    {
        return Invoice::query()->where('supplier_id', $supplierId)->whereRaw('lower(number) = ?', [mb_strtolower(Text::clean($number))])->exists();
    }

    /**
     * The preview's shape (and the invoice page's): the rows grouped by the order they found, the rest apart, the totals of
     * what counts (ignored rows count nowhere — D-AS-12).
     *
     * @param  list<array{row: InvoiceRow, order: ?Order, line: ?OrderLine, part_id: ?int, old_code: bool, reason: ?string, other: ?Order}>  $rows
     * @return array{orders: list<array<string, mixed>>, ignored: list<array<string, mixed>>, totals: array<string, int|string>}
     */
    private static function grouped(array $rows, string $currency): array
    {
        $parts = Part::query()->whereKey(collect($rows)->pluck('part_id')->filter()->unique())->get(['id', 'name_hy', 'name_en', 'oem_code', 'unit'])->keyBy('id');
        $part = fn (?int $id) => $id && isset($parts[$id]) ? ['id' => $id, 'name_hy' => $parts[$id]->name_hy, 'name_en' => $parts[$id]->name_en, 'oem_code' => $parts[$id]->oem_code, 'unit' => $parts[$id]->unit] : null;
        $shape = fn (array $m) => [
            'row_no' => $m['row']->rowNo, 'code' => $m['row']->code, 'description' => $m['row']->description,
            'quantity' => Quantity::human($m['row']->quantityMilli), 'unit_price' => $m['row']->unitPrice, 'amount' => $m['row']->amount,
            'order_no' => $m['row']->orderNo, 'case_no' => $m['row']->caseNo, 'package_no' => $m['row']->packageNo, 'remark' => $m['row']->remark,
            'part' => $part($m['part_id']), 'old_code' => $m['old_code'], 'is_ignored' => $m['line'] === null,
            // an ignored row's own order when it is ours but not active (the preview's group badge — AS-009)
            'other' => $m['other'] ? ['id' => $m['other']->id, 'number' => $m['other']->number, 'status' => $m['other']->status] : null,
            'reason' => $m['reason'] === null ? null : __('app.orders.ignored.'.$m['reason'], [
                'order' => $m['order']?->number ?? $m['other']?->number ?? '', 'number' => $m['row']->orderNo,
                'status' => $m['other'] ? __('app.orders.status.'.$m['other']->status) : '',
                'unit' => $m['part_id'] && isset($parts[$m['part_id']]) ? __('app.units.'.$parts[$m['part_id']]->unit) : '',
            ]),
        ];

        $groups = [];
        $ignored = [];
        $totals = ['rows' => 0, 'ignored' => 0, 'quantity' => 0, 'amount' => 0];
        foreach ($rows as $m) {
            if ($m['line'] === null) {
                $totals['ignored']++;
            } else {
                $totals['rows']++;
                $totals['quantity'] += $m['row']->quantityMilli;
                $totals['amount'] += $m['row']->amount;
            }
            if ($m['order'] === null) {
                $ignored[] = $shape($m);

                continue;
            }
            $groups[$m['order']->id] ??= ['order' => $m['order'], 'rows' => [], 'in_file' => [], 'amount' => 0];
            $groups[$m['order']->id]['rows'][] = $shape($m);
            if ($m['line'] !== null) {
                $groups[$m['order']->id]['in_file'][$m['line']->id] = ($groups[$m['order']->id]['in_file'][$m['line']->id] ?? 0) + $m['row']->quantityMilli;
                $groups[$m['order']->id]['amount'] += $m['row']->amount;
            }
        }

        $lines = OrderLine::query()->whereIn('order_id', array_keys($groups))->with('part:id,name_hy,name_en,oem_code,unit')->orderBy('id')->get()->groupBy('order_id');

        return [
            'orders' => array_values(array_map(fn (array $g) => [
                'id' => $g['order']->id, 'number' => $g['order']->number, 'supplier_order_no' => $g['order']->supplier_order_no,
                'moves' => $g['in_file'] !== [], 'amount' => $g['amount'], 'rows' => $g['rows'],
                'lines' => ($lines[$g['order']->id] ?? collect())->map(fn (OrderLine $l) => [
                    'id' => $l->id, 'part' => $part($l->part_id) ?? ['id' => $l->part_id, 'name_hy' => $l->part->name_hy, 'name_en' => $l->part->name_en, 'oem_code' => $l->part->oem_code, 'unit' => $l->part->unit],
                    'ordered' => Quantity::human(Quantity::toMilli($l->quantity)), 'in_file' => Quantity::human($g['in_file'][$l->id] ?? 0),
                ])->values()->all(),
            ], $groups)),
            'ignored' => $ignored,
            'totals' => [...$totals, 'quantity' => Quantity::human($totals['quantity']), 'currency' => $currency],
        ];
    }

    /** The invoice locked, its status the one this step leaves (refused otherwise, on `status`). */
    private function lockedAt(Invoice $invoice, string $from, string $to): Invoice
    {
        $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
        if ($locked->status !== $from) {
            throw Refusal::on('status', 'invoice_step_refused', [
                'status' => __('app.orders.status.'.$locked->status), 'to' => __('app.orders.status.'.$to),
            ]);
        }

        return $locked;
    }

    /** @return iterable<Order> the invoice's orders (those its kept rows confirm), locked in the order of their ids */
    private function lockedOrders(Invoice $invoice): iterable
    {
        return Order::query()->whereIn('id', InvoiceLine::query()->select('order_id')->where('invoice_id', $invoice->id)->where('is_ignored', false))
            ->orderBy('id')->lockForUpdate()->get();
    }
}
