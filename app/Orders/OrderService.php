<?php

namespace App\Orders;

use App\Models\Order;
use App\Models\OrderFile;
use App\Models\OrderLine;
use App\Models\OrderScenario;
use App\Models\OrderStatusChange;
use App\Models\Part;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WorkOrderPart;
use App\Warehouse\Quantity;
use App\Warehouse\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * An order's life (O2–O6, D-AS-4, -12, -13): create (a draft, or straight to `waiting`), edit in `draft` / `waiting`, the
 * steps `waiting` and `active`, the cancel, the files. Every write runs in one transaction with the order's row locked and
 * its status read again under the lock; every step writes one `order_status_changes` row (who, when). The invoice's steps
 * (`pickup`, `at_customs`, `received`) are `InvoiceService`'s and come through step().
 */
final class OrderService
{
    /** The steps an order may take (D-AS-4); the cancel only before an invoice (D-AS-13 Q1). */
    private const STEPS = [
        Order::DRAFT => [Order::WAITING, Order::CANCELLED],
        Order::WAITING => [Order::ACTIVE, Order::CANCELLED],
        Order::ACTIVE => [Order::PICKUP, Order::CANCELLED],
        Order::PICKUP => [Order::AT_CUSTOMS],
        Order::AT_CUSTOMS => [Order::RECEIVED],
    ];

    /** Where the files are kept (the private local disk: storage/app/private/…). */
    public const DISK = 'local';

    /**
     * O2: a new order of the one scenario, our number given in the same transaction; `$toWaiting` is «Ուղարկել սպասման».
     *
     * @param  array{supplier_id?: ?int, lines: list<array{part_id: int, quantity: int}>}  $data  quantities in thousandths
     */
    public function create(array $data, User $by, bool $toWaiting = false): Order
    {
        $lines = $this->checkedLines($data['lines']);
        $supplier = $this->checkedSupplier($data['supplier_id'] ?? null, null);
        if ($toWaiting) {
            $this->refuseNotReady($supplier, $lines);
        }

        return DB::transaction(function () use ($lines, $supplier, $by, $toWaiting) {
            $order = Order::query()->create([
                'number' => self::nextNumber(),
                'scenario_id' => OrderScenario::china()->id,
                'supplier_id' => $supplier?->id,
                'status' => Order::DRAFT,
                'created_by' => $by->id,
            ]);
            $this->record($order, null, Order::DRAFT, $by);
            foreach ($lines as $line) {
                $order->lines()->create(['part_id' => $line['part_id'], 'quantity' => Quantity::format($line['quantity'])]);
            }
            if ($toWaiting) {
                $this->move($order, Order::WAITING, $by);
            }

            return $order;
        });
    }

    /**
     * O3: the supplier and the lines of an order in `draft` or `waiting` — a part kept keeps its line (its id), a part left out
     * loses it, a new part gets one. A `waiting` order keeps its supplier and a line.
     *
     * @param  array{supplier_id?: ?int, lines: list<array{part_id: int, quantity: int}>}  $data
     */
    public function update(Order $order, array $data, User $by, bool $toWaiting = false): Order
    {
        $lines = $this->checkedLines($data['lines']);

        return DB::transaction(function () use ($order, $data, $lines, $by, $toWaiting) {
            $locked = $this->locked($order);
            if (! in_array($locked->status, Order::EDITABLE, true)) {
                throw Refusal::on('status', 'not_editable', ['status' => __('app.orders.status.'.$locked->status)]);
            }
            $supplier = $this->checkedSupplier($data['supplier_id'] ?? null, $locked->supplier_id);
            if ($toWaiting || $locked->status === Order::WAITING) {
                $this->refuseNotReady($supplier, $lines);
            }

            $locked->update(['supplier_id' => $supplier?->id]);
            $wanted = collect($lines)->keyBy('part_id');
            $old = $locked->lines()->get()->keyBy('part_id');
            foreach ($old as $partId => $line) {
                if (! $wanted->has($partId)) {
                    $this->release($line);
                    $line->delete();
                }
            }
            foreach ($wanted as $partId => $line) {
                $old->has($partId)
                    ? $old[$partId]->update(['quantity' => Quantity::format($line['quantity'])])
                    : $locked->lines()->create(['part_id' => $partId, 'quantity' => Quantity::format($line['quantity'])]);
            }
            if ($toWaiting && $locked->status === Order::DRAFT) {
                $this->move($locked, Order::WAITING, $by);
            }
            $order->setRawAttributes($locked->getAttributes(), true);

            return $order;
        });
    }

