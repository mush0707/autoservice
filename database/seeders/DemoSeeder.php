<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * The demo data (D-AS-53): the orders' and the service's samples, every row recorded in `demo_rows` so the admin's header
 * button removes them (B-DEMO-1). Run by the launcher once, at its first start, after `db:seed` (B-LAUNCH-6):
 * `php artisan db:seed --class=DemoSeeder --force` — the one way the demo enters a production database. The scenario
 * OrderScenarioSeeder writes is the orders' own (D-AS-4), never demo (B-DEMO-2).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([OrdersDemoSeeder::class, ServiceDemoSeeder::class], false, ['launcher' => true]);
    }
}
