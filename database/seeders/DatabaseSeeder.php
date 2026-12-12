<?php

namespace Database\Seeders;

use App\Access\AccessSync;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** The owner's account (D-PX-967) — its password is to change before a real server. */
    public const ADMIN_EMAIL = 'sos.harutyunyan@hotmail.com';

    public const ADMIN_PASSWORD = 'password';

    /** Idempotent: the permissions of config/permissions.php, the role admin holding them all, the admin account, the warehouse's
     *  places and the parts library's sections, kinds and cars (the parts themselves come by `php artisan as:import-parts`),
     *  the orders' one scenario, the services library's start. The demo data is apart: `php artisan db:seed --class=DemoSeeder`
     *  (the launcher's first start, D-AS-53), or `--class=OrdersDemoSeeder`, `--class=ServiceDemoSeeder` on a dev database (AS-020). */
    public function run(AccessSync $access): void
    {
        $admin = $access->sync();

        $user = User::query()->firstOrCreate(['email' => self::ADMIN_EMAIL], [
            'name' => 'Սոս Հարությունյան',
            'password' => self::ADMIN_PASSWORD,
            'is_active' => true,
        ]);
        $user->roles()->syncWithoutDetaching([$admin->id]);

        $this->call([WarehouseSeeder::class, PartsLibrarySeeder::class, OrderScenarioSeeder::class, ServiceLibrarySeeder::class]);
    }
}