    /**
     * «Կցել պատվերին» (D-AS-25 (6), -36 Q2 (a)): parts added to an existing order in `draft` or `waiting` only — the quantity
     * added to the part's line, or a new line (B-ORDER-9). Runs inside the caller's transaction; the order locked here.
     *
     * @param  array<int, int>  $parts  part id => the quantity in thousandths
     * @return array<int, OrderLine> part id => its line in the order
     */
    public function attach(Order $order, array $parts, string $field = 'order_id'): array
    {
        $locked = $this->locked($order);
        if (! in_array($locked->status, Order::EDITABLE, true)) {
            throw Refusal::on($field, 'attach_not_editable', ['number' => $locked->number, 'status' => __('app.orders.status.'.$locked->status)]);
        }
        $lines = $locked->lines()->orderBy('id')->lockForUpdate()->get()->keyBy('part_id');
        $out = [];
        foreach ($parts as $partId => $milli) {
            $line = $lines[$partId] ?? null;
            $line === null
                ? $line = $locked->lines()->create(['part_id' => $partId, 'quantity' => Quantity::format($milli)])
                : $line->update(['quantity' => Quantity::format(Quantity::toMilli($line->quantity) + $milli)]);
            $out[$partId] = $line;
        }
        $locked->touch();

        return $out;
    }

