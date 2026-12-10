<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** db.md § 1: the permissions follow config/permissions.php; the one role admin holds them all (D-PX-967). */
final class AccessSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_gives_admin_every_listed_permission_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(['admin'], Role::query()->pluck('key')->all());
        $this->assertSame(
            ['clients.view', 'home.view', 'orders.view', 'service.view', 'ui.view', 'warehouse.view'],
            Permission::query()->orderBy('key')->pluck('key')->all(),
        );
        $this->assertDatabaseHas('permissions', ['key' => 'warehouse.view', 'name_hy' => 'Պահեստի դիտում']);
        $this->assertSame(6, Role::query()->where('key', 'admin')->first()->permissions()->count());
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('user_role', 1);
        $this->assertTrue(User::query()->first()->hasPermission('ui.view'));
    }

    public function test_a_permission_no_longer_listed_is_removed(): void
    {
        $this->seed(DatabaseSeeder::class);
        $gone = Permission::query()->create(['key' => 'old.thing.view', 'name_hy' => 'Հին']);
        Role::query()->where('key', 'admin')->first()->permissions()->attach($gone->id);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseMissing('permissions', ['key' => 'old.thing.view']);
        $this->assertDatabaseCount('role_permission', 6);
    }

    public function test_the_seeded_account_and_its_hashed_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'sos.harutyunyan@hotmail.com')->firstOrFail();
        $this->assertTrue($user->is_active);
        $this->assertNotSame('password', $user->getRawOriginal('password'));
        $this->assertTrue(password_verify('password', $user->getRawOriginal('password')));
    }
}
