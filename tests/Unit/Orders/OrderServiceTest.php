<?php

namespace Tests\Unit\Orders;

use App\Models\Order;
use App\Models\OrderFile;
use App\Models\OrderLine;
use App\Models\OrderStatusChange;
use App\Orders\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Orders\Builds;
use Tests\Warehouse\Builds as WarehouseBuilds;
use Tests\TestCase;

/** O2–O6: the order's life — the number, the lines, the status machine (every step allowed and refused), the history. */
final class OrderServiceTest extends TestCase
{
    use Builds, RefreshDatabase, WarehouseBuilds;

    private OrderService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->svc = app(OrderService::class);
    }

    /** @return array<string, string> field => message */
    private function refused(callable $act): array
    {
        try {
            $act();
        } catch (ValidationException $e) {
            return array_map(fn ($m) => $m[0], $e->errors());
        }
        $this->fail('It was not refused.');
    }

    public function test_a_draft_gets_our_number_its_lines_and_its_first_history_row(): void
    {
        $this->partCoded('C2', ['unit' => 'լ']); // a fraction is for a unit with decimals (D-AS-16)
        $order = $this->order(['C1' => '2', 'C2' => '0.5']);

        $this->assertMatchesRegularExpression('/^P-\d{4,}$/', $order->number);
        $this->assertSame(Order::DRAFT, $order->status);
        $this->assertNull($order->supplier_id); // a draft may stay without its supplier (O2)
        $this->assertSame(['2.000', '0.500'], $order->lines()->pluck('quantity')->all());
        $this->assertSame([[null, 'draft']], OrderStatusChange::query()->get(['from_status', 'to_status'])->map(fn ($c) => [$c->from_status, $c->to_status])->all());
    }

    public function test_the_numbers_follow_each_other_and_a_refused_create_never_repeats_one(): void
    {
        $a = $this->order(['C1' => '1']);
        $this->refused(fn () => $this->svc->create(['lines' => []], $this->someone()));
        $b = $this->order(['C1' => '1']);

        $this->assertGreaterThan((int) substr($a->number, 2), (int) substr($b->number, 2));
    }

    public function test_two_parallel_creates_never_get_one_number(): void
    {
        // a second connection to the same database: its nextval runs while this one's transaction is still open
        config(['database.connections.second' => config('database.connections.pgsql')]);
        DB::beginTransaction();
        $here = OrderService::nextNumber();
        $there = sprintf('P-%04d', (int) DB::connection('second')->selectOne("select nextval('orders_number_seq') as n")->n);
        DB::rollBack(); // rolled back — the number is still never given again
        $after = OrderService::nextNumber();
        DB::connection('second')->disconnect();

        $this->assertCount(3, array_unique([$here, $there, $after]));
    }

    public function test_the_lines_are_refused_on_their_field(): void
    {
        $by = $this->someone();
        $part = $this->partCoded('C1');
        $nocode = $this->part(['oem_code' => null, 'name_hy' => 'Անկոդ']);

        $this->assertSame(['lines' => 'Ավելացրեք առնվազն մեկ պահեստամաս։'], $this->refused(fn () => $this->svc->create(['lines' => []], $by)));
        $this->assertSame(['lines.1.part_id' => '«Անկոդ»-ը կոդ չունի։ Նախ պահեստում տվեք դրա կոդը, հետո պատվիրեք։'],
            $this->refused(fn () => $this->svc->create(['lines' => [['part_id' => $part->id, 'quantity' => 1000], ['part_id' => $nocode->id, 'quantity' => 1000]]], $by)));
        $this->assertArrayHasKey('lines.1.part_id', $this->refused(fn () => $this->svc->create(['lines' => [['part_id' => $part->id, 'quantity' => 1000], ['part_id' => $part->id, 'quantity' => 2000]]], $by)));
        $this->assertArrayHasKey('lines.0.quantity', $this->refused(fn () => $this->svc->create(['lines' => [['part_id' => $part->id, 'quantity' => 0]]], $by)));
        $this->assertSame(0, Order::query()->count());
    }

    public function test_waiting_needs_the_supplier_and_an_archived_supplier_is_not_offered(): void
    {
        $by = $this->someone();
        $line = ['part_id' => $this->partCoded('C1')->id, 'quantity' => 1000];

        $this->assertSame(['supplier_id' => 'Ընտրեք մատակարարը․ սպասման մեջ պատվերը պետք է ունենա մատակարար։'],
            $this->refused(fn () => $this->svc->create(['lines' => [$line]], $by, toWaiting: true)));
        $old = $this->supplier('Old', active: false);
        $this->assertArrayHasKey('supplier_id', $this->refused(fn () => $this->svc->create(['supplier_id' => $old->id, 'lines' => [$line]], $by)));

        $draft = $this->order(['C1' => '1']);
        $this->assertArrayHasKey('supplier_id', $this->refused(fn () => $this->svc->toWaiting($draft, $by)));
        $draft->update(['supplier_id' => $this->supplier()->id]);
        $this->svc->toWaiting($draft, $by);
        $this->assertSame(Order::WAITING, $draft->refresh()->status);
    }

    public function test_an_edit_keeps_the_lines_it_keeps_and_works_only_in_draft_and_waiting(): void
    {
        $s = $this->supplier();
        $order = $this->order(['C1' => '1', 'C2' => '2'], $s, Order::WAITING);
        $kept = $order->lines()->where('part_id', $this->partCoded('C1')->id)->value('id');

        $this->svc->update($order, ['supplier_id' => $s->id, 'lines' => [
            ['part_id' => $this->partCoded('C1')->id, 'quantity' => 5000], ['part_id' => $this->partCoded('C3')->id, 'quantity' => 1000],
        ]], $this->someone());

        $lines = $order->lines()->get();
        $this->assertSame(['5.000', '1.000'], $lines->pluck('quantity')->all());
        $this->assertSame($kept, $lines->first()->id);
        $this->assertSame(Order::WAITING, $order->refresh()->status);
        // a waiting order keeps its supplier
        $this->assertArrayHasKey('supplier_id', $this->refused(fn () => $this->svc->update($order, ['supplier_id' => null, 'lines' => [['part_id' => $this->partCoded('C1')->id, 'quantity' => 1000]]], $this->someone())));

        $this->svc->activate($order, '261210MS09688ED', null, $this->someone());
        $this->assertSame(['status' => 'Պատվերը «Ակտիվ» է․ այլևս չի խմբագրվում։'],
            $this->refused(fn () => $this->svc->update($order, ['supplier_id' => $s->id, 'lines' => [['part_id' => $this->partCoded('C1')->id, 'quantity' => 1000]]], $this->someone())));
    }

    public function test_activate_needs_a_number_unique_per_supplier_ignoring_case_spaces_and_dashes(): void
    {
        $s = $this->supplier();
        $a = $this->order(['C1' => '1'], $s, Order::ACTIVE, '261210MS09688ED');
        $b = $this->order(['C1' => '1'], $s, Order::WAITING);
        $other = $this->order(['C1' => '1'], $this->supplier('Other'), Order::WAITING);

        $this->assertSame(['supplier_order_no' => "Այս համարով պատվեր այս մատակարարի մոտ արդեն կա՝ {$a->number}։"],
            $this->refused(fn () => $this->svc->activate($b, ' 261210-ms09688ed ', null, $this->someone())));
        $this->assertArrayHasKey('supplier_order_no', $this->refused(fn () => $this->svc->activate($b, ' - ', null, $this->someone())));
        $this->assertSame(Order::WAITING, $b->refresh()->status);

        $this->svc->activate($other, '261210MS09688ED', null, $this->someone()); // another supplier may have the same number
        $this->assertSame(Order::ACTIVE, $other->refresh()->status);
    }

    public function test_a_cancelled_order_frees_its_number_for_the_order_made_again(): void
    {
        $s = $this->supplier();
        $wrong = $this->order(['C1' => '1'], $s, Order::ACTIVE, '261210MS09688ED');
        $this->svc->cancel($wrong, 'A wrong line', $this->someone());
        $again = $this->order(['C1' => '2'], $s, Order::WAITING);

        $this->svc->activate($again, '261210MS09688ED', null, $this->someone());

        $this->assertSame(Order::ACTIVE, $again->refresh()->status);
        $this->assertSame('261210MS09688ED', $wrong->refresh()->supplier_order_no); // the cancelled keeps it, for its history
    }

    public function test_activate_keeps_the_contract_file(): void
    {
        Storage::fake('local');
        $order = $this->order(['C1' => '1'], $this->supplier(), Order::WAITING);

        $this->svc->activate($order, 'N-1', UploadedFile::fake()->create('PO CONTRACT.xlsx', 12), $this->someone());

        $file = OrderFile::query()->sole();
        $this->assertSame([OrderFile::PO_CONTRACT, 'PO CONTRACT.xlsx'], [$file->kind, $file->original_name]);
        Storage::disk('local')->assertExists($file->path);
    }

    public function test_every_step_allowed_and_refused(): void
    {
        $by = $this->someone();
        $allowed = [
            Order::DRAFT => [Order::WAITING, Order::CANCELLED],
            Order::WAITING => [Order::ACTIVE, Order::CANCELLED],
            Order::ACTIVE => [Order::PICKUP, Order::CANCELLED],
            Order::PICKUP => [Order::AT_CUSTOMS],
            Order::AT_CUSTOMS => [Order::RECEIVED],
            Order::RECEIVED => [],
            Order::CANCELLED => [],
        ];
        $s = $this->supplier();
        foreach ($allowed as $from => $to) {
            foreach (Order::STATUSES as $target) {
                $order = Order::query()->create([
                    'number' => OrderService::nextNumber(), 'scenario_id' => \App\Models\OrderScenario::china()->id, 'supplier_id' => $s->id,
                    'status' => $from, 'supplier_order_no' => 'N'.uniqid(), 'cancel_reason' => $from === Order::CANCELLED ? 'x' : null, 'created_by' => $by->id,
                ]);
                if ($target === Order::CANCELLED) {
                    $order->update(['cancel_reason' => 'x']); // cancel() writes it before its step
                }
                $ok = in_array($target, $to, true);
                try {
                    DB::transaction(fn () => $this->svc->step($this->svc->locked($order), $target, $by));
                    $this->assertTrue($ok, "{$from} → {$target} must be refused");
                    $this->assertSame($target, $order->refresh()->status);
                } catch (ValidationException $e) {
                    $this->assertFalse($ok, "{$from} → {$target} must be allowed");
                    $this->assertArrayHasKey('status', $e->errors());
                    $this->assertSame($from, $order->refresh()->status);
                }
            }
        }
    }

    public function test_cancel_needs_a_reason_and_only_before_the_invoice(): void
    {
        $order = $this->order(['C1' => '1'], $this->supplier(), Order::ACTIVE);
        $this->assertSame(['reason' => 'Գրեք, թե ինչու է պատվերը չեղարկվում։'], $this->refused(fn () => $this->svc->cancel($order, '  ', $this->someone())));

        $this->svc->cancel($order, 'No stock', $this->someone());
        $this->assertSame([Order::CANCELLED, 'No stock'], [$order->refresh()->status, $order->cancel_reason]);
        $this->assertSame(['draft', 'waiting', 'active', 'cancelled'], OrderStatusChange::query()->where('order_id', $order->id)->orderBy('id')->pluck('to_status')->all());

        $this->assertSame(['status' => 'Պատվերը «Չեղարկված» է․ այլևս չի չեղարկվում (միայն մինչև ինվոյսը)։'],
            $this->refused(fn () => $this->svc->cancel($order, 'again', $this->someone())));
    }

    public function test_a_file_is_kept_and_deleted_while_the_order_is_not_received(): void
    {
        Storage::fake('local');
        $order = $this->order(['C1' => '1'], $this->supplier(), Order::ACTIVE);
        $file = $this->svc->addFile($order, UploadedFile::fake()->create('scan.pdf', 5), 'other', $this->someone());
        Storage::disk('local')->assertExists($file->path);

        $this->svc->deleteFile($order, $file);
        Storage::disk('local')->assertMissing($file->path);

        $order->update(['status' => Order::RECEIVED]);
        $this->assertSame(['file' => 'Պատվերը ստացված է․ դրա ֆայլերն այլևս չեն փոխվում։'],
            $this->refused(fn () => $this->svc->addFile($order, UploadedFile::fake()->create('late.pdf', 5), 'other', $this->someone())));
    }

    public function test_a_removed_or_cancelled_new_line_gives_the_remaining_back(): void
    {
        $s = $this->supplier();
        $old = $this->order(['C1' => '5'], $s, Order::ACTIVE, 'N-OLD');
        $this->invoice([['C1', '2', 'N-OLD']]);
        $oldLine = OrderLine::query()->where('order_id', $old->id)->sole();
        $new = app(\App\Orders\RemainingService::class)->newOrder($s->id, [['line_id' => $oldLine->id, 'quantity' => 3000]], $this->someone());
        $this->assertTrue($oldLine->refresh()->is_filled);

        $this->svc->cancel($new, 'Not needed', $this->someone());

        $oldLine->refresh();
        $this->assertFalse($oldLine->is_filled);
        $this->assertNull($oldLine->carried_to_line_id);
    }
}