    /** O2 / O3: a draft goes to `waiting` — it needs its supplier and a line. */
    public function toWaiting(Order $order, User $by): void
    {
        DB::transaction(function () use ($order, $by) {
            $locked = $this->locked($order);
            $this->refuseStep($locked, Order::WAITING);
            $supplier = $locked->supplier_id ? Supplier::query()->find($locked->supplier_id) : null;
            $this->refuseNotReady($supplier, $locked->lines()->get()->all());
            $this->move($locked, Order::WAITING, $by);
            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /**
     * O4: «Ակտիվացնել» — the supplier's order number (the PO contract's `Contract No`), unique per supplier ignoring case,
     * spaces and dashes (the refusal names the other order); the contract's file, when given, kept with the order.
     */
    public function activate(Order $order, string $supplierOrderNo, ?UploadedFile $contract, User $by): void
    {
        $number = Text::clean($supplierOrderNo);
        if (Text::code($number) === '') {
            throw Refusal::on('supplier_order_no', 'supplier_order_no_letters');
        }

        DB::transaction(function () use ($order, $number, $contract, $by) {
            $locked = $this->locked($order);
            $this->refuseStep($locked, Order::ACTIVE);
            // the supplier's row locked: two orders of one supplier activated at once with one number — the second is refused
            Supplier::query()->whereKey($locked->supplier_id)->lockForUpdate()->first();
            $other = self::bySupplierNumber($locked->supplier_id, $number)->whereKeyNot($locked->id)->first();
            if ($other !== null) {
                throw Refusal::on('supplier_order_no', 'supplier_order_no_taken', ['number' => $other->number]);
            }
            try {
                DB::transaction(fn () => $locked->update(['supplier_order_no' => $number]));
            } catch (UniqueConstraintViolationException) {
                throw Refusal::on('supplier_order_no', 'supplier_order_no_taken', ['number' => '—']);
            }
            $this->move($locked, Order::ACTIVE, $by);
            if ($contract !== null) {
                $this->storeFile($locked, $contract, OrderFile::PO_CONTRACT, $by);
            }
            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /** O6: cancel in `draft`, `waiting` or `active` only (D-AS-13 Q1), the reason required. */
    public function cancel(Order $order, string $reason, User $by): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw Refusal::on('reason', 'reason_required');
        }

        DB::transaction(function () use ($order, $reason, $by) {
            $locked = $this->locked($order);
            $this->refuseStep($locked, Order::CANCELLED);
            $locked->update(['cancel_reason' => $reason]);
            // a cancelled order brings nothing: the remaining carried into its lines goes back to the general «Մնացած» (O10)
            foreach ($locked->lines()->get() as $line) {
                $this->release($line);
            }
            // a work order's missing ordered in it is missing again — it may be ordered anew (B-EXIT-14)
            WorkOrderPart::query()->whereIn('order_line_id', $locked->lines()->select('id'))->update(['order_line_id' => null]);
            $this->move($locked, Order::CANCELLED, $by);
            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /** O5: a file kept with the order (the PO contract or another) — while the order is not `received`. */
    public function addFile(Order $order, UploadedFile $file, string $kind, User $by): OrderFile
    {
        return DB::transaction(function () use ($order, $file, $kind, $by) {
            $locked = $this->locked($order);
            if ($locked->status === Order::RECEIVED) {
                throw Refusal::on('file', 'files_closed');
            }

            return $this->storeFile($locked, $file, $kind, $by);
        });
    }

    public function deleteFile(Order $order, OrderFile $file): void
    {
        DB::transaction(function () use ($order, $file) {
            $locked = $this->locked($order);
            if ($locked->status === Order::RECEIVED) {
                throw Refusal::on('file', 'files_closed');
            }
            $file->delete();
        });
        Storage::disk(self::DISK)->delete($file->path);
    }

    /**
     * One step of a locked order, refused when its status does not allow it — the invoice's steps come here too.
     */
    public function step(Order $locked, string $to, User $by): void
    {
        $this->refuseStep($locked, $to);
        $this->move($locked, $to, $by);
    }

    /** Our next number, `P-0001` … (Q2): from the sequence — never reused, distinct under parallel creates. */
    public static function nextNumber(): string
    {
        return sprintf('P-%04d', (int) DB::selectOne("select nextval('orders_number_seq') as n")->n);
    }

    /** The orders of a supplier (not cancelled) whose own number is this one, compared ignoring case, spaces and dashes (the unique index's expression). */
    public static function bySupplierNumber(?int $supplierId, string $number): Builder
    {
        return Order::query()->where('supplier_id', $supplierId)->where('status', '<>', Order::CANCELLED)
            ->whereRaw("upper(regexp_replace(supplier_order_no, '[^[:alnum:]]', '', 'g')) = ?", [Text::code($number)]);
    }

    public function locked(Order $order): Order
    {
        return Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
    }

    public function record(Order $order, ?string $from, string $to, User $by): void
    {
        OrderStatusChange::query()->create(['order_id' => $order->id, 'from_status' => $from, 'to_status' => $to, 'user_id' => $by->id, 'created_at' => now()]);
    }

    private function move(Order $locked, string $to, User $by): void
    {
        $from = $locked->status;
        $locked->update(['status' => $to]);
        $this->record($locked, $from, $to, $by);
    }

    private function refuseStep(Order $locked, string $to): void
    {
        if (! in_array($to, self::STEPS[$locked->status] ?? [], true)) {
            throw Refusal::on('status', $to === Order::CANCELLED ? 'not_cancellable' : 'step_refused', [
                'status' => __('app.orders.status.'.$locked->status), 'to' => __('app.orders.status.'.$to),
            ]);
        }
    }

    /** A line removed (or its order cancelled): the old lines whose remaining it took are remaining again (O10, B-REMAIN-8). */
    private function release(OrderLine $line): void
    {
        OrderLine::query()->where('carried_to_line_id', $line->id)->get()->each(function (OrderLine $old) {
            $old->update([
                'carried_to_line_id' => null,
                'is_filled' => Quantity::toMilli($old->confirmed_quantity) >= Quantity::toMilli($old->quantity),
            ]);
        });
    }

    private function storeFile(Order $order, UploadedFile $file, string $kind, User $by): OrderFile
    {
        $path = $file->store('orders/'.$order->id, self::DISK);
        if ($path === false) {
            throw Refusal::on('file', 'file_not_saved');
        }
        DB::afterRollBack(fn () => Storage::disk(self::DISK)->delete($path));

        return OrderFile::query()->create([
            'order_id' => $order->id, 'kind' => $kind, 'path' => $path, 'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'size' => (int) $file->getSize(), 'user_id' => $by->id, 'created_at' => now(),
        ]);
    }

    /**
     * A line per part (O2: a part once), each part with its code (D-AS-11 Q1) — the refusal on the line's field.
     *
     * @param  list<array{part_id: int, quantity: int}>  $lines
     * @return list<array{part_id: int, quantity: int}>
     */
    private function checkedLines(array $lines): array
    {
        if ($lines === []) {
            throw Refusal::on('lines', 'lines_required');
        }
        $parts = Part::query()->whereKey(array_column($lines, 'part_id'))->get(['id', 'oem_code', 'name_hy', 'unit'])->keyBy('id');
        $seen = [];
        foreach ($lines as $i => $line) {
            $part = $parts[$line['part_id']] ?? null;
            if ($part === null) {
                throw Refusal::on("lines.{$i}.part_id", 'part_missing');
            }
            if (Text::code((string) $part->oem_code) === '') {
                throw Refusal::on("lines.{$i}.part_id", 'part_no_code', ['part' => $part->name_hy]);
            }
            if (isset($seen[$part->id])) {
                throw Refusal::on("lines.{$i}.part_id", 'part_twice', ['part' => $part->name_hy]);
            }
            if ($line['quantity'] <= 0) {
                throw Refusal::on("lines.{$i}.quantity", 'quantity_positive');
            }
            Quantity::refuseFraction($line['quantity'], $part->unit, "lines.{$i}.quantity"); // D-AS-16
            $seen[$part->id] = true;
        }

        return array_values($lines);
    }

    /** The order's supplier: an active one, unless it is the one the order already has (archived meanwhile). */
    private function checkedSupplier(?int $id, ?int $current): ?Supplier
    {
        if ($id === null) {
            return null;
        }
        $supplier = Supplier::query()->find($id);
        if ($supplier === null || (! $supplier->is_active && $supplier->id !== $current)) {
            throw Refusal::on('supplier_id', 'supplier_archived');
        }

        return $supplier;
    }

    /** `waiting` needs the supplier and at least one line (O2). @param array<mixed> $lines */
    private function refuseNotReady(?Supplier $supplier, array $lines): void
    {
        if ($supplier === null) {
            throw Refusal::on('supplier_id', 'supplier_required');
        }
        if ($lines === []) {
            throw Refusal::on('lines', 'lines_required');
        }
    }
}
