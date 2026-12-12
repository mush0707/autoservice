<?php

namespace Tests\Feature\Service;

use App\Console\Commands\CheckWholeQuantities;
use App\Models\Client;
use App\Models\Part;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Warehouse\Library\PartService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ServiceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Clients\Builds;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** What the service ties to the warehouse (a part named by a work order is kept, its quantities counted whole) and the seeders. */
final class ServiceTiesTest extends TestCase
{
    use Builds, Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
    }

    public function test_a_part_a_work_order_asked_for_is_never_deleted(): void
    {
        $this->actingAs($this->admin());
        $order = $this->workOrder();
        $part = $this->part();
        WorkOrderPart::query()->create(['work_order_id' => $order->id, 'part_id' => $part->id, 'quantity' => '1', 'price' => 1]);

        $this->delete("/warehouse/parts/{$part->id}")->assertSessionHasErrors(['part' => "Պահեստամասը չի ջնջվում․ այն կա պատվերում, տեխսպասարկումում, վաճառքում, ինվոյսում կամ դուրսգրումում՝ {$order->number}։ Արխիվացրեք այն։"]);
        $this->assertNotNull($part->fresh());
    }

    public function test_a_work_orders_quantities_are_in_the_whole_units_check(): void
    {
        $order = $this->workOrder();
        $part = $this->part();
        DB::table('work_order_parts')->insert(['work_order_id' => $order->id, 'part_id' => $part->id, 'quantity' => '1.500', 'price' => 1, 'status' => 'requested', 'issued_quantity' => 0, 'created_at' => now(), 'updated_at' => now()]);

        $this->assertSame(1, CheckWholeQuantities::fractions()['work_order_parts.quantity']);
        $this->assertTrue(PartService::holdsFraction($part->id));
    }

    public function test_the_seed_gives_the_library_and_the_demo_every_open_status_and_a_cancel(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertGreaterThan(5, Service::query()->count());
        $this->seed(DatabaseSeeder::class); // idempotent
        $before = Service::query()->count();
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($before, Service::query()->count());
        // the owner renamed a group: the next seed neither restores nor duplicates it (B-SERVICE-1)
        ServiceGroup::query()->orderBy('id')->first()->update(['name_hy' => 'Մոտոր', 'name_en' => 'Motor']);
        $groups = ServiceGroup::query()->count();
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($groups, ServiceGroup::query()->count());

        $this->part(['name_hy' => 'Յուղի ֆիլտր', 'sale_price' => 3000]);
        $this->part(['name_hy' => 'Ամորտիզատոր', 'sale_price' => 45000]);
        $this->seed(ServiceDemoSeeder::class);
        $this->assertEqualsCanonicalizing([WorkOrder::ACCEPTED, WorkOrder::IN_WORK, WorkOrder::READY, WorkOrder::CANCELLED], WorkOrder::query()->pluck('status')->all());
        $this->assertSame(4, Client::query()->count());
        $this->assertSame(1, Client::query()->where('kind', 'company')->count());
        $this->assertSame(1, WorkOrderPart::query()->where('status', 'answered')->whereColumn('issued_quantity', '<', 'quantity')->count());
        $this->seed(ServiceDemoSeeder::class); // does nothing the second time
        $this->assertSame(4, WorkOrder::query()->count());
    }
}
