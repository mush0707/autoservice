<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** The shell's pages (TR-699 → Inertia): the home, the two sections without screens, the kit — each behind its permission. */
final class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_admin_opens_every_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Home'));
        foreach (['service', 'clients'] as $section) { // the warehouse's and the orders' own pages: tests/Feature/Warehouse, Orders
            $this->get("/{$section}")->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component('Section')->where('section', $section));
        }
        $this->get('/ui')->assertOk()->assertInertia(fn (Assert $page) => $page->component('UiKit'));
    }

    public function test_a_person_without_the_permission_is_refused(): void
    {
        $user = User::factory()->create();
        $role = Role::query()->create(['key' => 'viewer', 'name_hy' => 'Դիտող']);
        $user->roles()->attach($role);
        app(\App\Access\AccessSync::class)->sync();
        $role->permissions()->attach(\App\Models\Permission::query()->where('key', 'home.view')->value('id'));

        $this->actingAs($user);
        $this->get('/')->assertOk();
        foreach (['/warehouse', '/orders', '/service', '/clients', '/ui'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_an_unknown_page_is_not_found(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/nowhere')->assertNotFound();
    }
}
