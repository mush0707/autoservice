<?php

namespace Tests\Unit\Warehouse;

use App\Models\PartPriceChange;
use App\Models\User;
use App\Warehouse\Library\PartService;
use App\Warehouse\Price\PriceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Tests\Warehouse\Builds;

/** The sale price and its history (D-AS-3, E1 / E2): who, when, old → new; the same price writes nothing. */
final class PriceServiceTest extends TestCase
{
    use Builds, RefreshDatabase;

    private function prices(): PriceService
    {
        return app(PriceService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_change_sets_the_price_and_writes_who_and_old_to_new(): void
    {
        $part = $this->part(['sale_price' => 10000]);
        $anna = User::factory()->create(['name' => 'Աննա']);

        $change = $this->prices()->change($part, 12500, $anna);

        $this->assertSame(12500, $part->fresh()->sale_price);
        $this->assertSame(12500, $part->sale_price);
        $this->assertSame([10000, 12500, $anna->id], [$change->old_price, $change->new_price, $change->user_id]);
    }

    public function test_the_same_price_writes_nothing(): void
    {
        $part = $this->part(['sale_price' => 10000]);

        $this->assertNull($this->prices()->change($part, 10000, User::factory()->create()));
        $this->assertSame(0, PartPriceChange::query()->count());
    }

    public function test_the_first_price_has_no_old_one_and_a_later_zero_keeps_its_history(): void
    {
        $part = $this->part();
        $by = User::factory()->create();

        $this->assertNull($this->prices()->change($part, 5000, $by)->old_price);
        $this->assertSame(5000, $this->prices()->change($part, 0, $by)->old_price);
        // back from 0 with a history: the old price is 0, not «—»
        $this->assertSame(0, $this->prices()->change($part, 7000, $by)->old_price);
    }

    public function test_a_negative_price_is_refused_on_its_field(): void
    {
        $part = $this->part(['sale_price' => 100]);
        try {
            $this->prices()->change($part, -1, User::factory()->create());
            $this->fail('Expected a refusal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('price', $e->errors());
        }
        try {
            $this->prices()->change($part, -1, User::factory()->create(), 'sale_price');
            $this->fail('Expected a refusal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('sale_price', $e->errors());
        }
        $this->assertSame(100, $part->fresh()->sale_price);
    }

    public function test_the_history_is_newest_first_with_the_yerevan_clock(): void
    {
        $part = $this->part();
        $anna = User::factory()->create(['name' => 'Աննա']);
        $aram = User::factory()->create(['name' => 'Արամ']);
        Carbon::setTestNow('2026-12-11 08:05:00 UTC');
        $this->prices()->change($part, 1000, $anna);
        Carbon::setTestNow('2026-12-11 08:05:00 UTC');
        $this->prices()->change($part, 2000, $aram);

        $rows = $this->prices()->history($part);

        $this->assertSame([['Արամ', 1000, 2000], ['Աննա', null, 1000]], array_map(fn ($r) => [$r['who'], $r['old'], $r['new']], $rows));
        $this->assertSame('11.12.2026 12:05', $rows[0]['at']);
    }

    public function test_a_deleted_part_takes_its_history(): void
    {
        $part = $this->part();
        $this->prices()->change($part, 1000, User::factory()->create());

        app(PartService::class)->delete($part);

        $this->assertSame(0, PartPriceChange::query()->count());
    }
}
