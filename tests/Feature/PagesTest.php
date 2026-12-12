<?php

namespace Tests\Feature;

use App\Access\AccessSync;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** The shell's pages (TR-699 → Inertia): the home, the sections' first pages, the kit — each behind its permission. */
final class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_admin_opens_every_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Home'));
        // every section has its own pages and tests (tests/Feature/Warehouse, Orders, Clients, Service — AS-020)
        $this->get('/clients')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Clients/Index'));
        $this->get('/service')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Service/Index'));
        $this->get('/ui')->assertOk()->assertInertia(fn (Assert $page) => $page->component('UiKit'));
    }

    public function test_a_person_without_the_permission_is_refused(): void
    {
        $user = User::factory()->create();
        $role = Role::query()->create(['key' => 'viewer', 'name_hy' => 'Դիտող']);
        $user->roles()->attach($role);
        app(AccessSync::class)->sync();
        $role->permissions()->attach(Permission::query()->where('key', 'home.view')->value('id'));

        $this->actingAs($user);
        $this->get('/admin')->assertOk();
        foreach (['/warehouse', '/orders', '/service', '/clients', '/ui'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_an_unknown_page_is_not_found(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/nowhere')->assertNotFound();
    }
}
