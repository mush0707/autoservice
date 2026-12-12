<?php
// AS-023's demo data on the session's copy (autoservice_as023): requests open, answered in part, a handover, sales, a return, write-offs.
use App\Models\{Car, Client, DamagedItem, Invoice, InvoiceLine, Part, Stock, Supplier, User, VehicleModel, WarehouseCell, WorkOrder};
use App\Clients\{CarService, ClientService};
use App\Service\WorkOrderService;
use App\Warehouse\Exit\{RequestService, ReturnService, SaleService, WriteOffService};
use App\Warehouse\Quantity;

require __DIR__.'/../wt/vendor/autoload.php';
$app = require __DIR__.'/../wt/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$by = User::query()->orderBy('id')->first();
$parts = Part::query()->whereNotNull('oem_code')->where('is_archived', false)->orderBy('id')->limit(8)->get();
$cells = WarehouseCell::query()->orderBy('full_code')->limit(10)->get();
$lay = fn (Part $p, WarehouseCell $c, string $q) => Stock::query()->create(['part_id' => $p->id, 'cell_id' => $c->id, 'quantity' => $q]);
$s = [];
foreach ($parts as $i => $p) {
    $p->update(['sale_price' => [4000, 18000, 3500, 12000, 2500, 9000, 6000, 15000][$i]]);
    $s[$i] = [$lay($p, $cells[$i], (string) (3 + $i)), $lay($p, $cells[($i + 3) % 10], '1')];
}
$cs = app(ClientService::class);
$cars = app(CarService::class);
$model = VehicleModel::query()->orderBy('id')->first();
$tigran = $cs->save(null, ['kind' => Client::PERSON, 'name' => 'Տիգրան Մկրտչյան', 'phones' => [['phone' => '091 55 44 33']]], $by);
$car = $cars->create($tigran, ['model_id' => $model->id, 'year' => 2022, 'plate' => '35 OO 350', 'mileage' => 48000], $by);
$co = $cs->save(null, ['kind' => Client::COMPANY, 'name' => 'ՍԵՎԱՆ ԼՈԳԻՍՏԻԿ ՍՊԸ', 'tax_number' => '04512377', 'phones' => [['phone' => '010 44 55 66']]], $by);
$car2 = $cars->create($co, ['model_id' => $model->id, 'year' => 2025, 'plate' => '10 SL 220', 'mileage' => 8400], $by);
$wo = app(WorkOrderService::class);
$req = app(RequestService::class);
$m = fn (string $q) => Quantity::toMilli($q);

// T-a: in work, three requests waiting (one short of stock)
$a = $wo->create(['client_id' => $tigran->id, 'car_id' => $car->id, 'mileage' => 49050, 'complaint' => 'Յուղը փոխելու ժամանակն է'], $by);
$wo->step($a, WorkOrder::IN_WORK, $by);
$wo->addPart($a, ['part_id' => $parts[0]->id, 'quantity' => $m('5')]);
$wo->addPart($a, ['part_id' => $parts[1]->id, 'quantity' => $m('2')]);
$wo->addPart($a, ['part_id' => $parts[2]->id, 'quantity' => $m('1')]);
// T-b: ready, one answered in part (missing), one in full, one unanswered → S5 names it; S6 has a missing line
$b = $wo->create(['client_id' => $co->id, 'car_id' => $car2->id, 'mileage' => 9000, 'complaint' => 'Արգելակները ճռռում են'], $by);
$wo->step($b, WorkOrder::IN_WORK, $by);
$wo->addWork($b, ['name' => 'Արգելակների սպասարկում', 'price' => 15000]);
$l1 = $wo->addPart($b, ['part_id' => $parts[3]->id, 'quantity' => $m('6')]);
$l2 = $wo->addPart($b, ['part_id' => $parts[4]->id, 'quantity' => $m('2')]);
$wo->addPart($b, ['part_id' => $parts[5]->id, 'quantity' => $m('1')]);
$req->answer($l1, [['stock_id' => $s[3][0]->id, 'quantity' => $m('4')]], $by);
$req->answer($l2, [['stock_id' => $s[4][0]->id, 'quantity' => $m('2')]], $by);
$wo->step($b, WorkOrder::READY, $by);
// T-c: handed over → a sale; then a return (one broken)
$c = $wo->create(['client_id' => $tigran->id, 'car_id' => $car->id, 'mileage' => 49100, 'complaint' => 'Զտիչ'], $by);
$wo->step($c, WorkOrder::IN_WORK, $by);
$wo->addWork($c, ['name' => 'Յուղի փոխում', 'price' => 8000]);
$l3 = $wo->addPart($c, ['part_id' => $parts[6]->id, 'quantity' => $m('2')]);
$req->answer($l3, [['stock_id' => $s[6][0]->id, 'quantity' => $m('2')]], $by);
$wo->step($c, WorkOrder::READY, $by);
['sale' => $sale] = $wo->handOver($c->refresh(), $by);
$direct = app(SaleService::class)->sell($co->id, [['stock_id' => $s[7][0]->id, 'quantity' => $m('2'), 'price' => null], ['stock_id' => $s[2][1]->id, 'quantity' => $m('1'), 'price' => 3000]], $by);
app(ReturnService::class)->give($sale, [['sale_line_id' => $sale->lines()->first()->id, 'quantity' => $m('1'), 'broken' => true]], 'Արտահոսք', $by);
$wf = app(WriteOffService::class);
$wf->writeOff(['stock_id' => $s[5][0]->id, 'damaged_item_id' => null, 'quantity' => $m('1'), 'reason' => 'lost', 'note' => null], $by);
$wf->writeOff(['stock_id' => $s[5][1]->id, 'damaged_item_id' => null, 'quantity' => $m('1'), 'reason' => 'other', 'note' => 'Օգտագործվեց ցուցափեղկի համար'], $by);
// a damaged item from an invoice
$sup = Supplier::query()->firstOrCreate(['name' => 'MOBITECH CO., LTD'], ['is_active' => true]);
$inv = Invoice::query()->create(['number' => 'INV-AS023', 'supplier_id' => $sup->id, 'currency' => 'USD', 'file_path' => 'x', 'original_name' => 'x.xls', 'status' => 'received', 'uploaded_by' => $by->id]);
$il = InvoiceLine::query()->create(['invoice_id' => $inv->id, 'row_no' => 1, 'part_id' => $parts[1]->id, 'is_ignored' => true, 'code' => (string) $parts[1]->oem_code, 'quantity' => '2', 'unit_price' => 100, 'amount' => 200]);
DamagedItem::query()->create(['invoice_line_id' => $il->id, 'part_id' => $parts[1]->id, 'quantity' => '2', 'user_id' => $by->id, 'created_at' => now()]);
echo json_encode(['a' => $a->id, 'b' => $b->id, 'c' => $c->id, 'sale' => $sale->id, 'direct' => $direct->id, 'part' => $parts[6]->id, 'tigran' => $tigran->id]), "\n";
