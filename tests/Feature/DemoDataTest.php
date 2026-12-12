<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderScenario;
use App\Models\Part;
use App\Models\Service;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseCell;
use App\Models\WorkOrder;
use App\Models\WorkOrderWork;
use App\Service\WorkOrderService;
use App\Services\DemoDataService;
use App\Warehouse\Stock\Place;
use App\Warehouse\Stock\StockService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\OrdersDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** The demo data (AS-026, D-AS-53, B-DEMO-1…8): recorded when written, counted for the header, removed by the admin. */
final class DemoDataTest extends TestCase
{
    use Http, RefreshDatabase;

    /** The tables the demo may write without recording them: what B-DEMO-2 keeps and the shared stock (B-DEMO-5). */
    private const KEPT = [
        'users', 'roles', 'permissions', 'user_role', 'role_permission', 'migrations', 'sessions', 'cache', 'cache_locks', 'jobs',
        'parts', 'part_codes', 'part_price_changes', 'part_code_changes', 'part_kinds', 'part_sections', 'part_vehicle_model', 'vehicle_makes', 'vehicle_models',
        'warehouses', 'warehouse_rows', 'warehouse_racks', 'warehouse_cells', 'place_descriptions',
        'services', 'service_groups', 'order_scenarios', 'stock', 'demo_rows',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
        $this->seed(DatabaseSeeder::class);
    }

    private function demo(): void
    {
        $this->seed(DemoSeeder::class);
    }

    private function admin_(): User
    {
        return User::query()->where('email', DatabaseSeeder::ADMIN_EMAIL)->sole();
    }

    /** @return array<string, int> every table's highest id */
    private function maxIds(): array
    {
        $out = [];
        foreach (DB::select("SELECT table_name FROM information_schema.columns WHERE table_schema = current_schema() AND column_name = 'id'") as $t) {
            $out[$t->table_name] = (int) DB::table($t->table_name)->max('id');
        }

        return $out;
    }

    public function test_every_row_the_demo_writes_is_recorded_and_nothing_is_missed(): void
    {
        $before = $this->maxIds();
        $this->demo();
        $written = 0;
        foreach ($this->maxIds() as $table => $max) {
            if ($max <= ($before[$table] ?? 0)) {
                continue;
            }
            $this->assertTrue(in_array($table, DemoDataService::TABLES, true) || in_array($table, self::KEPT, true),
                "The demo writes «{$table}», which is neither recorded (DemoDataService::TABLES) nor kept (B-DEMO-2)");
            if (! in_array($table, DemoDataService::TABLES, true)) {
                continue;
            }
            $new = DB::table($table)->where('id', '>', $before[$table] ?? 0)->pluck('id')->all();
            $recorded = DB::table('demo_rows')->where('table_name', $table)->pluck('row_id')->all();
            $this->assertEqualsCanonicalizing($new, $recorded, "every new row of {$table} is recorded");
            $written += count($new);
        }
        $this->assertSame($written, DB::table('demo_rows')->count());
        foreach (['suppliers', 'orders', 'invoices', 'clients', 'cars', 'work_orders', 'order_lines', 'invoice_lines', 'client_phones', 'work_order_works'] as $table) {
            $this->assertGreaterThan(0, DB::table('demo_rows')->where('table_name', $table)->count(), $table);
        }
        // every table of the registry is one the purge knows the links of
        foreach (DemoDataService::LINKS as [$child, , $parent]) {
            $this->assertContains($child, DemoDataService::TABLES);
            $this->assertContains($parent, DemoDataService::TABLES);
        }

        $this->demo(); // the second run does nothing
        $this->assertSame($written, DB::table('demo_rows')->count());
    }

    public function test_the_demo_enters_a_production_database_only_through_the_launchers_seeder(): void
    {
        $this->app['env'] = 'production';
        try {
            (new OrdersDemoSeeder)->setContainer($this->app)->__invoke();
            $this->fail('the orders\' demo ran in production on its own');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('DemoSeeder', $e->getMessage());
        }
        (new DemoSeeder)->setContainer($this->app)->__invoke();
        $this->assertTrue(Supplier::query()->where('name', OrdersDemoSeeder::SUPPLIER)->exists());
        $this->assertTrue(Client::query()->where('name', 'Արամ Պետրոսյան')->exists());
    }

