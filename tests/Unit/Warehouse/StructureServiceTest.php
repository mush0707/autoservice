<?php

namespace Tests\Unit\Warehouse;

use App\Models\WarehouseCell;
use App\Warehouse\Structure\StructureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Tests\Warehouse\Builds;

/**
 * KKTK's warehouse construction (StorageDepthService / StorageDepthRepository) as a repair: its behaviour first, then the
 * code. Kept: the levels, a code unique in its parent, «not while its cells hold products» with the reason in words.
 * Repaired: a cell's code unique too (KKTK checked none on insert), the full code, deactivation instead of deletion,
 * the refusal counts what lies there, a rename that would relabel stock is refused, a bulk generator (scenarios A3–A6).
 */
final class StructureServiceTest extends TestCase
{
    use Builds, RefreshDatabase;

    private function service(): StructureService
    {
        return app(StructureService::class);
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

    public function test_a_row_code_is_cleaned_and_unique_in_its_warehouse(): void
    {
        $row = $this->service()->createRow($this->warehouse(), ' a ', 'Մուտքի մոտ');
        $this->assertSame('A', $row->code);

        $errors = $this->refusal(fn () => $this->service()->createRow($this->warehouse(), 'A', null));
        $this->assertSame(['code'], array_keys($errors));
        $this->assertStringContainsString('«A»', $errors['code'][0]);
    }

    public function test_a_rack_code_is_unique_in_its_row_only(): void
    {
        $a = $this->service()->createRow($this->warehouse(), 'A', null);
        $b = $this->service()->createRow($this->warehouse(), 'B', null);
        $this->service()->createRack($a, '03', null);
        $this->service()->createRack($b, '03', null);

        $errors = $this->refusal(fn () => $this->service()->createRack($a, '03', null));
        $this->assertStringContainsString('«03»', $errors['code'][0]);
    }

    public function test_cells_are_made_from_a_range_with_the_full_code_and_existing_ones_are_skipped_and_named(): void
    {
        $rack = $this->service()->createRack($this->service()->createRow($this->warehouse(), 'A', null), '03', null);
        $this->service()->addCells($rack, ['01', '02']);

        $result = $this->service()->addCells($rack, StructureService::cellRange('1', '12'));

        $this->assertSame(['A-03-01', 'A-03-02'], $result['skipped']);
        $this->assertCount(10, $result['created']);
        $this->assertSame('A-03-03', $result['created'][0]);
        $this->assertSame('A-03-12', $result['created'][9]);
        $this->assertSame(12, WarehouseCell::query()->where('rack_id', $rack->id)->count());
    }

    public function test_the_range_keeps_letters_and_width_and_refuses_a_wrong_one(): void
    {
        $this->assertSame(['01', '02', '03'], StructureService::cellRange('1', '3'));
        $this->assertSame(['008', '009', '010'], StructureService::cellRange('8', '10', 3));
        $this->assertSame(['12'], StructureService::cellRange('12', '12'));

        $this->assertSame(['to'], array_keys($this->refusal(fn () => StructureService::cellRange('5', '2'))));
        $this->assertSame(['to'], array_keys($this->refusal(fn () => StructureService::cellRange('1', '501'))));
    }

    public function test_a_single_cell_code_already_there_is_skipped_not_doubled(): void
    {
        $rack = $this->aCell()->rack;
        $result = $this->service()->addCells($rack, ['01', ' 01 ']);

        $this->assertSame([], $result['created']);
        $this->assertSame(['A-01-01'], $result['skipped']);
    }

    public function test_a_row_with_stock_in_its_cells_is_not_switched_off_and_the_reason_counts_it(): void
    {
        $cell = $this->aCell('A', '01', '01');
        $other = $this->aCell('A', '02', '05');
        $this->lay($this->part(), $cell, '2');
        $this->lay($this->part(['name_hy' => 'Զտիչ']), $cell, '1');
        $this->lay($this->part(['name_hy' => 'Լամպ']), $other, '4');
        $row = $cell->rack->row;

        $errors = $this->refusal(fn () => $this->service()->setRowActive($row, false));
        $this->assertSame(['is_active'], array_keys($errors));
        $this->assertStringContainsString('2', $errors['is_active'][0]); // two cells
        $this->assertStringContainsString('3', $errors['is_active'][0]); // three positions
        $this->assertTrue($row->fresh()->is_active);
    }

    public function test_an_empty_row_rack_and_cell_are_switched_off_and_on(): void
    {
        $cell = $this->aCell();
        $rack = $cell->rack;
        $row = $rack->row;

        $this->service()->setCellActive($cell, false);
        $this->service()->setRackActive($rack, false);
        $this->service()->setRowActive($row, false);
        $this->assertFalse($cell->fresh()->is_active);
        $this->assertFalse($rack->fresh()->is_active);
        $this->assertFalse($row->fresh()->is_active);

        $this->service()->setRowActive($row, true);
        $this->assertTrue($row->fresh()->is_active);
    }

    public function test_a_rack_or_a_cell_holding_stock_is_not_switched_off(): void
    {
        $cell = $this->aCell();
        $this->lay($this->part(), $cell, '1');

        $this->assertArrayHasKey('is_active', $this->refusal(fn () => $this->service()->setRackActive($cell->rack, false)));
        $this->assertArrayHasKey('is_active', $this->refusal(fn () => $this->service()->setCellActive($cell, false)));
    }

    public function test_a_row_code_change_rewrites_its_cells_full_codes(): void
    {
        $cell = $this->aCell('A', '03', '12');
        $this->service()->updateRow($cell->rack->row, 'C', 'Նոր անուն');

        $this->assertSame('C-03-12', $cell->fresh()->full_code);
        $this->assertSame('Նոր անուն', $cell->rack->row->fresh()->name);
    }

    public function test_a_code_change_that_would_relabel_stock_is_refused_but_the_name_changes(): void
    {
        $cell = $this->aCell('A', '03', '12');
        $this->lay($this->part(), $cell, '1');
        $row = $cell->rack->row;

        $this->service()->updateRow($row, 'A', 'Մուտքի մոտ');
        $this->assertSame('Մուտքի մոտ', $row->fresh()->name);

        $this->assertArrayHasKey('code', $this->refusal(fn () => $this->service()->updateRow($row, 'B', null)));
        $this->assertArrayHasKey('code', $this->refusal(fn () => $this->service()->updateRack($cell->rack, '04', null)));
        $this->assertArrayHasKey('code', $this->refusal(fn () => $this->service()->updateCell($cell, '13')));
        $this->assertSame('A-03-12', $cell->fresh()->full_code);
    }

    public function test_an_empty_cell_takes_a_new_code_unless_its_rack_has_it(): void
    {
        $cell = $this->aCell('A', '03', '12');
        $this->cell($cell->rack, '13');

        $this->assertArrayHasKey('code', $this->refusal(fn () => $this->service()->updateCell($cell, '13')));
        $this->service()->updateCell($cell, '14');
        $this->assertSame('A-03-14', $cell->fresh()->full_code);
    }

    public function test_a_cell_is_usable_only_while_it_its_rack_and_its_row_are_on(): void
    {
        $cell = $this->aCell();
        $this->assertTrue($cell->isUsable());

        $cell->rack->row->update(['is_active' => false]);
        $this->assertFalse($cell->fresh()->isUsable());
    }

    public function test_the_seeder_fills_an_empty_warehouse_once_and_never_brings_back_a_renamed_row(): void
    {
        $this->seed(\Database\Seeders\WarehouseSeeder::class);
        $this->assertSame(36, WarehouseCell::query()->count());

        $this->service()->updateRow(\App\Models\WarehouseRow::query()->where('code', 'A')->sole(), 'C', null);
        $this->seed(\Database\Seeders\WarehouseSeeder::class);

        $this->assertSame(['B', 'C'], \App\Models\WarehouseRow::query()->orderBy('code')->pluck('code')->all());
        $this->assertSame(36, WarehouseCell::query()->count());
    }

    public function test_the_tree_counts_parts_and_quantities_per_level(): void
    {
        $cell = $this->aCell('A', '01', '01');
        $this->aCell('A', '01', '02');
        $this->aCell('B', '01', '01');
        $part = $this->part();
        $this->lay($part, $cell, '2.5');
        $this->lay($this->part(['name_hy' => 'Զտիչ']), $cell, '1');

        $tree = $this->service()->tree($this->warehouse());

        $this->assertSame(['A', 'B'], array_column($tree, 'code'));
        $this->assertSame(2, $tree[0]['parts']);
        $this->assertSame(2, $tree[0]['racks'][0]['parts']);
        $this->assertSame(['A-01-01', 'A-01-02'], array_column($tree[0]['racks'][0]['cells'], 'full_code'));
        $this->assertSame(2, $tree[0]['racks'][0]['cells'][0]['parts']);
        $this->assertSame('3.5', $tree[0]['racks'][0]['cells'][0]['quantity']);
        $this->assertSame(0, $tree[1]['parts']);
    }
}
