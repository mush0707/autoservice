<?php

namespace Database\Seeders;

use App\Clients\CarService;
use App\Clients\ClientService;
use App\Models\Client;
use App\Models\Part;
use App\Models\Service;
use App\Models\User;
use App\Models\VehicleModel;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Service\WorkOrderService;
use App\Services\DemoDataService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The development database's sample clients and work orders (AS-020) — the design's sample data (D-AS-41): people and a
 * company, a client without a car, a car that changed owner, work orders accepted, in work, ready and cancelled, with works
 * from the library and typed, parts asked of the warehouse (one answered in part, to show the missing — the warehouse's answer
 * is AS-021's, so it is written here directly). Made through the services, so the numbers and the history are real. Never
 * run by `db:seed`: `php artisan db:seed --class=ServiceDemoSeeder` on the dev database, or DemoSeeder (the launcher's first
 * start, D-AS-53); it does nothing when the sample client is already there. Every row it writes is recorded in `demo_rows`
 * (AS-026); the services library it starts is kept (B-DEMO-2). A handed-over work order needs the sale (AS-021): its demo comes with it.
 */
class ServiceDemoSeeder extends Seeder
{
    public const CLIENT = 'Արամ Պետրոսյան';

    /** `$launcher`: called by DemoSeeder (the launcher's first start, D-AS-53) — the one way the demo enters a production database. */
    public function run(ClientService $clients, CarService $cars, WorkOrderService $orders, DemoDataService $demo, bool $launcher = false): void
    {
        if (app()->isProduction() && ! $launcher) {
            throw new RuntimeException('The service\'s demo enters a production database only through DemoSeeder.');
        }
        // already there: by the registry (a name the owner may rename), or by its name on a database loaded before it
        if (DB::table('demo_rows')->where('table_name', 'clients')->exists() || Client::query()->where('name', self::CLIENT)->exists()) {
            $this->command?->info('The service\'s demo is already there.');

            return;
        }
        // all or nothing: a refusal halfway leaves no partial demo that the «already there» guard would then keep; every row
        // recorded for the admin's removal (B-DEMO-1)
        $demo->record(fn () => $this->make($clients, $cars, $orders));
        $this->command?->info('The service\'s demo: '.Client::query()->count().' clients, '.WorkOrder::query()->count().' work orders.');
    }

    private function make(ClientService $clients, CarService $cars, WorkOrderService $orders): void
    {
        (new ServiceLibrarySeeder)->run();
        $by = User::query()->where('email', DatabaseSeeder::ADMIN_EMAIL)->first() ?? User::query()->orderBy('id')->firstOrFail();
        $models = VehicleModel::query()->orderBy('id')->limit(4)->pluck('id')->all();
        if ($models === []) {
            throw new RuntimeException('No car models: run `php artisan db:seed` first (the parts library\'s makes and models).');
        }
        $model = fn (int $i) => $models[$i % count($models)];

        $aram = $clients->save(null, ['kind' => Client::PERSON, 'name' => self::CLIENT, 'email' => 'aram@example.am', 'note' => 'Գալիս է շաբաթ օրերին',
            'phones' => [['phone' => '091 23 45 67', 'label' => 'Բջջային'], ['phone' => '010 55 44 33', 'label' => 'Աշխատանքային']],
            'car' => ['model_id' => $model(0), 'year' => 2023, 'plate' => '35 OS 350', 'vin' => 'LGWEF4A50RE000001', 'mileage' => 18200]], $by);
        $anna = $clients->save(null, ['kind' => Client::PERSON, 'name' => 'Աննա Սարգսյան', 'phones' => [['phone' => '+374 77 10 20 30']],
            'car' => ['model_id' => $model(1), 'year' => 2022, 'plate' => '01 AA 001', 'mileage' => 41000]], $by);
        $company = $clients->save(null, ['kind' => Client::COMPANY, 'name' => 'Արարատ Տաքսի ՍՊԸ', 'tax_number' => '02612345', 'email' => 'fleet@ararat-taxi.example',
            'phones' => [['phone' => '060 60 60 60', 'label' => 'Ավտոպարկ']],
            'car' => ['model_id' => $model(2), 'year' => 2024, 'plate' => '77 TX 777', 'vin' => 'LGWEF4A50RE000003', 'mileage' => 96500]], $by);
        $cars->create($company, ['model_id' => $model(3), 'year' => 2024, 'plate' => '77 TX 778', 'mileage' => 88000], $by);
        // a client who buys parts but never brought their car (D-AS-30)
        $clients->save(null, ['kind' => Client::PERSON, 'name' => 'Գոռ Մանուկյան', 'phones' => [['phone' => '093 11 22 33']]], $by);
        // a car sold to Anna: its history line stays on the car (C5)
        $sold = $cars->create($aram, ['model_id' => $model(1), 'year' => 2019, 'plate' => '12 LL 120', 'mileage' => 120500], $by);
        $cars->changeOwner($sold, $anna, $by);

        $library = Service::query()->pluck('id', 'name_en');
        $parts = Part::query()->where('is_archived', false)->whereNotNull('oem_code')->where('oem_code', '<>', '')->orderBy('id')->limit(3)->get();
        $work = fn (WorkOrder $o, string $en) => isset($library[$en]) ? $orders->addWork($o, ['service_id' => $library[$en]]) : null;

        // accepted: just taken in
        $accepted = $orders->create(['client_id' => $anna->id, 'car_id' => $anna->cars()->where('plate', '01 AA 001')->value('id'), 'mileage' => 41250, 'complaint' => 'Արգելակելիս ճռռում է'], $by);
        $work($accepted, 'Computer diagnostics');

        // in work: works from the library and typed, a part waiting for the warehouse
        $inWork = $orders->create(['client_id' => $aram->id, 'car_id' => $aram->cars()->where('plate', '35 OS 350')->value('id'), 'mileage' => 18600, 'complaint' => 'Պլանային սպասարկում, յուղը'], $by);
        $work($inWork, 'Oil and filter change');
        $orders->addWork($inWork, ['name' => 'Լվացում', 'price' => 2000]);
        if ($parts->isNotEmpty()) {
            $orders->addPart($inWork, ['part_id' => $parts[0]->id, 'quantity' => 1000]);
        }
        $orders->step($inWork, WorkOrder::IN_WORK, $by);

        // ready: a part the warehouse gave in part — the missing stays on the line (D-AS-25 (6))
        $ready = $orders->create(['client_id' => $company->id, 'car_id' => $company->cars()->where('plate', '77 TX 777')->value('id'), 'mileage' => 97000, 'complaint' => 'Ամորտիզատորները'], $by);
        $work($ready, 'Shock absorber replacement');
        $work($ready, 'Wheel alignment');
        if ($parts->count() > 1) {
            $line = $orders->addPart($ready, ['part_id' => $parts[1]->id, 'quantity' => 2000]);
            // the warehouse's answer (AS-021's «Ընդունել»): 1 of 2 issued
            DB::table('work_order_parts')->where('id', $line->id)->update(['status' => WorkOrderPart::ANSWERED, 'issued_quantity' => '1.000']);
        }
        $orders->step($ready, WorkOrder::IN_WORK, $by);
        $orders->step($ready, WorkOrder::READY, $by);

        // cancelled with its reason
        $cancelled = $orders->create(['client_id' => $company->id, 'car_id' => $company->cars()->where('plate', '77 TX 778')->value('id'), 'mileage' => 88400, 'complaint' => 'Օդորակիչը չի սառեցնում'], $by);
        $work($cancelled, 'Air conditioning refill');
        $orders->cancel($cancelled, 'Հաճախորդը որոշեց վերանորոգել ավելի ուշ։', $by);
    }
}
