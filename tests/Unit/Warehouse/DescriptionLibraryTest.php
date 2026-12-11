<?php

namespace Tests\Unit\Warehouse;

use App\Models\PlaceDescription;
use App\Warehouse\Places\DescriptionLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Tests\Warehouse\Builds;

/** The places outside a cell (scenarios B1–B3): normalised text, the used count, the autocomplete, rename and delete. */
final class DescriptionLibraryTest extends TestCase
{
    use Builds, RefreshDatabase;

    private function library(): DescriptionLibrary
    {
        return app(DescriptionLibrary::class);
    }

    public function test_the_same_text_with_other_case_and_spaces_is_the_existing_place(): void
    {
        $first = $this->library()->findOrCreate($this->warehouse(), '  Պահեստի բակ,   ծածկի տակ ');
        $again = $this->library()->findOrCreate($this->warehouse(), 'ՊԱՀԵՍՏԻ  ԲԱԿ, ծածկի տակ');

        $this->assertSame($first->id, $again->id);
        $this->assertSame('Պահեստի բակ, ծածկի տակ', $first->text);
        $this->assertSame(1, PlaceDescription::query()->count());
    }

    public function test_the_autocomplete_offers_prefix_matches_first_then_the_most_used(): void
    {
        $this->description('Մարտկոցների սենյակ', 1);
        $this->description('Անիվների դարակ, պատի մոտ', 9);
        $this->description('Պահեստի բակ, ծածկի տակ', 5);
        $this->description('Բակ, դարպասի մոտ', 2);

        $this->assertSame(['Բակ, դարպասի մոտ', 'Պահեստի բակ, ծածկի տակ'], array_column($this->library()->suggest($this->warehouse(), 'բակ'), 'text'));
        $this->assertSame('Անիվների դարակ, պատի մոտ', $this->library()->suggest($this->warehouse(), '')[0]['text']);
        $this->assertSame([], $this->library()->suggest($this->warehouse(), '100%'));
    }

    public function test_the_autocomplete_gives_ten_at_most(): void
    {
        foreach (range(1, 12) as $n) {
            $this->description("Դարակ {$n}", $n);
        }

        $this->assertCount(10, $this->library()->suggest($this->warehouse(), 'դարակ'));
        $this->assertSame('Դարակ 12', $this->library()->suggest($this->warehouse(), 'դարակ')[0]['text']);
    }

    public function test_marking_a_use_raises_the_count(): void
    {
        $d = $this->description('Բակ');
        $this->library()->markUsed($d);
        $this->library()->markUsed($d);

        $this->assertSame(2, $d->fresh()->used_count);
    }

    public function test_the_list_counts_the_parts_lying_at_each(): void
    {
        $yard = $this->description('Բակ', 3);
        $this->description('Սենյակ', 1);
        $this->lay($this->part(), $yard, '1');
        $this->lay($this->part(['name_hy' => 'Զտիչ']), $yard, '2');

        $list = $this->library()->list($this->warehouse());
        $this->assertSame(['Բակ', 'Սենյակ'], array_column($list, 'text'));
        $this->assertSame([2, 0], array_column($list, 'parts'));
    }

    public function test_a_rename_fixes_the_text_unless_another_description_has_it(): void
    {
        $d = $this->description('Պահեսի բակ');
        $this->description('Սենյակ');

        $this->library()->rename($d, 'Պահեստի բակ');
        $this->assertSame('պահեստի բակ', $d->fresh()->text_norm);

        try {
            $this->library()->rename($d, ' սենյակ ');
            $this->fail('Expected a refusal.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('«Սենյակ»', $e->errors()['text'][0]);
        }
    }

    public function test_only_a_description_holding_nothing_is_deleted(): void
    {
        $used = $this->description('Բակ');
        $this->lay($this->part(), $used, '1');
        $free = $this->description('Սենյակ');

        $this->library()->delete($free);
        $this->assertNull($free->fresh());

        $this->expectException(ValidationException::class);
        $this->library()->delete($used);
    }
}
