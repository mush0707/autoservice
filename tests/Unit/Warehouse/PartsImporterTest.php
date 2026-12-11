<?php

namespace Tests\Unit\Warehouse;

use App\Models\Part;
use App\Models\PartKind;
use App\Models\PartPriceChange;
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
        $this->assertSame([10, 1, 0], [$report['new'], $report['updated'], $report['unchanged']]);
        $this->assertSame([['parts.csv', 10], ['parts.csv', 11]], array_map(fn ($e) => [$e['file'], $e['line']], $report['errors']));
        $this->assertSame(['Tesla Model 3' => 1], $report['unmatched_models']);
        $this->assertSame(['Body › Sunroof glass'], $report['new_kinds']);
        $this->assertSame(0, Part::query()->count());
        $this->assertSame($kinds, PartKind::query()->count());
    }

    public function test_the_apply_writes_and_a_second_apply_changes_nothing(): void
    {
        $this->import(true);
        $this->assertSame(10, Part::query()->count());
        // the import sets no price, so it writes no price history (D-AS-8)
        $this->assertSame(0, PartPriceChange::query()->count());

        $again = $this->import(true);
        $this->assertSame([0, 0, 11], [$again['new'], $again['updated'], $again['unchanged']]);
        $this->assertSame(10, Part::query()->count());
        $this->assertSame([], $again['new_kinds']);
    }

    public function test_rows_sharing_a_code_of_one_brand_are_one_part_fitting_both_models(): void
    {
        $this->import(true);
        $pads = Part::query()->where('oem_code', 'SA2E-3501080')->sole();

        $this->assertSame('BYD', $pads->brand);
        $this->assertSame(['Han', 'Seal'], $pads->models()->orderBy('name')->pluck('name')->all());
        $this->assertSame(['SA2E3501080', 'JML1'], $pads->codes()->pluck('code_norm')->all());
        $this->assertSame('https://example.com/pads.jpg', $pads->image_url);
        $this->assertSame('Brake pads', $pads->kind->name_en);
        $this->assertSame('հավաքածու', $pads->unit);
    }

    public function test_rows_without_codes_are_one_part_per_model_and_models_match_without_asides_or_ev(): void
    {
        $this->import(true);

        $this->assertSame(['Seal', 'Yuan Plus'], Part::query()->where('name_en', 'Front bumper')->get()
            ->map(fn (Part $p) => $p->models()->value('name'))->sort()->values()->all());
        $oil = Part::query()->where('name_en', 'Reducer oil')->sole();
        $this->assertSame(['Eado'], $oil->models()->pluck('name')->all());
        $this->assertSame('լ', $oil->unit);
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
            ."BYD Seal,unknown,body,roof panel,Roof,Տանիք,".str_repeat('9', 65).",unknown,unknown,x,\n"
            ."BYD Seal,unknown,body,roof panel,Roof,Տանիք,R-1,unknown,unknown,x,\n");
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
