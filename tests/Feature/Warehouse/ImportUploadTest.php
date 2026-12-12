<?php

namespace Tests\Feature\Warehouse;

use App\Models\Part;
use App\Models\User;
use App\Warehouse\Import\PartsImporter;
use App\Warehouse\Import\Samples;
use Database\Seeders\PartsLibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use Tests\Warehouse\Http;

/**
 * The import window's files (AS-017, B-IMPORT-2, -5, -9): the person's .csv per kind, each refused on its kind in words
 * to act on; the dry run keeps them under its token, the apply runs them and deletes them, leaving deletes them; the
 * sample per kind is the importer's header and two rows that check as new.
 */
final class ImportUploadTest extends TestCase
{
    use Http, RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
        Storage::fake('local');
        $this->actingAs($this->me = $this->admin());
    }

    private function csv(string $text, string $name = 'parts.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $text);
    }

    private function sample(string $kind): UploadedFile
    {
        return $this->csv(Samples::csv($kind), "{$kind}-sample.csv");
    }

    /** @param array<string, mixed> $data */
    private function check(array $data): TestResponse
    {
        return $this->from('/warehouse/parts')->post('/warehouse/import', ['apply' => false, ...$data]);
    }

    public function test_each_sample_is_the_importer_s_header_and_two_rows_never_byd(): void
    {
        foreach (['parts', 'materials', 'accessories'] as $kind) {
            $response = $this->get("/warehouse/import/sample/{$kind}")->assertOk()
                ->assertHeader('Content-Disposition', "attachment; filename=\"{$kind}-sample.csv\"");
            $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
            $text = $response->getContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $text, 'Excel opens it as UTF-8');
            $lines = array_map(fn ($l) => str_getcsv($l, escape: ''), array_values(array_filter(explode("\r\n", substr($text, 3)))));
            $this->assertSame(PartsImporter::COLUMNS, $lines[0]);
            $this->assertCount(3, $lines);
            $this->assertStringNotContainsStringIgnoringCase('BYD', $text);
        }
        $this->get('/warehouse/import/sample/tyres')->assertNotFound();
    }

    public function test_the_samples_uploaded_back_check_as_new_rows_and_apply(): void
    {
        $this->seed(PartsLibrarySeeder::class);
        $files = ['parts' => $this->sample('parts'), 'materials' => $this->sample('materials'), 'accessories' => $this->sample('accessories')];

        $this->check($files)->assertSessionHasNoErrors()->assertRedirect('/warehouse/parts')
            ->assertSessionHas('flash.report', fn ($r) => $r['new'] === 6 && $r['errors'] === [] && $r['unmatched_models'] === []
                && $r['new_kinds'] === [] && $r['files'] === ['parts.csv' => 2, 'materials.csv' => 2, 'accessories.csv' => 2]);
        $this->assertSame(0, Part::query()->count());
        $token = session('flash.report.token');
        $this->assertCount(3, Storage::disk('local')->allFiles('imports'));

        $this->post('/warehouse/import', ['apply' => true, 'token' => $token])->assertSessionHasNoErrors()
            ->assertSessionHas('flash.report', fn ($r) => $r['new'] === 6 && $r['token'] === null);
        $this->assertSame(6, Part::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('imports'));
        // the token is spent: a second apply asks for a new check (B-IMPORT-5)
        $this->post('/warehouse/import', ['apply' => true, 'token' => $token])
            ->assertSessionHasErrors(['apply' => 'Ստուգված ֆայլերն այլևս չկան։ Ընտրեք դրանք և ստուգեք կրկին։']);
    }

    public function test_one_file_is_enough_and_only_it_is_read(): void
    {
        $this->seed(PartsLibrarySeeder::class);

        $this->check(['materials' => $this->sample('materials')])->assertSessionHasNoErrors()
            ->assertSessionHas('flash.report.files', ['materials.csv' => 2])->assertSessionHas('flash.report.new', 2);
    }

    public function test_each_refusal_stands_on_its_kind_and_says_what_to_do(): void
    {
        $header = implode(',', PartsImporter::COLUMNS);
        $this->check(['parts' => UploadedFile::fake()->createWithContent('parts.txt', "{$header}\nx")])
            ->assertSessionHasErrors(['parts' => '«Պահեստամասեր»՝ ընտրեք .csv ֆայլ։ Excel-ում՝ «Պահպանել որպես» → «CSV UTF-8»։']);
        $this->check(['materials' => $this->csv('')])
            ->assertSessionHasErrors(['materials' => '«Նյութեր»՝ ֆայլը դատարկ է։ Ներբեռնեք նմուշը և լրացրեք այն։']);
        $this->check(['accessories' => $this->csv("model,kind,name_hy\nNevo A07,floor mats,Գորգեր")])
            ->assertSessionHasErrors(['accessories' => '«Աքսեսուարներ»՝ առաջին տողում չկան սյունակները՝ section, name_en, oem_code, other_codes, image_url։ Համեմատեք նմուշի հետ։']);
        $this->check(['parts' => $this->csv("{$header}\r\n")])
            ->assertSessionHasErrors(['parts' => '«Պահեստամասեր»՝ ֆայլում միայն վերնագրերի տողն է։ Ավելացրեք տողեր դրա տակ։']);
        $this->check(['parts' => $this->csv("{$header}\nChangan Eado,Brakes,pads,Pads,\xC1\xF0\xE5\xEA,X1,,")])
            ->assertSessionHasErrors(['parts' => '«Պահեստամասեր»՝ ֆայլը UTF-8 չէ, հայերենը չի կարդացվի։ Excel-ում պահպանեք որպես «CSV UTF-8»։']);
        $this->check(['parts' => UploadedFile::fake()->create('parts.csv', 5121, 'text/csv')])
            ->assertSessionHasErrors(['parts' => '«Պահեստամասեր»՝ ֆայլը մեծ է, առավելագույնը 5120 ԿԲ (5 ՄԲ)։ Բաժանեք այն մի քանի ֆայլի։']);
        // a refusal of one kind does not hide the others' (each on its field)
        $this->check(['parts' => $this->csv(''), 'materials' => $this->csv('')])->assertSessionHasErrors(['parts', 'materials']);
        $this->assertSame([], Storage::disk('local')->allFiles('imports'));
    }

    public function test_the_header_may_carry_excel_s_byte_order_mark_and_more_columns(): void
    {
        $this->seed(PartsLibrarySeeder::class);
        $text = "\xEF\xBB\xBFyears,".implode(',', PartsImporter::COLUMNS).",checked\r\n"
            ."2024,Deepal S07,Brakes,front brake pads,Front pads,Առջևի կոճղակներ,C385F280101-0900,,,yes\r\n";

        $this->check(['parts' => $this->csv($text)])->assertSessionHasNoErrors()->assertSessionHas('flash.report.new', 1);
    }

    public function test_the_apply_takes_no_file_and_only_the_person_s_own_token(): void
    {
        $this->seed(PartsLibrarySeeder::class);
        $this->check(['parts' => $this->sample('parts')]);
        $token = session('flash.report.token');

        $this->post('/warehouse/import', ['apply' => true, 'token' => $token, 'parts' => $this->sample('parts')])->assertSessionHasErrors('parts');
        $this->post('/warehouse/import', ['apply' => true])->assertSessionHasErrors('token');
        $this->post('/warehouse/import', ['apply' => true, 'token' => '../1'])->assertSessionHasErrors('token');
        $this->actingAs($this->personWith(['warehouse.parts.import']))
            ->post('/warehouse/import', ['apply' => true, 'token' => $token])->assertSessionHasErrors('apply');
        $this->assertSame(0, Part::query()->count());
    }

    public function test_a_new_check_drops_the_earlier_files_and_leaving_drops_the_last(): void
    {
        $this->seed(PartsLibrarySeeder::class);
        $this->check(['parts' => $this->sample('parts')]);
        $first = session('flash.report.token');
        $this->check(['materials' => $this->sample('materials')]);
        $second = session('flash.report.token');

        $this->assertNotSame($first, $second);
        $this->assertSame(["imports/{$this->me->id}/{$second}/materials.csv"], Storage::disk('local')->allFiles('imports'));
        $this->post('/warehouse/import', ['apply' => true, 'token' => $first])->assertSessionHasErrors('apply');

        $this->from('/warehouse/parts')->delete("/warehouse/import/{$second}")->assertRedirect('/warehouse/parts');
        $this->assertSame([], Storage::disk('local')->allFiles('imports'));
        $this->delete('/warehouse/import/not-a-token')->assertNotFound();
    }

    public function test_the_three_routes_refuse_a_person_without_the_import_and_a_guest(): void
    {
        $this->actingAs($this->personWith(['warehouse.parts.manage']));
        $this->get('/warehouse/import/sample/parts')->assertForbidden();
        $this->post('/warehouse/import', ['apply' => false, 'parts' => $this->sample('parts')])->assertForbidden();
        $this->delete('/warehouse/import/9b2f8a52-3c1d-4e5f-8a6b-7c8d9e0f1a2b')->assertForbidden();
        $this->assertSame([], Storage::disk('local')->allFiles('imports'));

        auth()->logout();
        $this->get('/warehouse/import/sample/parts')->assertRedirect('/login');
    }
}