    public function test_the_header_counts_the_demo_only_for_the_one_who_may_remove_it(): void
    {
        $this->actingAs($this->admin_())->get('/admin')->assertInertia(fn (Assert $p) => $p->where('demoRows', null));
        $this->demo();
        $this->get('/admin')->assertInertia(fn (Assert $p) => $p
            ->where('demoRows', ['suppliers' => 3, 'orders' => 8, 'invoices' => 3, 'clients' => 4, 'cars' => 5, 'work_orders' => 4]));
        $this->actingAs($this->personWith(['home.view']))->get('/admin')->assertInertia(fn (Assert $p) => $p->where('demoRows', null));
    }

    public function test_the_purge_removes_the_demo_and_its_later_parts_and_keeps_the_rest(): void
    {
        Storage::fake('local');
        $this->demo();
        $heater = Part::query()->whereHas('codes', fn ($q) => $q->where('code', 'C673F280104-3803'))->sole();
        $this->assertSame('1.000', Stock::query()->where('part_id', $heater->id)->sole()->quantity); // the received demo invoice's good row
        // a real receipt beside it, and a person's work added later to a demo work order (a part of it, B-DEMO-3)
        app(StockService::class)->put($heater, Place::none(), 2000);
        $cell = $this->aCell('Z', '99', '99');
        app(StockService::class)->put($heater, Place::cell($cell), 3000);
        $demoOrder = WorkOrder::query()->where('status', WorkOrder::ACCEPTED)->sole();
        app(WorkOrderService::class)->addWork($demoOrder, ['name' => 'Լրացուցիչ ստուգում', 'price' => 1000]);
        // the demo's own request holds all 3 unplaced: it goes with the demo, so it never counts against the take-back
        DB::table('stock_reservations')->insert(['work_order_part_id' => DB::table('work_order_parts')->value('id'),
            'stock_id' => Stock::query()->where('part_id', $heater->id)->whereNull('cell_id')->value('id'), 'quantity' => '3.000', 'user_id' => $this->admin_()->id, 'created_at' => now()]);
        $files = Invoice::query()->pluck('file_path')->all();
        $kept = [
            'parts' => Part::query()->count(), 'services' => Service::query()->count(), 'cells' => WarehouseCell::query()->count(),
            'users' => User::query()->count(), 'scenario' => OrderScenario::query()->count(),
        ];

        // pressed on a demo order's own page: the answer opens the home page, never the record just removed (B-DEMO-7)
        $this->actingAs($this->admin_())->from('/orders/'.Order::query()->value('id'))->delete('/demo-data')
            ->assertRedirect('/admin')->assertSessionHasNoErrors()
            ->assertSessionHas('flash.type', 'success')
            ->assertSessionHas('flash.counts', ['suppliers' => 3, 'orders' => 8, 'invoices' => 3, 'clients' => 4, 'cars' => 5, 'work_orders' => 4])
            ->assertSessionHas('flash.message', 'Փորձնական տվյալները հեռացված են՝ 3 մատակարար, 8 պատվեր, 3 ինվոյս, 4 հաճախորդ, 5 մեքենա, 4 տեխսպասարկում։');

        foreach (DemoDataService::TABLES as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
        }
        $this->assertSame(0, DB::table('demo_rows')->count());
        $this->assertSame($kept, [
            'parts' => Part::query()->count(), 'services' => Service::query()->count(), 'cells' => WarehouseCell::query()->count(),
            'users' => User::query()->count(), 'scenario' => OrderScenario::query()->count(),
        ]);
        $this->assertSame(0, WorkOrderWork::query()->count());
        // the demo's 1 taken back from the unplaced row (1 + 2 real); the cell's real 3 stay
        $this->assertSame(['2.000', '3.000'], Stock::query()->where('part_id', $heater->id)->orderBy('id')->pluck('quantity')->all());
        foreach ($files as $path) {
            Storage::disk('local')->assertMissing($path);
        }
        $this->assertSame(0, Artisan::call('as:check-whole'));
        $this->get('/admin')->assertInertia(fn (Assert $p) => $p->where('demoRows', null));

        // a second press: nothing left, nothing removed, said so
        $this->from('/admin')->delete('/demo-data')->assertRedirect('/admin')->assertSessionHasNoErrors()
            ->assertSessionHas('flash', ['type' => 'info', 'message' => 'Փորձնական տվյալներ այլևս չկան։']);
    }

