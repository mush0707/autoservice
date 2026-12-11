<?php

namespace Tests\Unit\Warehouse;

use App\Models\Part;
use App\Models\PartCodeChange;
use App\Models\User;
use App\Warehouse\Code\CodeService;
use App\Warehouse\Library\PartSearch;
use App\Warehouse\Library\PartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Tests\Warehouse\Builds;

/** A part's main code and its history (D-AS-10, K1): who, when, old → new; the same code writes nothing; an old code still finds its part. */
final class CodeServiceTest extends TestCase
{
    use Builds, RefreshDatabase;

    private function codes(): CodeService
    {
        return app(CodeService::class);
    }

    private function refusal(callable $call): array
    {
        try {
            $call();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        $this->fail('Expected a refusal.');
    }

    /** @return list<array{string, string}> the part's codes as [norm, type] */
    private function codesOf(Part $part): array
    {
        return $part->codes()->get()->map(fn ($c) => [$c->code_norm, $c->type])->all();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_change_sets_the_code_moves_its_oem_row_and_writes_who_and_old_to_new(): void
    {
        $part = $this->part(['oem_code' => 'SA2E-1'], ['SA2E-1']);
        $part->codes()->create(['code' => 'TRW 9', 'code_norm' => 'TRW9', 'type' => 'aftermarket']);
        $anna = User::factory()->create(['name' => 'Աննա']);

        $change = $this->codes()->change($part, '  SA2E-2 ', $anna);

        $this->assertSame('SA2E-2', $part->fresh()->oem_code);
        $this->assertSame('SA2E-2', $part->oem_code);
        $this->assertSame(['SA2E-1', 'SA2E1', 'SA2E-2', $anna->id], [$change->old_code, $change->old_code_norm, $change->new_code, $change->user_id]);
        // the old main code is no longer the part's code; the other codes stay
        $this->assertEqualsCanonicalizing([['TRW9', 'aftermarket'], ['SA2E2', 'oem']], $this->codesOf($part));
    }

    public function test_the_same_code_ignoring_case_spaces_and_dashes_writes_nothing(): void
    {
        $part = $this->part(['oem_code' => 'SA2E-1'], ['SA2E-1']);

        $this->assertNull($this->codes()->change($part, 'sa2e 1', User::factory()->create()));
        $this->assertSame('SA2E-1', $part->fresh()->oem_code);
        $this->assertSame(0, PartCodeChange::query()->count());
    }

    public function test_the_first_code_has_no_old_one_and_one_of_the_parts_other_codes_becomes_the_main_one(): void
    {
        $part = $this->part(['oem_code' => null]);
        $part->codes()->create(['code' => 'JML-1', 'code_norm' => 'JML1', 'type' => 'supplier']);

        $change = $this->codes()->change($part, 'jml-1', User::factory()->create());

        $this->assertSame([null, null, 'jml-1'], [$change->old_code, $change->old_code_norm, $change->new_code]);
        $this->assertSame([['JML1', 'oem']], $this->codesOf($part));
    }

    public function test_each_wrong_code_is_refused_on_its_field(): void
    {
        $part = $this->part(['oem_code' => 'A-1'], ['A-1']);
        $by = User::factory()->create();

        $this->assertSame([__('app.warehouse.code_required')], $this->refusal(fn () => $this->codes()->change($part, '  ', $by))['code']);
        $this->assertSame([__('app.warehouse.code_letters')], $this->refusal(fn () => $this->codes()->change($part, '- -', $by))['code']);
        $this->assertArrayHasKey('code', $this->refusal(fn () => $this->codes()->change($part, str_repeat('9', 65), $by)));
        $this->assertArrayHasKey('new_part.oem_code', $this->refusal(fn () => $this->codes()->change($part, '', $by, 'new_part.oem_code')));
        $this->assertSame('A-1', $part->fresh()->oem_code);
        $this->assertSame(0, PartCodeChange::query()->count());
    }

    public function test_a_code_another_part_of_the_brand_holds_is_refused_with_its_name_and_another_brand_is_free(): void
    {
        $part = $this->part(['oem_code' => 'A-1', 'brand' => 'Changan'], ['A-1']);
        $this->part(['name_hy' => 'Կրողը', 'oem_code' => 'B-1', 'brand' => 'changan'], ['B-1']);
        $this->part(['name_hy' => 'Ուրիշ', 'oem_code' => 'C-1', 'brand' => 'Deepal'], ['C-1']);
        $by = User::factory()->create();

        $errors = $this->refusal(fn () => $this->codes()->change($part, 'b1', $by));
        $this->assertStringContainsString('«Կրողը»', $errors['code'][0]);
        $this->assertSame('A-1', $part->fresh()->oem_code);

        $this->assertNotNull($this->codes()->change($part, 'C-1', $by));
    }

    public function test_an_old_code_is_free_for_another_part_and_still_finds_its_own(): void
    {
        $part = $this->part(['name_hy' => 'Կոճղակ', 'oem_code' => 'OLD-77', 'brand' => 'Changan'], ['OLD-77']);
        $by = User::factory()->create();
        $this->codes()->change($part, 'NEW-88', $by);

        // C4 holds against current codes only: another part of the brand may take the old one
        $other = app(PartService::class)->create(['kind_id' => $this->kind()->id, 'name_hy' => 'Այլ', 'oem_code' => 'old 77', 'brand' => 'Changan']);

        $search = app(PartSearch::class);
        $found = $search->query(['q' => 'old77'])->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$part->id, $other->id], $found);
        // only the part that no longer has the code is marked «հին կոդ»
        $this->assertSame([$part->id => 'OLD-77'], $search->oldHits($found, 'old77'));
    }

    public function test_the_history_is_newest_first_with_the_yerevan_clock(): void
    {
        $part = $this->part(['oem_code' => null]);
        $anna = User::factory()->create(['name' => 'Աննա']);
        $aram = User::factory()->create(['name' => 'Արամ']);
        Carbon::setTestNow('2026-12-11 08:05:00 UTC');
        $this->codes()->change($part, 'A-1', $anna);
        $this->codes()->change($part, 'A-2', $aram);

        $rows = $this->codes()->history($part);

        $this->assertSame([['Արամ', 'A-1', 'A-2'], ['Աննա', null, 'A-1']], array_map(fn ($r) => [$r['who'], $r['old'], $r['new']], $rows));
        $this->assertSame('11.12.2026 12:05', $rows[0]['at']);
    }

    public function test_a_deleted_part_takes_its_history(): void
    {
        $part = $this->part(['oem_code' => null]);
        $this->codes()->change($part, 'A-1', User::factory()->create());

        app(PartService::class)->delete($part);

        $this->assertSame(0, PartCodeChange::query()->count());
    }
}
