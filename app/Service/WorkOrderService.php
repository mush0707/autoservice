<?php

namespace App\Service;

use App\Models\Car;
use App\Models\Client;
use App\Models\Part;
use App\Models\Sale;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Models\WorkOrderStatusChange;
use App\Models\WorkOrderWork;
use App\Warehouse\Exit\SaleService;
use App\Warehouse\Quantity;
use App\Warehouse\Text;
use Illuminate\Support\Facades\DB;

/**
 * A work order's life (S2–S4, S7, D-AS-23…25, -30): create (`T-0001`, the car's mileage raised), its works, its parts as
 * requests to the warehouse, the steps `accepted` → `in_work` → `ready`, the cancel before `handed_over`. Every write runs in
 * one transaction with the order's row locked and its status read again under the lock; every step writes one
 * `work_order_status_changes` row. «Հանձնել» (`handed_over`) makes the sale of what the warehouse reserved (AS-021, S5).
 */
final class WorkOrderService
{
    public function __construct(private SaleService $sales) {}

    /** The steps of S5 (B-WORK-9); `handed_over` is handOver()'s — it makes the sale (AS-021). */
    private const STEPS = [
        WorkOrder::ACCEPTED => [WorkOrder::IN_WORK],
        WorkOrder::IN_WORK => [WorkOrder::READY],
    ];

    /**
     * S2: a new work order of a client (not archived) for one of its cars; the arrival mileage at least the car's last
     * (B-WORK-3), which it becomes.
     *
     * @param  array{client_id: int, car_id: int, mileage: int, complaint?: ?string}  $data
     */
    public function create(array $data, User $by): WorkOrder
    {
        return DB::transaction(function () use ($data, $by) {
            $client = Client::query()->whereKey($data['client_id'])->lockForUpdate()->firstOrFail();
            if ($client->is_archived) {
                throw Refusal::on('client_id', 'client_archived', ['name' => $client->name]);
            }
            $car = Car::query()->whereKey($data['car_id'])->lockForUpdate()->first();
            if ($car === null || $car->client_id !== $client->id) {
                throw Refusal::on('car_id', 'car_not_clients', ['name' => $client->name]);
            }
            $mileage = (int) $data['mileage'];
            if ($mileage < $car->mileage) {
                throw Refusal::on('mileage', 'mileage_below', ['km' => self::km($car->mileage)]);
            }
            $car->update(['mileage' => $mileage]);
            $complaint = trim((string) ($data['complaint'] ?? ''));

            $order = WorkOrder::query()->create([
                'number' => self::nextNumber(), 'client_id' => $client->id, 'car_id' => $car->id, 'mileage' => $mileage,
                'complaint' => $complaint === '' ? null : $complaint, 'status' => WorkOrder::ACCEPTED, 'created_by' => $by->id,
            ]);
            $this->record($order, null, WorkOrder::ACCEPTED, $by);

            return $order;
        });
    }

