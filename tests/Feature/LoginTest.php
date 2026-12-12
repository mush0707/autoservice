<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** scenarios.md 0.1 on the session (D-PX-973): the Inertia login page, e-mail + password, errors per field, logout. */
final class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $email = DatabaseSeeder::ADMIN_EMAIL, string $password = DatabaseSeeder::ADMIN_PASSWORD)
    {
        return $this->from('/login')->post('/login', ['email' => $email, 'password' => $password]);
    }

    public function test_the_login_page_is_an_inertia_page_for_a_guest(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login')->where('auth.user', null)->where('locale', 'hy'));
    }

    public function test_a_guest_is_sent_to_the_login_from_every_page(): void
    {
        foreach (['/admin', '/warehouse', '/orders', '/service', '/clients', '/ui'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_the_seeded_admin_signs_in_and_lands_where_they_were_going(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/ui')->assertRedirect('/login');

        $this->login(' Sos.Harutyunyan@Hotmail.com ')->assertRedirect('/ui');

        $this->assertAuthenticated();
        $this->assertNotNull(User::query()->where('email', DatabaseSeeder::ADMIN_EMAIL)->value('last_login_at'));
        $this->get('/admin')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('auth.user.email', DatabaseSeeder::ADMIN_EMAIL)
            ->where('auth.user.name', 'Սոս Հարությունյան')
            ->where('auth.user.roles', [['key' => 'admin', 'name_hy' => 'Ադմինիստրատոր']])
            ->where('auth.user.permissions', collect(config('permissions'))->keys()->sort()->values()->all()));
    }

    public function test_without_an_intended_page_the_login_lands_on_home(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->login()->assertRedirect('/admin');
    }

    public function test_a_signed_in_person_opening_the_login_goes_home(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/login')->assertRedirect('/admin');
    }

    public function test_a_wrong_pair_says_so_on_the_email_field(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->login(password: 'nope')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Էլ. փոստը կամ գաղտնաբառը սխալ է։'])
            ->assertSessionDoesntHaveErrors('password');
        $this->login(email: 'nobody@mail.am')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_empty_and_wrong_fields_are_named_each_on_its_own(): void
    {
        $this->from('/login')->post('/login', [])
            ->assertSessionHasErrors(['email' => 'Գրեք էլ. հասցեն։', 'password' => 'Գրեք գաղտնաբառը։']);
        $this->from('/login')->post('/login', ['email' => 'not-an-email', 'password' => 'x'])
            ->assertSessionHasErrors(['email' => 'Էլ. հասցեն գրված է սխալ․ օրինակ՝ name@mail.am։']);
    }

    public function test_the_messages_follow_the_language_cookie(): void
    {
        $this->withUnencryptedCookie('locale', 'en')->from('/login')->post('/login', [])
            ->assertSessionHasErrors(['email' => 'Enter your e-mail.', 'password' => 'Enter your password.']);
        $this->withUnencryptedCookie('locale', 'en')->get('/login')
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
        $this->withUnencryptedCookie('locale', 'fr')->get('/login')
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'hy'));
    }

    public function test_a_switched_off_account_cannot_sign_in_and_its_session_stops(): void
    {
        $user = User::factory()->admin()->create(['email' => 'off@mail.am']);

        $this->actingAs($user)->get('/admin')->assertOk();
        $user->update(['is_active' => false]);
        $this->get('/admin')->assertRedirect('/login')->assertSessionHasErrors(['email' => 'Այս հաշիվն անջատված է։ Դիմեք ադմինիստրատորին։']);
        $this->assertGuest();

        $this->login('off@mail.am', 'password')->assertSessionHasErrors(['email' => 'Այս հաշիվն անջատված է։ Դիմեք ադմինիստրատորին։']);
        $this->assertGuest();
    }

    public function test_the_sixth_wrong_try_in_a_minute_is_held_back(): void
    {
        $this->seed(DatabaseSeeder::class);
        foreach (range(1, 5) as $_) {
            $this->login(password: 'nope')->assertSessionHasErrors('email');
        }

        $this->login()->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Չափազանց շատ փորձեր', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post('/logout')->assertRedirect('/login')
            ->assertSessionHas('flash', ['type' => 'info', 'message' => __('app.auth.signed_out')]);

        $this->assertGuest();
        // The login page shows the note once (the approved design, AS-003).
        $this->get('/login')->assertInertia(fn ($page) => $page->component('Auth/Login')->where('flash.type', 'info'));
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_logout_is_post_only_and_needs_a_session(): void
    {
        $this->post('/logout')->assertRedirect('/login');
        $this->actingAs(User::factory()->admin()->create())->get('/logout')->assertStatus(405);
    }
}
