<?php

namespace Tests\Feature\Warehouse;

use App\Http\Controllers\Warehouse\PageController;
use App\Models\PartPriceChange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** Scenario E2 (D-AS-3) through its route: the sale price's window — a change, its refusals, its history as a partial reload. */
final class PriceRoutesTest extends TestCase
{
    use Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
    }

    public function test_a_new_price_is_saved_and_written_to_the_history(): void
    {
        $admin = $this->admin();
        $part = $this->part(['sale_price' => 10000]);

        $this->actingAs($admin)->from("/warehouse/parts/{$part->id}")->put("/warehouse/parts/{$part->id}/price", ['price' => '12500'])
            ->assertRedirect("/warehouse/parts/{$part->id}")->assertSessionHasNoErrors()->assertSessionHas('flash.type', 'success');

        $this->assertSame(12500, $part->fresh()->sale_price);
        $row = PartPriceChange::query()->sole();
        $this->assertSame([10000, 12500, $admin->id], [$row->old_price, $row->new_price, $row->user_id]);
    }

    public function test_the_same_price_writes_nothing(): void
    {
        $part = $this->part(['sale_price' => 10000]);

        $this->actingAs($this->admin())->put("/warehouse/parts/{$part->id}/price", ['price' => 10000])->assertSessionHasNoErrors();

        $this->assertSame(0, PartPriceChange::query()->count());
    }

    public function test_each_wrong_price_is_refused_on_its_field(): void
    {
        $part = $this->part(['sale_price' => 10000]);
        $this->actingAs($this->admin());

        $this->put("/warehouse/parts/{$part->id}/price", [])->assertSessionHasErrors(['price' => 'Լրացրեք՝ «Վաճառքի գին»։']);
        foreach (['-1', '12.5', 'abc'] as $price) {
            $this->put("/warehouse/parts/{$part->id}/price", ['price' => $price])->assertSessionHasErrors(['price' => 'Վաճառքի գինը՝ ամբողջ դրամ, 0 կամ ավելի։']);
        }
        $this->put("/warehouse/parts/{$part->id}/price", ['price' => '2000000001'])->assertSessionHasErrors('price');
        $this->assertSame(10000, $part->fresh()->sale_price);
        $this->assertSame(0, PartPriceChange::query()->count());
    }

    public function test_without_the_permission_it_is_refused_and_a_guest_goes_to_the_login(): void
    {
        $part = $this->part(['sale_price' => 10000]);

        $this->put("/warehouse/parts/{$part->id}/price", ['price' => 1])->assertRedirect('/login');
        $this->actingAs($this->personWith(['warehouse.view', 'warehouse.parts.manage', 'warehouse.stock.receive']))
            ->put("/warehouse/parts/{$part->id}/price", ['price' => 1])->assertForbidden();
        $this->assertSame(10000, $part->fresh()->sale_price);
    }

    public function test_the_part_page_sends_the_history_only_when_the_window_asks(): void
    {
        $part = $this->part(['sale_price' => 10000]);
        $this->actingAs($this->admin())->put("/warehouse/parts/{$part->id}/price", ['price' => 12500]);
        // a person who only looks sees the history too (read-only)
        $this->actingAs($this->personWith(['warehouse.view']));

        $this->get("/warehouse/parts/{$part->id}")->assertInertia(fn (AssertableInertia $page) => $page->missing('priceHistory'));
        $this->get("/warehouse/parts/{$part->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('priceHistory', fn (AssertableInertia $reload) => $reload
                ->where('priceHistory.part_id', $part->id)->where('priceHistory.sale_price', 12500)
                ->has('priceHistory.rows', 1)->where('priceHistory.rows.0.old', 10000)->where('priceHistory.rows.0.new', 12500)));
    }

    public function test_the_list_sends_the_history_of_the_row_named_by_the_header(): void
    {
        $part = $this->part(['sale_price' => 10000]);
        $this->actingAs($this->admin())->put("/warehouse/parts/{$part->id}/price", ['price' => 12500]);

        $this->get('/warehouse')->assertInertia(fn (AssertableInertia $page) => $page->missing('priceHistory'));
        $props = $this->withHeaders([
            'X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'Warehouse/Parts', 'X-Inertia-Partial-Data' => 'priceHistory',
            'X-Inertia-Version' => (string) Inertia::getVersion(), PageController::PRICE_PART => (string) $part->id,
        ])->get('/warehouse')->assertOk()->json('props');

        $this->assertSame(['priceHistory'], array_values(array_diff(array_keys($props), ['auth', 'locale', 'flash', 'errors'])));
        $this->assertSame($part->id, $props['priceHistory']['part_id']);
        $this->assertSame([10000, 12500], [$props['priceHistory']['rows'][0]['old'], $props['priceHistory']['rows'][0]['new']]);
    }
}
