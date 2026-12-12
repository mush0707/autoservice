<?php

namespace App\Http\Requests\Warehouse;

use App\Warehouse\Import\PartsImporter;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

/**
 * Scenario C7 (B-IMPORT-2, -3, -5; AS-017): the dry run takes the person's files — one `.csv` per kind, at least one —
 * and checks each before the importer reads it: its type, its size, that it holds text in UTF-8, its header row (the
 * importer's columns) and a row under it. Each refusal stands on its kind, saying what to do (G-UX-05, B-FILE-3).
 * The apply takes no file: only the dry run's `token`, so it runs on exactly the files that were checked (B-IMPORT-5).
 */
final class ImportRequest extends WarehouseRequest
{
    /** The kinds the window offers => the importer's file each one is (`PartsImporter::FILES`). */
    public const KINDS = ['parts' => 'parts.csv', 'materials' => 'materials.csv', 'accessories' => 'accessories.csv'];

    /** 5 MB a file (the ticket); the PHP server's `upload_max_filesize` must allow it. */
    public const FILE_KB = 5120;

    public function rules(): array
    {
        if ($this->boolean('apply')) {
            return [
                'apply' => ['required', 'boolean'],
                'token' => ['required', 'uuid'],
                ...array_fill_keys(array_keys(self::KINDS), ['prohibited']),
            ];
        }
        $others = fn (string $kind) => implode(',', array_diff(array_keys(self::KINDS), [$kind]));

        return [
            'apply' => ['required', 'boolean'],
            ...collect(self::KINDS)->mapWithKeys(fn ($file, $kind) => [$kind => [
                'nullable', 'required_without_all:'.$others($kind), 'file', 'max:'.self::FILE_KB, 'extensions:csv',
            ]])->all(),
        ];
    }

    public function messages(): array
    {
        $w = fn (string $key) => __('app.warehouse.'.$key);

        return [
            ...parent::messages(),
            'required_without_all' => $w('import_one_file'),
            'file' => $w('import_type'), 'extensions' => $w('import_type'),
            // a file's size: by its field, as a size rule's message is looked up by field first; the limit in MB
            ...collect(self::KINDS)->mapWithKeys(fn ($file, $kind) => [
                "{$kind}.max" => __('app.warehouse.import_big', ['mb' => self::FILE_KB / 1024]),
                // PHP refused the file before Laravel saw it: the server's real limit, never a promise it does not keep
                "{$kind}.uploaded" => __('app.warehouse.import_uploaded', ['mb' => self::limitMb()]),
            ])->all(),
            'uuid' => $w('import_gone'), 'prohibited' => $w('import_gone'),
        ];
    }

    /** The largest file the server takes, in MB: the ticket's 5 MB or PHP's `upload_max_filesize` when it is lower. */
    public static function limitMb(): float
    {
        return round(min(self::FILE_KB * 1024, UploadedFile::getMaxFilesize()) / 1024 / 1024, 1);
    }

    public function attributes(): array
    {
        return [...parent::attributes(), ...(array) __('app.warehouse.import_kinds')];
    }

    /** The file's text, once its type and size passed: what the importer would refuse as a whole is refused here, on its kind. */
    public function after(): array
    {
        return [function (Validator $validator) {
            foreach (array_keys(self::KINDS) as $kind) {
                $file = $this->file($kind);
                if ($file instanceof UploadedFile && ! $validator->errors()->has($kind) && ($problem = self::problem($file)) !== null) {
                    $validator->errors()->add($kind, __('app.warehouse.'.$problem[0], [
                        'attribute' => __('app.warehouse.import_kinds.'.$kind), ...$problem[1],
                    ]));
                }
            }
        }];
    }

    /** @return array{0: string, 1: array<string, string>}|null the refusal's key and its values, or null when the file reads */
    private static function problem(UploadedFile $file): ?array
    {
        $text = (string) file_get_contents($file->getRealPath());
        if (trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $text)) === '') {
            return ['import_empty', []];
        }
        // not UTF-8 — or Excel's plain «CSV», which has no code page for Armenian and writes «?» for every letter
        if (! mb_check_encoding($text, 'UTF-8') || (str_contains($text, '???') && ! preg_match('/\p{Armenian}/u', $text))) {
            return ['import_utf8', []];
        }
        $separator = PartsImporter::separator($file->getRealPath());
        $handle = fopen($file->getRealPath(), 'r');
        $header = PartsImporter::header(fgetcsv($handle, separator: $separator, escape: ''));
        $hasRow = false;
        while (($values = fgetcsv($handle, separator: $separator, escape: '')) !== false) {
            if ($values !== [null]) {
                $hasRow = true;
                break;
            }
        }
        fclose($handle);
        $missing = array_values(array_diff(PartsImporter::COLUMNS, $header));
        if ($missing !== []) {
            return ['import_columns', ['columns' => implode(', ', $missing)]];
        }

        return $hasRow ? null : ['import_no_rows', []];
    }

    /** @return array<string, UploadedFile> kind => its file, of the files sent */
    public function uploads(): array
    {
        $files = [];
        foreach (array_keys(self::KINDS) as $kind) {
            if (($file = $this->file($kind)) instanceof UploadedFile) {
                $files[$kind] = $file;
            }
        }

        return $files;
    }
}