    /** S5 (this ticket's part): one step forward — `accepted` → `in_work` → `ready` (B-WORK-9). */
    public function step(WorkOrder $order, string $to, User $by): void
    {
        DB::transaction(function () use ($order, $to, $by) {
            $locked = $this->locked($order);
            if (! in_array($to, self::STEPS[$locked->status] ?? [], true)) {
                throw Refusal::on('status', 'step_refused', ['status' => self::statusWord($locked->status), 'to' => self::statusWord($to)]);
            }
            $this->move($locked, $to, $by);
            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /**
     * S5 «Հանձնել» (D-AS-24 (1), -37 Q1): from `ready` only, one transaction — what the warehouse reserved becomes the sale of
     * the order's client at the order's prices (`S-…`), the stock goes down, the reservations close; a request the warehouse
     * has not answered is left out, named in the answer and kept as not issued (B-EXIT-10). Nothing changes after it.
     *
     * @return array{sale: ?Sale, dropped: list<string>} the sale (none when nothing was issued) and the parts left out
     */
    public function handOver(WorkOrder $order, User $by): array
    {
        return DB::transaction(function () use ($order, $by) {
            $locked = $this->lockedOpen($order, 'status');
            if ($locked->status !== WorkOrder::READY) {
                throw Refusal::on('status', 'handover_not_ready', ['status' => self::statusWord($locked->status), 'to' => self::statusWord(WorkOrder::READY)]);
            }
            $dropped = WorkOrderPart::query()->where('work_order_id', $locked->id)->where('status', WorkOrderPart::REQUESTED)
                ->join('parts', 'parts.id', '=', 'work_order_parts.part_id')->orderBy('work_order_parts.id')->pluck('parts.name_hy')->all();
            $sale = $this->sales->fromWorkOrder($locked, $by);
            $locked->update(['handed_over_at' => now()]);
            $this->move($locked, WorkOrder::HANDED_OVER, $by);
            $order->setRawAttributes($locked->getAttributes(), true);

            return ['sale' => $sale, 'dropped' => $dropped];
        });
    }

    /** S7: cancel before `handed_over`, the reason required; the warehouse's reservations released by the hook (B-WORK-16). */
    public function cancel(WorkOrder $order, string $reason, User $by): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw Refusal::on('reason', 'reason_required');
        }

        DB::transaction(function () use ($order, $reason, $by) {
            $locked = $this->locked($order);
            if (! $locked->isOpen()) {
                throw Refusal::on('reason', 'not_cancellable', ['status' => self::statusWord($locked->status)]);
            }
            $locked->update(['cancel_reason' => $reason]);
            $this->move($locked, WorkOrder::CANCELLED, $by);
            WorkOrderCancelled::dispatch($locked, $by);
            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /**
     * S3: a work from the library (its name and price copied, the price may be given) or typed (its name and price required).
     *
     * @param  array{service_id?: ?int, name?: ?string, price?: ?int, note?: ?string}  $data
     */
    public function addWork(WorkOrder $order, array $data): WorkOrderWork
    {
        return DB::transaction(function () use ($order, $data) {
            $locked = $this->lockedOpen($order, ! empty($data['service_id']) ? 'service_id' : 'name');
            $service = null;
            if (! empty($data['service_id'])) {
                $service = Service::query()->find($data['service_id']);
                if ($service === null || $service->is_archived) {
                    throw Refusal::on('service_id', 'service_archived');
                }
            }
            $name = $service?->name_hy ?? Text::clean((string) ($data['name'] ?? ''));
            if ($name === '') {
                throw Refusal::on('name', 'work_name_required');
            }
            $price = $data['price'] ?? $service?->price;
            if ($price === null) {
                throw Refusal::on('price', 'work_price_required');
            }

            return WorkOrderWork::query()->create([
                'work_order_id' => $locked->id, 'service_id' => $service?->id, 'name' => $name, 'price' => (int) $price, 'note' => self::text($data['note'] ?? null),
            ]);
        });
    }

    /**
     * S3: a work's name, price and note while the order is open (B-WORK-6) — only the keys sent change.
     *
     * @param  array{name?: ?string, price?: int, note?: ?string}  $data
     */
    public function updateWork(WorkOrderWork $work, array $data): void
    {
        DB::transaction(function () use ($work, $data) {
            $this->lockedOpen($work->workOrder, 'price');
            $fields = [];
            if (array_key_exists('name', $data)) {
                $fields['name'] = Text::clean((string) $data['name']);
                if ($fields['name'] === '') {
                    throw Refusal::on('name', 'work_name_required');
                }
            }
            if (array_key_exists('price', $data)) {
                $fields['price'] = (int) $data['price'];
            }
            if (array_key_exists('note', $data)) {
                $fields['note'] = self::text($data['note']);
            }
            $work->update($fields);
        });
    }

    public function removeWork(WorkOrderWork $work): void
    {
        DB::transaction(function () use ($work) {
            $this->lockedOpen($work->workOrder, 'work');
            $work->delete();
        });
    }

    /**
     * S4: a part asked of the warehouse — a part with its code (B-WORK-7), a quantity above 0 (whole for «հատ» /
     * «հավաքածու», D-AS-16), the price prefilled from the part's sale price unless given; a part waiting already in the
     * order is changed, not asked twice.
     *
     * @param  array{part_id: int, quantity: int, price?: ?int}  $data  the quantity in thousandths
     */
    public function addPart(WorkOrder $order, array $data): WorkOrderPart
    {
        return DB::transaction(function () use ($order, $data) {
            $locked = $this->lockedOpen($order, 'part_id');
            $part = Part::query()->find($data['part_id']);
            if ($part === null || $part->is_archived) {
                throw Refusal::on('part_id', 'part_archived');
            }
            if (Text::code((string) $part->oem_code) === '') {
                throw Refusal::on('part_id', 'part_no_code', ['part' => $part->name_hy]);
            }
            $waiting = WorkOrderPart::query()->where('work_order_id', $locked->id)->where('part_id', $part->id)
                ->where('status', WorkOrderPart::REQUESTED)->exists();
            if ($waiting) {
                throw Refusal::on('part_id', 'part_waiting', ['part' => $part->name_hy]);
            }
            $this->refuseQuantity($data['quantity'], $part->unit);

            return WorkOrderPart::query()->create([
                'work_order_id' => $locked->id, 'part_id' => $part->id, 'quantity' => Quantity::format($data['quantity']),
                'price' => (int) ($data['price'] ?? $part->sale_price), 'status' => WorkOrderPart::REQUESTED,
            ]);
        });
    }

    /**
     * S4: a request's quantity and price while it waits; once the warehouse answered, only its price while the order is open
     * — more of the part is a new request (B-WORK-8).
     *
     * @param  array{quantity?: int, price?: int}  $data  only the keys sent change
     */
    public function updatePart(WorkOrderPart $line, array $data): void
    {
        DB::transaction(function () use ($line, $data) {
            $this->lockedOpen($line->workOrder, 'price');
            $locked = WorkOrderPart::query()->whereKey($line->id)->lockForUpdate()->firstOrFail();
            $fields = isset($data['price']) ? ['price' => (int) $data['price']] : [];
            if (isset($data['quantity']) && $data['quantity'] !== Quantity::toMilli($locked->quantity)) {
                if ($locked->status !== WorkOrderPart::REQUESTED) {
                    throw Refusal::on('quantity', 'part_answered');
                }
                $this->refuseQuantity($data['quantity'], (string) Part::query()->whereKey($locked->part_id)->value('unit'));
                $fields['quantity'] = Quantity::format($data['quantity']);
            }
            $locked->update($fields);
            $line->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /** S4: a request removed while it waits; an answered one stays (its parts are reserved — B-WORK-8). */
    public function removePart(WorkOrderPart $line): void
    {
        DB::transaction(function () use ($line) {
            $this->lockedOpen($line->workOrder, 'part');
            $locked = WorkOrderPart::query()->whereKey($line->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== WorkOrderPart::REQUESTED) {
                throw Refusal::on('part', 'part_answered');
            }
            $locked->delete();
        });
    }

    /** Our next number, `T-0001` … (D-AS-30 Q1): from the sequence — never reused, distinct under parallel creates. */
    public static function nextNumber(): string
    {
        return sprintf('T-%04d', (int) DB::selectOne("select nextval('work_orders_number_seq') as n")->n);
    }

    /** A part line's amount in drams: what the warehouse issued × the price, rounded half up (B-WORK-11). */
    public static function partAmount(string $issued, int $price): int
    {
        return intdiv(Quantity::toMilli($issued) * $price + 500, 1000);
    }

    /** «12 400 կմ»'s number for a refusal. */
    public static function km(int $km): string
    {
        return number_format($km, 0, '.', ' ');
    }

    public static function statusWord(string $status): string
    {
        return (string) __('app.service.status.'.$status);
    }

    private function locked(WorkOrder $order): WorkOrder
    {
        return WorkOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
    }

    /** The order locked and open — a closed one is read-only (B-WORK-12), the refusal on the field the person acted on. */
    private function lockedOpen(WorkOrder $order, string $field): WorkOrder
    {
        $locked = $this->locked($order);
        if (! $locked->isOpen()) {
            throw Refusal::on($field, 'closed', ['number' => $locked->number, 'status' => self::statusWord($locked->status)]);
        }

        return $locked;
    }

    private function refuseQuantity(int $milli, ?string $unit): void
    {
        if ($milli <= 0) {
            throw Refusal::on('quantity', 'quantity_positive');
        }
        if (! Quantity::fits($milli, $unit)) {
            throw Refusal::on('quantity', 'quantity_whole', ['unit' => __('app.units.'.$unit)]);
        }
    }

    private function move(WorkOrder $locked, string $to, User $by): void
    {
        $from = $locked->status;
        $locked->update(['status' => $to]);
        $this->record($locked, $from, $to, $by);
    }

    private function record(WorkOrder $order, ?string $from, string $to, User $by): void
    {
        WorkOrderStatusChange::query()->create(['work_order_id' => $order->id, 'from_status' => $from, 'to_status' => $to, 'user_id' => $by->id, 'created_at' => now()]);
    }

    private static function text(?string $text): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : $text;
    }
}
