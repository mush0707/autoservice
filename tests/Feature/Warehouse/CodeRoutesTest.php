<?php

namespace Tests\Feature\Warehouse;

use App\Http\Controllers\Warehouse\PageController;
use App\Models\Part;
use App\Models\PartCodeChange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;
use Tests\Warehouse\Http;

/**
 * Scenario K1 and the rule «a part has its code» (D-AS-10, D-AS-11) through the routes: the code's window, its refusals,
 * its history as a partial reload; the library's form (C3 / C4 changed); the search by an old code; the filter «Կոդ չկա».
 */
final class CodeRoutesTest extends TestCase
{
    use Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
    }

    public function test_a_new_code_is_saved_and_written_to_the_history(): void
    {
        $admin = $this->admin();
        $part = $this->part(['oem_code' => 'A-1'], ['A-1']);

        $this->actingAs($admin)->from("/warehouse/parts/{$part->id}")->put("/warehouse/parts/{$part->id}/code", ['code' => ' A-2 '])
            ->assertRedirect("/warehouse/parts/{$part->id}")->assertSessionHasNoErrors()->assertSessionHas('flash.type', 'success');

        $this->assertSame('A-2', $part->fresh()->oem_code);
        $row = PartCodeChange::query()->sole();
        $this->assertSame(['A-1', 'A-2', $admin->id], [$row->old_code, $row->new_code, $row->user_id]);
        $this->assertSame(session('flash')['id'], $row->id);
    }

    public function test_the_same_code_writes_nothing(): void
    {
        $part = $this->part(['oem_code' => 'A-1'], ['A-1']);

        $this->actingAs($this->admin())->put("/warehouse/parts/{$part->id}/code", ['code' => 'a1'])->assertSessionHasNoErrors();

        $this->assertSame(0, PartCodeChange::query()->count());
    }

    public function test_each_wrong_code_is_refused_on_its_field(): void
    {
        $part = $this->part(['oem_code' => 'A-1', 'brand' => 'Deepal'], ['A-1']);
        $holder = $this->part(['name_hy' => 'Կրողը', 'oem_code' => 'B-1', 'brand' => 'Deepal'], ['B-1']);
        $this->actingAs($this->admin());

        $this->put("/warehouse/parts/{$part->id}/code", [])->assertSessionHasErrors(['code' => __('app.warehouse.code_required')]);
        $this->put("/warehouse/parts/{$part->id}/code", ['code' => '--'])->assertSessionHasErrors(['code' => __('app.warehouse.code_letters')]);
        $this->put("/warehouse/parts/{$part->id}/code", ['code' => str_repeat('9', 65)])->assertSessionHasErrors('code');
        $this->put("/warehouse/parts/{$part->id}/code", ['code' => 'b 1'])->assertSessionHasErrors('code');
        $this->assertStringContainsString("«{$holder->name_hy}»", session('errors')->first('code'));

        $this->assertSame('A-1', $part->fresh()->oem_code);
        $this->assertSame(0, PartCodeChange::query()->count());
    }

    public function test_without_the_permission_it_is_refused_and_a_guest_goes_to_the_login(): void
    {
        $part = $this->part(['oem_code' => 'A-1']);

        $this->put("/warehouse/parts/{$part->id}/code", ['code' => 'X'])->assertRedirect('/login');
        $this->actingAs($this->personWith(['warehouse.view', 'warehouse.prices.manage', 'warehouse.stock.receive']))
            ->put("/warehouse/parts/{$part->id}/code", ['code' => 'X'])->assertForbidden();
        $this->assertSame('A-1', $part->fresh()->oem_code);
    }

    public function test_the_part_page_sends_the_history_only_when_the_window_asks(): void
    {
        $part = $this->part(['oem_code' => null]);
        $part->codes()->create(['code' => 'JML-1', 'code_norm' => 'JML1', 'type' => 'supplier']);
        $this->actingAs($this->admin())->put("/warehouse/parts/{$part->id}/code", ['code' => 'A-1']);
        $this->put("/warehouse/parts/{$part->id}/code", ['code' => 'A-2']);
        // a person who only looks sees the history too (read-only)
        $this->actingAs($this->personWith(['warehouse.view']));

        $this->get("/warehouse/parts/{$part->id}")->assertInertia(fn (AssertableInertia $page) => $page->missing('codeHistory'));
        $this->get("/warehouse/parts/{$part->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('codeHistory', fn (AssertableInertia $reload) => $reload
                ->where('codeHistory.part_id', $part->id)->where('codeHistory.oem_code', 'A-2')
                ->where('codeHistory.others', [['code' => 'JML-1', 'type' => 'supplier']])
                ->has('codeHistory.rows', 2)
                ->where('codeHistory.rows.0.old', 'A-1')->where('codeHistory.rows.0.new', 'A-2')
                ->where('codeHistory.rows.1.old', null)));
    }

    public function test_the_list_sends_the_history_of_the_row_named_by_the_header(): void
    {
        $part = $this->part(['oem_code' => 'A-1'], ['A-1']);
        $this->actingAs($this->admin())->put("/warehouse/parts/{$part->id}/code", ['code' => 'A-2']);

        $this->get('/warehouse')->assertInertia(fn (AssertableInertia $page) => $page->missing('codeHistory'));
        $props = $this->withHeaders([
            'X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'Warehouse/Parts', 'X-Inertia-Partial-Data' => 'codeHistory',
            'X-Inertia-Version' => (string) Inertia::getVersion(), PageController::CODE_PART => (string) $part->id,
        ])->get('/warehouse')->assertOk()->json('props');

        $this->assertSame(['codeHistory'], array_values(array_diff(array_keys($props), ['auth', 'locale', 'flash', 'errors'])));
        $this->assertSame(['A-1', 'A-2'], [$props['codeHistory']['rows'][0]['old'], $props['codeHistory']['rows'][0]['new']]);
    }

    public function test_the_librarys_form_needs_the_code_for_a_new_part_and_never_changes_it_on_an_edit(): void
    {
        $this->actingAs($this->admin());
        $kind = $this->kind();
        $new = ['kind_id' => $kind->id, 'name_hy' => 'Ֆիլտր', 'unit' => 'հատ', 'brand' => 'Deepal'];

        $this->post('/warehouse/parts', $new)->assertSessionHasErrors(['oem_code' => __('app.warehouse.code_required')]);
        $this->post('/warehouse/parts', $new + ['oem_code' => '  '])->assertSessionHasErrors(['oem_code' => __('app.warehouse.code_required')]);
        $this->post('/warehouse/parts', $new + ['oem_code' => '- -'])->assertSessionHasErrors(['oem_code' => __('app.warehouse.code_letters')]);
        $this->assertSame(0, Part::query()->count());

        $this->post('/warehouse/parts', $new + ['oem_code' => 'F-1'])->assertSessionHasNoErrors();
        $part = Part::query()->sole();
        $this->put("/warehouse/parts/{$part->id}", ['name_hy' => 'Յուղի ֆիլտր', 'oem_code' => 'F-2'] + $new)->assertSessionHasNoErrors();

        $part->refresh();
        $this->assertSame(['Յուղի ֆիլտր', 'F-1'], [$part->name_hy, $part->oem_code]);
        $this->assertSame(['F1'], $part->codes()->pluck('code_norm')->all());
        $this->assertSame(0, PartCodeChange::query()->count());
    }

    public function test_an_edit_of_a_part_without_its_code_keeps_it_without_one(): void
    {
        // one of the first import's parts (Q1 (a)): the form edits its other fields; the code comes only through K1
        $part = $this->part(['oem_code' => null]);
        $this->actingAs($this->admin())->put("/warehouse/parts/{$part->id}", ['kind_id' => $part->kind_id, 'name_hy' => 'Նոր անուն', 'unit' => 'հատ'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['Նոր անուն', null], [$part->fresh()->name_hy, $part->fresh()->oem_code]);
    }

    public function test_the_search_and_the_lookup_find_a_part_by_its_old_code_and_say_so(): void
    {
        $part = $this->part(['name_hy' => 'Կոճղակ', 'oem_code' => 'OLD-77'], ['OLD-77']);
        $this->part(['name_hy' => 'Ուրիշ', 'oem_code' => 'X-1'], ['X-1']);
        $this->actingAs($this->admin())->put("/warehouse/parts/{$part->id}/code", ['code' => 'NEW-88']);

        $this->get('/warehouse?q=old77')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('parts.data', 1)->where('parts.data.0.id', $part->id)
            ->where('parts.data.0.oem_code', 'NEW-88')->where('parts.data.0.old_code', 'OLD-77'));
        $this->get('/warehouse?q=new88')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('parts.data', 1)->where('parts.data.0.old_code', null));

        $data = $this->getJson('/warehouse/lookup/parts?q=old-77')->assertOk()->json('data');
        $this->assertSame([[$part->id, 'NEW-88', 'OLD-77']], array_map(fn ($p) => [$p['id'], $p['oem_code'], $p['old_code']], $data));
    }

    public function test_the_filter_no_code_lists_the_parts_without_one_with_its_count(): void
    {
        $this->part(['name_hy' => 'Կոդով', 'oem_code' => 'A-1']);
        $none = $this->part(['name_hy' => 'Անկոդ', 'oem_code' => null]);
        $this->part(['name_hy' => 'Անկոդ արխիվ', 'oem_code' => null, 'is_archived' => true]);
        $this->actingAs($this->admin());

        $this->get('/warehouse')->assertInertia(fn (AssertableInertia $page) => $page->has('parts.data', 2)->where('noCodeCount', 1));
        $this->get('/warehouse?code=none')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filters.nocode', true)->has('parts.data', 1)->where('parts.data.0.id', $none->id)->where('noCodeCount', 1));
        // the count is what the filter would list under the other filters: the archive shown too, a search
        $this->get('/warehouse?archived=1')->assertInertia(fn (AssertableInertia $page) => $page->where('noCodeCount', 2));
        $this->get('/warehouse?q=%D5%A1%D6%80%D5%AD%D5%AB%D5%BE&archived=1')->assertInertia(fn (AssertableInertia $page) => $page->where('noCodeCount', 1));

        // given its code, it leaves the filter
        $this->put("/warehouse/parts/{$none->id}/code", ['code' => 'N-1']);
        $this->get('/warehouse?code=none')->assertInertia(fn (AssertableInertia $page) => $page->has('parts.data', 0)->where('noCodeCount', 0));
    }
}
