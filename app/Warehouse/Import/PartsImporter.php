<?php

namespace App\Warehouse\Import;

use App\Models\Part;
use App\Models\PartCode;
use App\Models\PartCodeChange;
use App\Models\PartKind;
use App\Models\PartSection;
use App\Models\VehicleModel;
use App\Warehouse\Library\Catalogue;
use App\Warehouse\Refusal;
use App\Warehouse\Text;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * TR-693's catalogue into the library (scenario C7): `parts.csv`, `materials.csv`, `accessories.csv` of one folder
 * (columns: trennity/analysis/autoservice-parts/README.md). A dry run does the whole import inside a transaction and
 * rolls it back, so its report is exactly what the apply will do. Idempotent: a second apply finds every row unchanged.
 *
 * - The section: `materials.csv` → «Հեղուկներ և նյութեր», `accessories.csv` → «Աքսեսուարներ», `parts.csv` → its column.
 * - The kind: the seeded kind whose `from` lists the CSV's kind (Catalogue); else a new kind of the section, named in the report.
 * - The brand: the make of the matched model (the codes are the makers'); the models matched to the seeded ones without case,
 *   a «(…)» aside and a trailing «EV»; an unmatched model is listed and the row comes in without it.
 * - The same part: a part of the brand already holding one of the row's codes (then the row adds its model and codes);
 *   a row without codes is the same part only for the same brand, kind, name and model.
 * - A new part needs its main code (`oem_code`, D-AS-10): a new row without one is a row error; a part already in the
 *   library is matched as before, and its main code is never changed by the import (K1 does it, with its history).
 */
final class PartsImporter
{
    /** file => the section's English name it goes into (null: the file's own `section` column) */
    public const FILES = ['parts.csv' => null, 'materials.csv' => PartSection::MATERIALS, 'accessories.csv' => PartSection::ACCESSORIES];

    /** The columns a file must have (the header row; more columns are read past): the upload's check and the samples (AS-017). */
    public const COLUMNS = ['model', 'section', 'kind', 'name_en', 'name_hy', 'oem_code', 'other_codes', 'image_url'];

    /** @var array<string, VehicleModel> */
    private array $models = [];

    /** @var array<string, mixed> */
    private array $report;

    /** @var array<string, ?PartSection> lower(name_en) => section, read once a run */
    private array $sections = [];

    /** @var array<string, PartKind> "section_id|lower(name_en)" => kind, read once a run */
    private array $kinds = [];

    /** @var array<string, string> the kinds the current row made: cache key => the report's label */
    private array $rowKinds = [];

    /**
     * @return array{apply: bool, files: array<string, int>, new: int, updated: int, unchanged: int,
     *               errors: list<array{file: string, line: int, reason: string}>, unmatched_models: array<string, int>, new_kinds: list<string>}
     */
    public function run(string $dir, bool $apply): array
    {
        foreach (array_keys(self::FILES) as $file) {
            if (! is_file($dir.'/'.$file)) {
                throw Refusal::on('apply', 'import_missing', ['path' => $dir.'/'.$file]);
            }
        }

        return $this->runFiles($dir, array_keys(self::FILES), $apply);
    }

    /**
     * The files of `$dir` that are there, of `FILES` (AS-017: the person uploads one, two or three of them); the others
     * are not read. Same report as `run`, its `files` naming only the files read.
     *
     * @param  list<string>  $files
     * @return array<string, mixed>
     */
    public function runFiles(string $dir, array $files, bool $apply): array
    {
        $this->sections = $this->kinds = [];
        $this->report = ['apply' => $apply, 'files' => [], 'new' => 0, 'updated' => 0, 'unchanged' => 0, 'errors' => [], 'unmatched_models' => [], 'new_kinds' => []];
        $this->models = VehicleModel::query()->with('make')->get()
            ->mapWithKeys(fn (VehicleModel $m) => [mb_strtolower($m->make->name.' '.$m->name) => $m])->all();

        DB::beginTransaction();
        try {
            foreach (self::FILES as $file => $section) {
                if (in_array($file, $files, true)) {
                    $this->file($dir.'/'.$file, $file, $section);
                }
            }
            $apply ? DB::commit() : DB::rollBack();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        ksort($this->report['unmatched_models']);

        return $this->report;
    }

    private function file(string $path, string $file, ?string $section): void
    {
        $handle = fopen($path, 'r');
        $separator = self::separator($path);
        $header = self::header(fgetcsv($handle, separator: $separator, escape: ''));
        $missing = array_diff(self::COLUMNS, $header ?: []);
        $this->report['files'][$file] = 0;
        if ($missing !== []) {
            $this->report['errors'][] = ['file' => $file, 'line' => 1, 'reason' => 'missing columns: '.implode(', ', $missing)];
            fclose($handle);

            return;
        }
        $line = 1;
        while (($values = fgetcsv($handle, separator: $separator, escape: '')) !== false) {
            $line++;
            if ($values === [null]) {
                continue;
            }
            $this->report['files'][$file]++;
            $row = array_combine($header, array_pad(array_slice($values, 0, count($header)), count($header), ''));
            $this->rowKinds = [];
            try {
                $outcome = DB::transaction(fn () => $this->row($row, $section));
                $this->report[$outcome]++;
            } catch (ImportRowError $e) {
                // The row's savepoint is rolled back: so is a kind it made — forget it, the next row makes it again.
                foreach ($this->rowKinds as $key => $label) {
                    unset($this->kinds[$key]);
                    $this->report['new_kinds'] = array_values(array_diff($this->report['new_kinds'], [$label]));
                }
                $this->report['errors'][] = ['file' => $file, 'line' => $line, 'reason' => $e->getMessage()];
            }
        }
        fclose($handle);
    }

    /**
     * The file's field separator: «;» when its first line has semicolons and no comma (Excel writes so where the decimal
     * point is a comma — Armenian, Russian; AS-017), else «,».
     */
    public static function separator(string $path): string
    {
        $handle = fopen($path, 'r');
        $first = (string) fgets($handle);
        fclose($handle);

        return str_contains($first, ';') && ! str_contains($first, ',') ? ';' : ',';
    }

    /**
     * The header row's names, without the byte-order mark Excel writes at the head of a UTF-8 CSV (and our samples
     * carry, so Excel opens them in UTF-8 — AS-017) and without outer spaces.
     *
     * @param  list<?string>|false  $row
     * @return list<string>
     */
    public static function header(array|false $row): array
    {
        if ($row === false || $row === [null]) {
            return [];
        }
        $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);

        return array_map(fn ($name) => trim((string) $name), $row);
    }

    /** @param array<string, string> $row @return 'new'|'updated'|'unchanged' */
    private function row(array $row, ?string $sectionEn): string
    {
        $value = fn (string $key) => ($v = Text::clean((string) ($row[$key] ?? ''))) === '' || mb_strtolower($v) === 'unknown' ? null : $v;
        $list = fn (string $key) => array_values(array_filter(array_map(
            fn ($c) => ($c = Text::clean($c)) === '' || mb_strtolower($c) === 'unknown' ? null : $c, explode('|', (string) ($row[$key] ?? '')),
        )));

        $sectionEn ??= Catalogue::section((string) $value('section'));
        $section = $sectionEn === null ? null : ($this->sections[mb_strtolower($sectionEn)]
            ??= PartSection::query()->whereRaw('lower(name_en) = ?', [mb_strtolower($sectionEn)])->first());
        if ($section === null) {
            throw new ImportRowError('unknown section «'.$value('section').'» — run the seeder first');
        }
        $kind = $this->kind($section, (string) $value('kind'));
        $nameEn = $value('name_en');
        $nameHy = $value('name_hy') ?? $nameEn;
        if ($nameHy === null) {
            throw new ImportRowError('no name');
        }
        $csvModel = (string) $value('model');
        $model = $this->model($csvModel);
        if ($model === null && $csvModel !== '') {
            $this->report['unmatched_models'][$csvModel] = ($this->report['unmatched_models'][$csvModel] ?? 0) + 1;
        }
        $brand = $model?->make->name ?? (explode(' ', $csvModel)[0] ?: null);

        $oem = $list('oem_code');
        $codes = [];
        foreach ([...array_map(fn ($c) => [$c, 'oem'], $oem), ...array_map(fn ($c) => [$c, 'supplier'], $list('other_codes'))] as [$code, $type]) {
            $norm = Text::code($code);
            if ($norm !== '' && ! isset($codes[$norm])) {
                if (mb_strlen($code) > 64) {
                    throw new ImportRowError("code longer than 64 characters: {$code}");
                }
                $codes[$norm] = ['code' => $code, 'type' => $type];
            }
        }
        $image = $value('image_url');
        $image = $image !== null && filter_var($image, FILTER_VALIDATE_URL) && mb_strlen($image) <= 2048 ? $image : null;

        $part = $this->samePart($brand, $kind, $nameEn ?? $nameHy, $model, array_keys($codes));
        if ($part === null && ($oem === [] || Text::code($oem[0]) === '')) {
            // D-AS-10: a new part has its main code — a row without one is named, never brought in (B-IMPORT-4)
            throw new ImportRowError(__('app.warehouse.import_no_code'));
        }
        if ($part === null) {
            $part = Part::query()->create([
                'kind_id' => $kind->id, 'name_hy' => $nameHy, 'name_en' => $nameEn, 'oem_code' => $oem[0] ?? null, 'brand' => $brand,
                'unit' => Catalogue::unitFor($section->name_en, $kind->name_en) ?? (preg_match('/\b(set|kit)\b/i', (string) $nameEn) ? 'հավաքածու' : 'հատ'),
                'image_url' => $image,
            ]);
            $this->addCodes($part, $codes);
            if ($model !== null) {
                $part->models()->attach($model->id);
            }

            return 'new';
        }

        // a code the part left through K1 stays an old code (found by the history), never one of its codes again
        $old = PartCodeChange::query()->where('part_id', $part->id)->whereNotNull('old_code_norm')->pluck('old_code_norm')->all();
        $changed = $this->addCodes($part, array_diff_key($codes, array_flip($old)));
        if ($model !== null && ! $part->models()->whereKey($model->id)->exists()) {
            $part->models()->attach($model->id);
            $changed = true;
        }
        // the main code is never set here (D-AS-10: K1 changes it with its history); a row's OEM codes join the part's codes
        $part->fill(array_filter(['name_en' => $part->name_en ?? $nameEn, 'image_url' => $part->image_url ?? $image]));
        if ($part->isDirty()) {
            $part->save();
            $changed = true;
        }

        return $changed ? 'updated' : 'unchanged';
    }

    /** @param list<string> $norms */
    private function samePart(?string $brand, PartKind $kind, string $name, ?VehicleModel $model, array $norms): ?Part
    {
        $ofBrand = fn () => Part::query()->whereRaw("lower(coalesce(brand, '')) = ?", [mb_strtolower((string) $brand)]);
        if ($norms !== []) {
            $ids = PartCode::query()->whereIn('code_norm', $norms)->distinct()->pluck('part_id')->all();
            if ($ids === []) {
                // a code the part had before K1 changed it (D-AS-10): the row is still that part, never a duplicate
                $ids = PartCodeChange::query()->whereIn('old_code_norm', $norms)->distinct()->pluck('part_id')->all();
            }
            $holders = $ids === [] ? collect() : $ofBrand()->whereKey($ids)->orderBy('id')->get();
            if ($holders->count() > 1) {
                throw new ImportRowError('its codes belong to several parts: '.$holders->pluck('name_hy')->implode(', '));
            }

            return $holders->first();
        }

        return $ofBrand()->where('kind_id', $kind->id)->doesntHave('codes')
            ->where(fn ($q) => $q->whereRaw('lower(name_en) = ?', [mb_strtolower($name)])->orWhereRaw('lower(name_hy) = ?', [mb_strtolower($name)]))
            ->when($model, fn ($q) => $q->whereHas('models', fn ($m) => $m->whereKey($model->id)), fn ($q) => $q->doesntHave('models'))
            ->orderBy('id')->first();
    }

    /** @param array<string, array{code: string, type: string}> $codes @return bool whether a code was added */
    private function addCodes(Part $part, array $codes): bool
    {
        $have = $part->codes()->pluck('code_norm')->all();
        $added = false;
        foreach ($codes as $norm => $code) {
            if (! in_array((string) $norm, $have, true)) {
                $part->codes()->create(['code' => $code['code'], 'code_norm' => (string) $norm, 'type' => $code['type']]);
                $added = true;
            }
        }

        return $added;
    }

    private function kind(PartSection $section, string $csvKind): PartKind
    {
        $name = Catalogue::kindFor($section->name_en, $csvKind) ?? ucfirst(Text::clean($csvKind));
        if ($name === '') {
            throw new ImportRowError('no kind');
        }
        $key = $section->id.'|'.mb_strtolower($name);
        $kind = $this->kinds[$key] ??= PartKind::query()->where('section_id', $section->id)->whereRaw('lower(name_en) = ?', [mb_strtolower($name)])->first();
        if ($kind === null) {
            $kind = PartKind::query()->create([
                'section_id' => $section->id, 'name_hy' => $name, 'name_en' => $name,
                'sort' => (int) PartKind::query()->where('section_id', $section->id)->max('sort') + 1,
            ]);
            $this->report['new_kinds'][] = $this->rowKinds[$key] = "{$section->name_en} › {$name}";
            $this->kinds[$key] = $kind;
        }

        return $kind;
    }

    private function model(string $csvModel): ?VehicleModel
    {
        $name = mb_strtolower(Text::clean($csvModel));
        $plain = Text::clean((string) preg_replace('/\(.*?\)/u', '', $name));
        foreach ([$name, $plain, (string) preg_replace('/\s+ev$/u', '', $plain)] as $try) {
            if (isset($this->models[$try])) {
                return $this->models[$try];
            }
        }

        return null;
    }
}
