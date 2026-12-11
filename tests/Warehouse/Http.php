<?php

namespace Tests\Warehouse;

use App\Access\AccessSync;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

/** The warehouse's feature tests: the admin, a person holding only some keys, and the pages TR-703 has not drawn yet. */
trait Http
{
    use Builds;

    protected function setUpHttp(): void
    {
        // The pages (resources/js/Pages/Warehouse/*.vue) are TR-703's; until they exist the page object alone is checked.
        config(['inertia.testing.ensure_pages_exist' => is_file(resource_path('js/Pages/Warehouse/Parts.vue'))]);
        $this->warehouse();
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /** @param list<string> $keys */
    protected function personWith(array $keys): User
    {
        app(AccessSync::class)->sync();
        $role = Role::query()->create(['key' => 'r'.uniqid(), 'name_hy' => 'Փորձ']);
        $role->permissions()->sync(Permission::query()->whereIn('key', $keys)->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }
}
