<?php

namespace Tests\Unit\Warehouse;

use App\Models\Part;
use App\Models\PartCode;
use App\Warehouse\Library\LibraryService;
use App\Warehouse\Library\PartSearch;
use App\Warehouse\Library\PartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Tests\Warehouse\Builds;

/** The parts library's rules (scenarios C1–C6): codes per brand, any-code search, archive vs delete, kinds and cars. */
final class PartLibraryTest extends TestCase
{
    use Builds, RefreshDatabase;

    private function parts(): PartService
    {
        return app(PartService::class);
    }

    private function errors(callable $call): array
    {
        try {
            $call();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        $this->fail('Expected a refusal.');
    }

    private function data(array $over = []): array
    {
        return $over + [
            'kind_id' => $this->kind()->id, 'name_hy' => 'Առջևի կոճղակներ', 'name_en' => 'Front pads', 'oem_code' => 'SA2E-3501080',
            'brand' => 'Changan', 'unit' => 'հավաքածու', 'sale_price' => 25000, 'min_stock' => '2',
            'codes' => [['code' => 'TRW GDB 1234', 'type' => 'aftermarket']], 'model_ids' => [$this->model()->id],
        ];
    }

    public function test_a_part_is_added_with_its_oem_and_other_codes_normalised_and_its_models(): void
    {
        $part = $this->parts()->create($this->data());

        $this->assertSame(['SA2E3501080', 'TRWGDB1234'], $part->codes()->pluck('code_norm')->all());
        $this->assertSame(['oem', 'aftermarket'], $part->codes()->pluck('type')->all());
        $this->assertSame(['S07'], $part->models()->pluck('name')->all());
        $this->assertSame('2.000', $part->fresh()->min_stock);
    }

    public function test_a_code_held_by_another_part_of_the_same_brand_is_refused_with_that_parts_name(): void
    {
        $this->parts()->create($this->data());

        $errors = $this->errors(fn () => $this->parts()->create($this->data(['name_hy' => 'Այլ', 'oem_code' => 'sa2e 3501080'])));
        $this->assertStringContainsString('«Առջևի կոճղակներ»', $errors['oem_code'][0]);

        $errors = $this->errors(fn () => $this->parts()->create($this->data(['oem_code' => 'OTHER-1', 'codes' => [['code' => 'x', 'type' => 'supplier'], ['code' => 'trw-gdb-1234', 'type' => 'aftermarket']]])));
        $this->assertArrayHasKey('codes.1.code', $errors);
        $this->assertSame(1, Part::query()->count());
    }

    public function test_the_same_code_under_another_brand_is_another_part(): void
    {
        $this->parts()->create($this->data());
        $this->parts()->create($this->data(['brand' => 'Deepal']));

        $this->assertSame(2, Part::query()->count());
    }

    public function test_an_edit_replaces_the_codes_and_models_and_keeps_its_own_codes(): void
    {
        $part = $this->parts()->create($this->data());
        $this->parts()->update($part, $this->data(['codes' => [['code' => 'NEW-1', 'type' => 'supplier']], 'model_ids' => []]));

        $this->assertSame(['SA2E3501080', 'NEW1'], $part->codes()->pluck('code_norm')->all());
        $this->assertSame(0, $part->models()->count());
        $this->assertSame(2, PartCode::query()->count());
    }

    public function test_the_search_finds_any_code_without_spaces_or_dashes_by_name_and_by_filters(): void
    {
        $part = $this->parts()->create($this->data());
        $other = $this->parts()->create($this->data(['name_hy' => 'Զտիչ', 'name_en' => 'Filter', 'oem_code' => 'F-1', 'codes' => [], 'model_ids' => [],
            'kind_id' => $this->kind('Fluids and materials', 'Filters')->id]));
        $search = app(PartSearch::class);

        $this->assertSame([$part->id], $search->query(['q' => 'sa2e 35010'])->pluck('id')->all());
        $this->assertSame([$part->id], $search->query(['q' => '3501-080'])->pluck('id')->all());
        $this->assertSame([$other->id], $search->query(['q' => 'filt'])->pluck('id')->all());
        $this->assertSame([$part->id], $search->query(['model' => $this->model()->id])->pluck('id')->all());
        $this->assertSame([$other->id], $search->query(['section' => $this->kind('Fluids and materials', 'Filters')->section_id])->pluck('id')->all());
        $this->assertSame([$part->id], $search->query(['kind' => $this->kind()->id])->pluck('id')->all());
    }

    public function test_an_archived_part_is_hidden_unless_asked_for_and_a_part_with_stock_is_archived_not_deleted(): void
    {
        $part = $this->parts()->create($this->data());
        $this->lay($part, $this->aCell(), '1');
        $search = app(PartSearch::class);

        $this->assertArrayHasKey('part', $this->errors(fn () => $this->parts()->delete($part)));

        $this->parts()->setArchived($part, true);
        $this->assertSame([], $search->query([])->pluck('id')->all());
        $this->assertSame([$part->id], $search->query(['archived' => true])->pluck('id')->all());
    }

    public function test_a_part_lying_nowhere_is_deleted_with_its_codes(): void
    {
        $part = $this->parts()->create($this->data());
        $this->parts()->delete($part);

        $this->assertSame(0, Part::query()->count());
        $this->assertSame(0, PartCode::query()->count());
    }

    public function test_kinds_are_added_at_the_end_renamed_and_ordered_and_a_name_is_unique_in_its_section(): void
    {
        $library = app(LibraryService::class);
        $first = $this->kind('Brakes', 'Brake pads');
        $section = $first->section;
        $second = $library->createKind($section, 'Սկավառակներ', 'Brake discs');
        $this->assertSame(2, $second->sort);

        $this->assertArrayHasKey('name_en', $this->errors(fn () => $library->createKind($section, 'x', ' brake PADS ')));

        $library->orderKinds($section, [$second->id, $first->id]);
        $this->assertSame([$second->id, $first->id], $section->kinds()->pluck('id')->all());
        $this->assertArrayHasKey('ids', $this->errors(fn () => $library->orderKinds($section, [$second->id])));

        $library->renameKind($first, 'Կոճղակներ', 'Pads');
        $this->assertSame('Pads', $first->fresh()->name_en);
    }

    public function test_makes_and_models_are_unique_and_the_years_in_order(): void
    {
        $library = app(LibraryService::class);
        $make = $library->saveMake(null, 'Zeekr');
        $library->saveModel($make, null, '001', 2023, null);

        $this->assertArrayHasKey('name', $this->errors(fn () => $library->saveMake(null, 'zeekr')));
        $this->assertArrayHasKey('name', $this->errors(fn () => $library->saveModel($make, null, ' 001 ', null, null)));
        $this->assertArrayHasKey('year_to', $this->errors(fn () => $library->saveModel($make, null, '007', 2025, 2024)));
    }
}