    public function test_a_real_row_tied_to_a_demo_row_stops_the_purge_and_is_named(): void
    {
        $this->demo();
        $anna = Client::query()->where('name', 'Աննա Սարգսյան')->sole();
        DB::table('sales')->insert(['number' => 'S-0007', 'client_id' => $anna->id, 'total' => 1000, 'user_id' => $this->admin_()->id, 'created_at' => now()]);
        $rows = DB::table('demo_rows')->count();

        $this->actingAs($this->admin_())->from('/admin')->delete('/demo-data')->assertRedirect('/admin')
            ->assertSessionHasErrors(['demo' => 'Իրական վաճառք S-0007-ը կապված է փորձնական հաճախորդ «Աննա Սարգսյան»-ի հետ։ Ոչինչ չի ջնջվել։ Փոխեք կամ թողեք այդ կապը և փորձեք նորից։']);
        $this->assertSame($rows, DB::table('demo_rows')->count());
        $this->assertSame(8, Order::query()->count());
        $this->assertSame(4, Client::query()->count());

        // a real order of the demo supplier too: both counted, the first ones named
        DB::table('orders')->insert(['number' => 'P-0100', 'scenario_id' => OrderScenario::china()->id, 'supplier_id' => Supplier::query()->where('name', OrdersDemoSeeder::SUPPLIER)->value('id'),
            'status' => 'draft', 'created_by' => $this->admin_()->id, 'created_at' => now(), 'updated_at' => now()]);
        app()->setLocale('en');
        try {
            app(DemoDataService::class)->purge();
            $this->fail('the purge ran over real rows');
        } catch (ValidationException $e) {
            $this->assertSame('The real order P-0100 is tied to the demo supplier «MOBITECH CO., LTD». The real sale S-0007 is tied to the demo client «Աննա Սարգսյան». Nothing was removed. Change or leave that link and try again.', $e->errors()['demo'][0]);
        }
    }

