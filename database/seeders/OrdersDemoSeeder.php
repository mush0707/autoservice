<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Part;
use App\Models\PartCode;
use App\Models\PartKind;
use App\Models\Supplier;
use App\Models\User;
use App\Orders\Invoice\InvoiceService;
use App\Orders\OrderService;
use App\Orders\SupplierService;
use App\Services\DemoDataService;
use App\Warehouse\Library\PartService;
use App\Warehouse\Text;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * The development database's sample orders (AS-008) — the design's sample data (D-AS-14): three suppliers (one archived),
 * orders in every status, the order the owner's DPL sample names left active for it (AS-009's acceptance path enters the
 * file), three generated invoices at «pickup», «at customs» and «received» (one damaged). Made through the services, so the history, the numbers and the
 * stock are real. Never run by `db:seed`: `php artisan db:seed --class=OrdersDemoSeeder` on the dev database, or DemoSeeder
 * (the launcher's first start, D-AS-53); it does nothing when the sample supplier is already there. Every row it writes is
 * recorded in `demo_rows` (AS-026); the parts it adds to the library stay there (the library is never demo, B-DEMO-2).
 */
class OrdersDemoSeeder extends Seeder
{
    public const SUPPLIER = 'MOBITECH CO., LTD';

    /** The parts of the samples (D-AS-9 files): code => [EN name, HY name]. */
    private const PARTS = [
        'C673F280104-3803' => ['HEATER ASSY', 'Էլեկտրական տաքացուցիչ'],
        'C673F280401-0109-AA' => ['DISPLAY TERMINAL ASSY, SMART COCKPIT', 'Խելացի վահանակի էկրան'],
        'C385F280703-0305' => ['SMART KEY ASSY', 'Խելացի բանալի (Deepal)'],
        'C385F280703-0307' => ['SMART KEY ASSY', 'Խելացի բանալի (Nevo)'],
        'C236F280705-0200' => ['SMART KEY ASSY', 'Խելացի բանալի (S07)'],
    ];

    /** `$launcher`: called by DemoSeeder (the launcher's first start, D-AS-53) — the one way the demo enters a production database. */
    public function run(OrderService $orders, InvoiceService $invoices, SupplierService $suppliers, DemoDataService $demo, bool $launcher = false): void
    {
        if (app()->isProduction() && ! $launcher) {
            throw new RuntimeException('The orders\' demo enters a production database only through DemoSeeder.');
        }
        // already there: by the registry (a name the owner may rename), or by its name on a database loaded before it
        if (DB::table('demo_rows')->where('table_name', 'suppliers')->exists() || Supplier::query()->where('name', self::SUPPLIER)->exists()) {
            $this->command?->info('The orders\' demo is already there.');

            return;
        }
        // all or nothing, every row recorded for the admin's removal (B-DEMO-1)
        $demo->record(fn () => $this->make($orders, $invoices, $suppliers));
        $this->command?->info('The orders\' demo: '.Invoice::query()->count().' invoices, suppliers «'.self::SUPPLIER.'» and two more.');
    }

    private function make(OrderService $orders, InvoiceService $invoices, SupplierService $suppliers): void
    {
        (new OrderScenarioSeeder)->run();
        $by = User::query()->where('email', DatabaseSeeder::ADMIN_EMAIL)->first() ?? User::query()->orderBy('id')->firstOrFail();

        $mobitech = $suppliers->save(null, ['name' => self::SUPPLIER, 'country' => 'Չինաստան', 'phone' => '023-67592968', 'email' => 'sales@mobitech.example', 'note' => 'Chongqing']);
        $chongqing = $suppliers->save(null, ['name' => 'Chongqing Auto Parts Trading', 'country' => 'Չինաստան']);
        $old = $suppliers->save(null, ['name' => 'Guangzhou Spare Parts Co.', 'country' => 'Չինաստան', 'note' => 'Archived: no longer works with us']);
        $suppliers->setActive($old, false);

        $p = collect(self::PARTS)->map(fn ($names, $code) => $this->part($code, $names[0], $names[1]));
        $line = fn (string $code, string $qty) => ['part_id' => $p[$code]->id, 'quantity' => (int) round((float) $qty * 1000)];

        // draft, waiting, cancelled
        $orders->create(['supplier_id' => null, 'lines' => [$line('C673F280104-3803', '2')]], $by);
        $orders->create(['supplier_id' => $chongqing->id, 'lines' => [$line('C236F280705-0200', '10'), $line('C385F280703-0307', '5')]], $by, toWaiting: true);
        $cancelled = $orders->create(['supplier_id' => $mobitech->id, 'lines' => [$line('C673F280104-3803', '1')]], $by, toWaiting: true);
        $orders->cancel($cancelled, 'The supplier has no stock of it this month.', $by);

        // active, waiting for its invoice
        $active = $orders->create(['supplier_id' => $mobitech->id, 'lines' => [$line('C673F280401-0109-AA', '3')]], $by, toWaiting: true);
        $orders->activate($active, '261212MS09701ED', null, $by);

        // active, waiting for the owner's DPL sample (ORDER NO 261120MS09167ED, 140 + 25 + 25 keys): the acceptance's path
        // enters it from «Մուտքագրել ինվոյս» (AS-009) — 150 of the first ordered, so 10 will remain
        $keys = $orders->create(['supplier_id' => $mobitech->id, 'lines' => [
            $line('C385F280703-0305', '150'), $line('C385F280703-0307', '25'), $line('C236F280705-0200', '25'),
        ]], $by, toWaiting: true);
        $orders->activate($keys, '261120MS09167ED', null, $by);

        // pickup: a generated invoice of the same shape — 28 of 30 keys came, 2 remain
        $pickup = $orders->create(['supplier_id' => $mobitech->id, 'lines' => [$line('C385F280703-0305', '30'), $line('C236F280705-0200', '10')]], $by, toWaiting: true);
        $orders->activate($pickup, '261120MS09160ED', null, $by);
        $invoices->save(self::upload(self::dpl([
            ['C385F280703-0305', 'SMART KEY ASSY', 28, 54, 1512, '261120MS09160ED'],
            ['C236F280705-0200', 'SMART KEY ASSY', 10, 54, 540, '261120MS09160ED'],
        ]), 'DPL 261128MS09344ED-AIR.xlsx'), '261128MS09344ED', $by);

        // at customs and received: generated invoices of the same shape
        $heater = $orders->create(['supplier_id' => $mobitech->id, 'lines' => [$line('C673F280104-3803', '1'), $line('C673F280401-0109-AA', '2')]], $by, toWaiting: true);
        $orders->activate($heater, '261210MS09688ED', null, $by);
        $received = $invoices->save(self::upload(self::dpl([
            ['C673F280104-3803', 'HEATER ASSY', 1, 159.88, 159.88, '261210MS09688ED'],
            ['C673F280401-0109-AA', 'DISPLAY TERMINAL ASSY,SMART COCKPIT', 1, 1260.04, 1260.04, '261210MS09688ED'],
        ]), 'DPL 261119MS09131ED-AIR.xlsx'), '261119MS09131ED', $by);
        $invoices->customs($received, $by);
        $display = $received->lines()->where('code', 'C673F280401-0109-AA')->value('id');
        $invoices->receive($received, [$display => 1000], $by);

        $customs = $orders->create(['supplier_id' => $chongqing->id, 'lines' => [$line('C385F280703-0305', '20')]], $by, toWaiting: true);
        $orders->activate($customs, '261205CQ00012ED', null, $by);
        $atCustoms = $invoices->save(self::upload(self::dpl([
            ['C385F280703-0305', 'SMART KEY ASSY', 20, 54, 1080, '261205CQ00012ED'],
            ['C999X000000-0000', 'UNKNOWN PART', 1, 1, 1, '261205CQ00012ED'],
        ]), 'CI 261206CQ00450-SEA.xlsx'), '261206CQ00450', $by);
        $invoices->customs($atCustoms, $by);
    }

    /**
     * An invoice file of the DPL's shape (its header row and the given rows) in a temporary .xlsx — for the demo and the tests.
     *
     * @param  list<array{0: string, 1: string, 2: int|float|string, 3: int|float|string, 4: int|float|string, 5: string}>  $rows  code, description, qty, unit price, amount, order no
     * @param  list<string>|null  $header
     */
    public static function dpl(array $rows, string $currency = 'USD', ?array $header = null): string
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('DPL');
        $sheet->fromArray($header ?? ['CASE NO', 'PACKAGE NO', 'SUPPLIED PARTS NO', 'DESCRIPTION', 'QTY', "FOB UNIT PRICE ({$currency})", "FOB AMOUNT ({$currency})", 'ORDER NO', 'REMARK']);
        foreach ($rows as $i => $r) {
            $sheet->fromArray(['P'.str_pad((string) ($i + 1), 10, '0', STR_PAD_LEFT), 'C'.str_pad((string) ($i + 1), 10, '0', STR_PAD_LEFT), $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], ''], null, 'A'.($i + 2));
        }
        $base = (string) tempnam(sys_get_temp_dir(), 'dpl');
        $path = $base.'.xlsx';
        @unlink($base);
        (new Xlsx($book))->save($path);
        register_shutdown_function(fn () => @unlink($path)); // a temporary file: the invoice keeps its own copy

        return $path;
    }

    public static function upload(string $path, string $name): UploadedFile
    {
        return new UploadedFile($path, $name, null, null, true);
    }

    private function part(string $code, string $nameEn, string $nameHy): Part
    {
        $id = PartCode::query()->where('code_norm', Text::code($code))->value('part_id');
        if ($id !== null) {
            return Part::query()->findOrFail($id);
        }

        return app(PartService::class)->create([
            'kind_id' => PartKind::query()->orderBy('id')->value('id') ?? throw new RuntimeException('Seed the library first: php artisan db:seed.'),
            'name_hy' => $nameHy, 'name_en' => $nameEn, 'oem_code' => $code, 'brand' => 'Changan', 'unit' => 'հատ',
        ]);
    }
}
