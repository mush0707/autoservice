<?php

namespace Tests\Unit\Warehouse;

use App\Models\Part;
use App\Models\PartCodeChange;
use App\Models\PartKind;
use App\Models\PartPriceChange;
use App\Models\User;
use App\Models\VehicleModel;
use App\Warehouse\Code\CodeService;
use App\Warehouse\Import\PartsImporter;
use Database\Seeders\PartsLibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Scenario C7 on a small fixture of TR-693's columns (tests/Fixtures/import): dry run, apply, idempotent, the report. */
final class PartsImporterTest extends TestCase
{
    use RefreshDatabase;

    private const DIR = __DIR__.'/../../Fixtures/import';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PartsLibrarySeeder::class);
    }

    private function import(bool $apply): array
    {
        return app(PartsImporter::class)->run(self::DIR, $apply);
    }

    public function test_a_dry_run_reports_everything_and_writes_nothing(): void
    {
        $kinds = PartKind::query()->count();
        $report = $this->import(false);

        $this->assertSame(['parts.csv' => 10, 'materials.csv' => 2, 'accessories.csv' => 1], $report['files']);
        $this->assertSame([9, 1, 0], [$report['new'], $report['updated'], $report['unchanged']]);
        $this->assertSame([['parts.csv', 5], ['parts.csv', 10], ['parts.csv', 11]], array_map(fn ($e) => [$e['file'], $e['line']], $report['errors']));
        $this->assertSame(['Tesla Model 3' => 1], $report['unmatched_models']);
        $this->assertSame(['Body › Sunroof glass'], $report['new_kinds']);
        $this->assertSame(0, Part::query()->count());
        $this->assertSame($kinds, PartKind::query()->count());
    }

    public function test_the_apply_writes_and_a_second_apply_changes_nothing(): void
    {
        $this->import(true);
        $this->assertSame(9, Part::query()->count());
        // the import sets no price, so it writes no price history (D-AS-8); nor a code history (D-AS-10)
        $this->assertSame(0, PartPriceChange::query()->count());
        $this->assertSame(0, PartCodeChange::query()->count());
        $this->assertSame(0, Part::query()->whereNull('oem_code')->count());

        $again = $this->import(true);
        $this->assertSame([0, 0, 10], [$again['new'], $again['updated'], $again['unchanged']]);
        $this->assertSame(9, Part::query()->count());
        $this->assertSame([], $again['new_kinds']);
    }

    public function test_rows_sharing_a_code_of_one_brand_are_one_part_fitting_both_models(): void
    {
        $this->import(true);
        $pads = Part::query()->where('oem_code', 'SA2E-3501080')->sole();

        $this->assertSame('Deepal', $pads->brand);
        $this->assertSame(['L07', 'S07'], $pads->models()->orderBy('name')->pluck('name')->all());
        $this->assertSame(['SA2E3501080', 'JML1'], $pads->codes()->pluck('code_norm')->all());
        $this->assertSame('https://example.com/pads.jpg', $pads->image_url);
        $this->assertSame('Brake pads', $pads->kind->name_en);
        $this->assertSame('հավաքածու', $pads->unit);
    }

    public function test_a_new_row_without_its_main_code_is_a_row_error_and_never_comes_in(): void
    {
        $report = $this->import(true);

        $error = collect($report['errors'])->firstWhere('line', 5);
        $this->assertSame('parts.csv', $error['file']);
        $this->assertSame(__('app.warehouse.import_no_code'), $error['reason']);
        $this->assertSame(['S05'], Part::query()->where('name_en', 'Front bumper')->get()
            ->map(fn (Part $p) => $p->models()->value('name'))->all());
        $oil = Part::query()->where('name_en', 'Reducer oil')->sole();
        $this->assertSame(['Eado'], $oil->models()->pluck('name')->all());
        $this->assertSame('լ', $oil->unit);
    }

    public function test_a_row_without_codes_matching_a_part_already_in_the_library_is_not_refused(): void
    {
        // a part of the first import (TR-693) without a code: the row is the same part and is taken as before (Q1 (a))
        $kind = PartKind::query()->where('name_en', 'Bumpers')->firstOrFail();
        $s07 = VehicleModel::query()->where('name', 'S07')->firstOrFail();
        $part = Part::query()->create(['kind_id' => $kind->id, 'name_hy' => 'Առջևի բամպեր', 'name_en' => 'Front bumper', 'brand' => 'Deepal']);
        $part->models()->attach($s07->id);

        $report = $this->import(true);

        $this->assertNull(collect($report['errors'])->firstWhere('line', 5));
        $this->assertSame(1, Part::query()->whereKey($part->id)->whereNull('oem_code')->count());
    }

    public function test_the_main_code_of_a_part_in_the_library_is_never_changed_by_the_import(): void
    {
        // a part with only a supplier's code; a row brings its OEM code: it joins the codes, the main code stays (K1 sets it)
        $kind = PartKind::query()->where('name_en', 'Hood')->first() ?? PartKind::query()->firstOrFail();
        $part = Part::query()->create(['kind_id' => $kind->id, 'name_hy' => 'Կապոտ', 'name_en' => 'Hood', 'brand' => 'Tesla']);
        $part->codes()->create(['code' => 'T-1', 'code_norm' => 'T1', 'type' => 'supplier']);

        $this->import(true);

        $this->assertNull($part->fresh()->oem_code);
        $this->assertSame(0, PartCodeChange::query()->count());
    }

    public function test_a_row_with_a_code_the_part_left_is_still_that_part_never_a_duplicate(): void
    {
        $this->import(true);
        $hood = Part::query()->where('name_en', 'Hood')->sole();
        app(CodeService::class)->change($hood, 'T-2', User::factory()->create());

        $again = $this->import(true);

        $this->assertSame(0, $again['new']);
        $this->assertSame(1, Part::query()->where('name_en', 'Hood')->count());
        $this->assertSame('T-2', $hood->fresh()->oem_code);
        $this->assertSame(['T2'], $hood->codes()->pluck('code_norm')->all());
    }

    public function test_materials_and_accessories_go_into_their_sections(): void
    {
        $this->import(true);

        $this->assertSame('Fluids and materials', Part::query()->where('name_en', 'Brake fluid DOT 4')->sole()->kind->section->name_en);
        $this->assertSame('Accessories', Part::query()->where('name_en', 'Floor mats')->sole()->kind->section->name_en);
    }

    public function test_an_unmatched_model_comes_in_without_it_under_its_own_brand(): void
    {
        $this->import(true);
        $hood = Part::query()->where('name_en', 'Hood')->sole();

        $this->assertSame('Tesla', $hood->brand);
        $this->assertSame(0, $hood->models()->count());
    }

    public function test_a_kind_made_by_a_refused_row_is_made_again_by_the_next_row(): void
    {
        $dir = sys_get_temp_dir().'/as002-import-'.uniqid();
        mkdir($dir);
        $head = "model,years,section,kind,name_en,name_hy,oem_code,other_codes,image_url,source_url,checked\n";
        file_put_contents("{$dir}/parts.csv", $head
            .'Deepal S07,unknown,body,roof panel,Roof,Տանիք,'.str_repeat('9', 65).",unknown,unknown,x,\n"
            ."Deepal S07,unknown,body,roof panel,Roof,Տանիք,R-1,unknown,unknown,x,\n");
        file_put_contents("{$dir}/materials.csv", "model,years,section,kind,name_en,name_hy,oem_code,other_codes,image_url,source_url,specification,volume_per_car,change_interval,checked\n");
        file_put_contents("{$dir}/accessories.csv", $head);

        try {
            $report = app(PartsImporter::class)->run($dir, true);
        } finally {
            array_map('unlink', glob("{$dir}/*.csv"));
            rmdir($dir);
        }

        $this->assertSame([1, 1], [$report['new'], count($report['errors'])]);
        $this->assertSame(['Body › Roof panel'], $report['new_kinds']);
        $this->assertSame('Roof panel', Part::query()->sole()->kind->name_en);
    }

    public function test_the_command_dry_runs_by_default_and_fails_when_rows_were_refused(): void
    {
        $this->artisan('as:import-parts', ['dir' => self::DIR])->assertExitCode(1);
        $this->assertSame(0, Part::query()->count());
        $this->artisan('as:import-parts', ['dir' => sys_get_temp_dir().'/no-such-folder'])->assertExitCode(1);
    }

    public function test_a_missing_file_is_refused(): void
    {
        $this->expectException(ValidationException::class);
        app(PartsImporter::class)->run(sys_get_temp_dir().'/no-such-folder', false);
    }
}