    /** B-DEMO-5: a demo sale and a shelf write-off took stock out — it goes back; a written-off return and a damaged item's write-off never moved stock. */
    public function test_the_stock_the_demos_documents_took_out_goes_back(): void
    {
        $this->demo();
        $by = $this->admin_()->id;
        $heater = Part::query()->whereHas('codes', fn ($q) => $q->where('code', 'C673F280104-3803'))->sole();
        $cell = $this->aCell('Z', '99', '99');
        app(StockService::class)->put($heater, Place::cell($cell), 5000); // real
        $unplaced = Stock::query()->where('part_id', $heater->id)->whereNull('cell_id')->sole(); // the demo's 1
        $record = fn (string $table, int $id) => DB::table('demo_rows')->insert(['table_name' => $table, 'row_id' => $id, 'created_at' => now()]);
        $anna = Client::query()->where('name', 'Աննա Սարգսյան')->value('id');

        // a demo sale of the unplaced 1 (the place emptied, as SaleService does)
        $sale = DB::table('sales')->insertGetId(['number' => 'S-0901', 'client_id' => $anna, 'total' => 1000, 'user_id' => $by, 'created_at' => now()]);
        $line = DB::table('sale_lines')->insertGetId(['sale_id' => $sale, 'part_id' => $heater->id, 'stock_id' => $unplaced->id, 'quantity' => '1.000', 'price' => 1000, 'amount' => 1000]);
        $unplaced->delete();
        $record('sales', $sale);
        // its return, broken: written off at once, never in the stock
        $broken = DB::table('write_offs')->insertGetId(['part_id' => $heater->id, 'stock_id' => null, 'quantity' => '1.000', 'reason' => 'damaged', 'note' => 'R-0901', 'user_id' => $by, 'created_at' => now()]);
        $return = DB::table('sale_returns')->insertGetId(['number' => 'R-0901', 'sale_id' => $sale, 'client_id' => $anna, 'user_id' => $by, 'created_at' => now()]);
        DB::table('sale_return_lines')->insert(['sale_return_id' => $return, 'sale_line_id' => $line, 'part_id' => $heater->id, 'quantity' => '1.000', 'amount' => 1000, 'write_off_id' => $broken]);
        $record('sale_returns', $return);
        $record('write_offs', $broken);
        // a demo write-off of 1 from the real shelf
        $shelf = DB::table('write_offs')->insertGetId(['part_id' => $heater->id, 'stock_id' => Stock::query()->where('cell_id', $cell->id)->value('id'), 'quantity' => '1.000', 'reason' => 'lost', 'user_id' => $by, 'created_at' => now()]);
        Stock::query()->where('cell_id', $cell->id)->update(['quantity' => '4.000']);
        $record('write_offs', $shelf);
        // a demo write-off of the demo invoice's damaged display: it never lay in the stock
        $damaged = DB::table('damaged_items')->value('id');
        $record('write_offs', DB::table('write_offs')->insertGetId(['part_id' => DB::table('damaged_items')->value('part_id'), 'stock_id' => null, 'damaged_item_id' => $damaged, 'quantity' => '1.000', 'reason' => 'damaged', 'user_id' => $by, 'created_at' => now()]));

        // the demo put in 1 and took out 2 (the sale, the shelf): the real 1 it took goes back, unplaced
        $this->actingAs($this->admin_())->delete('/demo-data')->assertSessionHasNoErrors()
            ->assertSessionHas('flash.counts', ['suppliers' => 3, 'orders' => 8, 'invoices' => 3, 'clients' => 4, 'cars' => 5, 'work_orders' => 4, 'sales' => 1, 'sale_returns' => 1, 'write_offs' => 3]);
        $this->assertSame([[$cell->id, '4.000'], [null, '1.000']], Stock::query()->where('part_id', $heater->id)->orderBy('id')->get()->map(fn ($r) => [$r->cell_id, $r->quantity])->all());
        $this->assertSame(0, DB::table('write_offs')->count() + DB::table('sales')->count());
        $this->assertSame(0, Artisan::call('as:check-whole'));
    }

    public function test_the_demos_stock_given_out_stops_the_purge(): void
    {
        $this->demo();
        $heater = Part::query()->whereHas('codes', fn ($q) => $q->where('code', 'C673F280104-3803'))->sole();
        app(StockService::class)->set(Stock::query()->where('part_id', $heater->id)->sole(), 0);

        $this->actingAs($this->admin_())->from('/admin')->delete('/demo-data')
            ->assertSessionHasErrors(['demo' => 'Փորձնական տվյալները պահեստ են դրել «Էլեկտրական տաքացուցիչ» (C673F280104-3803) 1 հատ, իսկ ազատ մնացել է 0 հատ՝ մնացածը վաճառվել, դուրս է գրվել կամ պահված է իրական տեխսպասարկման համար։ Ոչինչ չի ջնջվել։ Պահեստ վերադարձրեք պակասող քանակը (կամ ազատեք պահումը) և փորձեք նորից։']);
        $this->assertGreaterThan(0, DB::table('demo_rows')->count());
    }

    public function test_the_route_is_closed_to_a_person_without_its_key_and_to_a_guest(): void
    {
        $this->demo();
        $this->actingAs($this->personWith(['home.view']))->delete('/demo-data')->assertForbidden();
        $this->assertSame(8, Order::query()->count());
        auth()->logout();
        $this->delete('/demo-data')->assertRedirect('/login');
    }
}
