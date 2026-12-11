<?php

namespace Tests\Unit\Orders;

use App\Models\Order;
use App\Models\OrderLine;
use App\Orders\RemainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Orders\Builds;
use Tests\Warehouse\Builds as WarehouseBuilds;
use Tests\TestCase;

/** O9, O10: what the invoice did not bring, per order and over all; a new draft from one supplier's picked lines. */
final class RemainingServiceTest extends TestCase
{
    use Builds, RefreshDatabase, WarehouseBuilds;

    private RemainingService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->svc = app(RemainingService::class);
    }

    public function test_only_orders_in_an_invoice_have_a_remaining_ordered_minus_confirmed(): void
    {
        $s = $this->supplier();
        $order = $this->order(['A-1' => '5', 'B-1' => '2', 'C-1' => '1'], $s, Order::ACTIVE, 'ORD-1');
        $this->order(['A-1' => '9'], $s, Order::ACTIVE, 'ORD-2'); // active, not answered yet: nothing remaining
        $this->assertSame([], $this->svc->list());

        $this->invoice([['A-1', '3', 'ORD-1'], ['B-1', '2', 'ORD-1']]);

        $this->assertSame([['A-1', '5', '3', '2'], ['C-1', '1', '0', '1']],
            array_map(fn ($l) => [$l['part']['oem_code'], $l['ordered'], $l['confirmed'], $l['remaining']], $this->svc->list($order->id)));
        $this->assertSame([$order->id => 2], $this->svc->counts([$order->id]));
        $this->assertSame(2, $this->svc->query()->count());
    }

    public function test_a_new_order_takes_one_suppliers_picked_lines_and_they_leave_the_list(): void
    {
        $s = $this->supplier();
        $a = $this->order(['A-1' => '5', 'B-1' => '2'], $s, Order::ACTIVE, 'ORD-1');
        $b = $this->order(['A-1' => '4'], $s, Order::ACTIVE, 'ORD-2');
        $this->invoice([['A-1', '3', 'ORD-1'], ['A-1', '1', 'ORD-2']]);
        $other = $this->supplier('Chongqing');
        $c = $this->order(['B-1' => '2'], $other, Order::ACTIVE, 'ORD-3');
        $this->invoice([['B-1', '1', 'ORD-3']], 'INV-2');

        $this->assertCount(3, $this->svc->list(null, $s->id));
        $this->assertCount(1, $this->svc->list(null, $other->id));
        $line = fn (Order $o, string $code) => OrderLine::query()->where('order_id', $o->id)->where('part_id', $this->partCoded($code)->id)->sole();

        // another supplier's line is not this supplier's to pick
        $this->assertSame(['lines.0.line_id'], array_keys($this->refusal(fn () => $this->svc->newOrder($s->id, [['line_id' => $line($c, 'B-1')->id, 'quantity' => 1000]], $this->someone()))));
        $this->assertSame(['lines'], array_keys($this->refusal(fn () => $this->svc->newOrder($s->id, [], $this->someone()))));

        $new = $this->svc->newOrder($s->id, [
            ['line_id' => $line($a, 'A-1')->id, 'quantity' => 2000], ['line_id' => $line($b, 'A-1')->id, 'quantity' => 3000], ['line_id' => $line($a, 'B-1')->id, 'quantity' => 2000],
        ], $this->someone());

        $this->assertSame([Order::DRAFT, $s->id], [$new->status, $new->supplier_id]);
        $this->assertSame([['A-1', '5.000'], ['B-1', '2.000']], $new->lines()->with('part')->get()->map(fn ($l) => [$l->part->oem_code, $l->quantity])->all());
        $this->assertSame([], $this->svc->list(null, $s->id));
        $this->assertSame($line($new, 'A-1')->id, $line($a, 'A-1')->carried_to_line_id);
        $this->assertTrue($line($b, 'A-1')->is_filled);
        // the old order still shows what it lacked: ordered 5, confirmed 3
        $this->assertSame(['5.000', '3.000'], [$line($a, 'A-1')->quantity, $line($a, 'A-1')->confirmed_quantity]);

        // the same line picked again (another person, the list not reloaded) is refused
        $this->assertSame(['lines.0.line_id'], array_keys($this->refusal(fn () => $this->svc->newOrder($s->id, [['line_id' => $line($a, 'A-1')->id, 'quantity' => 1000]], $this->someone()))));

        // a part without its code (a first-import part) is refused on the picked line — the field the window draws
        $cLine = $line($c, 'B-1');
        $cLine->part->update(['oem_code' => null]);
        $this->assertSame(['lines.0.line_id'], array_keys($this->refusal(fn () => $this->svc->newOrder($other->id, [['line_id' => $cLine->id, 'quantity' => 1000]], $this->someone()))));
    }

    /** @return array<string, string> */
    private function refusal(callable $act): array
    {
        try {
            $act();
        } catch (ValidationException $e) {
            return array_map(fn ($m) => $m[0], $e->errors());
        }
        $this->fail('It was not refused.');
    }
}
