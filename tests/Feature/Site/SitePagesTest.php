<?php

namespace Tests\Feature\Site;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The public site (AS-024, scenarios.md P1–P11): every page opens to anyone, Armenian at `/` and Russian under `/ru`
 * (B-SITE-1), on its own page and bundle with nothing of the management shared (B-SITE-3); an address nobody answers is the
 * site's 404 (B-SITE-24). The management's home moved to `/admin`.
 */
final class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string, array<string, mixed>}> */
    public static function pages(): array
    {
        return [
            'home' => ['', 'Site/Home', []],
            'cars' => ['cars', 'Site/Cars', []],
            'a car' => ['car/3', 'Site/Car', ['id' => 3]],
            'parts' => ['parts', 'Site/Parts', ['section' => 'parts']],
            'accessories' => ['accessories', 'Site/Parts', ['section' => 'accessories']],
            'a part' => ['parts/12', 'Site/Part', ['id' => 12]],
            'services' => ['services', 'Site/Services', []],
            'a service' => ['services/4', 'Site/Service', ['id' => 4]],
            'about' => ['about', 'Site/About', []],
            'contacts' => ['contacts', 'Site/Contacts', []],
            'a request' => ['request', 'Site/Request', []],
        ];
    }

    /** @param  array<string, mixed>  $props */
    #[DataProvider('pages')]
    public function test_a_guest_opens_the_page_in_armenian_and_in_russian(string $path, string $component, array $props): void
    {
        foreach (['hy' => '/'.$path, 'ru' => rtrim('/ru/'.$path, '/')] as $locale => $url) {
            $response = $this->get($url)->assertOk();
            $response->assertInertia(function (Assert $page) use ($component, $props, $locale) {
                $page->component($component, false)->where('locale', $locale)->missing('auth')->missing('exitRequests');
                foreach ($props as $key => $value) {
                    $page->where($key, $value);
                }
            });
            // the site's own page (resources/views/site.blade.php), never the management's
            $this->assertStringContainsString('class="site-body"', $response->getContent());
        }
    }

    public function test_the_list_filters_come_back_from_the_address(): void
    {
        $this->get('/cars?make=changan&showroom=1&page=2&bad[]=x')->assertInertia(fn (Assert $page) => $page
            ->component('Site/Cars', false)
            ->where('query', ['make' => 'changan', 'showroom' => '1', 'page' => '2']));
        $this->get('/ru/request?kind=test_drive&car=3')->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'ru')->where('query', ['kind' => 'test_drive', 'car' => '3']));
    }

    public function test_a_signed_in_person_sees_the_same_site_and_nothing_of_their_account(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Site/Home', false)->missing('auth'));
    }

    public function test_an_address_nobody_answers_is_the_sites_404(): void
    {
        foreach (['/nowhere', '/ru/nowhere', '/car/abc', '/parts/1/x'] as $url) {
            $this->get($url)->assertNotFound()->assertInertia(fn (Assert $page) => $page
                ->component('Site/NotFound', false)
                ->where('locale', str_starts_with($url, '/ru') ? 'ru' : 'hy'));
        }
    }

    public function test_the_management_keeps_its_client_car_page_at_cars(): void
    {
        $this->get('/cars/3')->assertRedirect('/login');
    }

    public function test_the_management_home_is_at_admin_behind_the_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Home'));
    }

    public function test_one_without_the_home_permission_is_refused_at_admin(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }
}
