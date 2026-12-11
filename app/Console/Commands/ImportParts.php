<?php

namespace App\Console\Commands;

use App\Warehouse\Import\PartsImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/** Scenario C7 from the command line: a dry run by default, `--apply` writes. */
#[Signature('as:import-parts {dir? : the folder of parts.csv, materials.csv, accessories.csv (default: config warehouse.import_dir)} {--apply : write the import; without it nothing is written}')]
#[Description('Import TR-693\'s parts, materials and accessories into the warehouse\'s library (a dry run unless --apply)')]
final class ImportParts extends Command
{
    public function handle(PartsImporter $importer): int
    {
        $dir = rtrim((string) ($this->argument('dir') ?? config('warehouse.import_dir')), '/');
        try {
            $report = $importer->run($dir, (bool) $this->option('apply'));
        } catch (ValidationException $e) {
            $this->error(collect($e->errors())->flatten()->implode(' '));

            return self::FAILURE;
        }

        $this->line(($report['apply'] ? 'Applied' : 'Dry run — nothing written').": {$dir}");
        $this->table(['file', 'rows'], collect($report['files'])->map(fn ($n, $f) => [$f, $n])->values()->all());
        $this->table(['new', 'updated', 'unchanged', 'errors'], [[$report['new'], $report['updated'], $report['unchanged'], count($report['errors'])]]);
        if ($report['unmatched_models'] !== []) {
            $this->warn('Models not matched to the seeded ones (rows came in without the model):');
            $this->table(['model', 'rows'], collect($report['unmatched_models'])->map(fn ($n, $m) => [$m, $n])->values()->all());
        }
        if ($report['new_kinds'] !== []) {
            $this->warn('New kinds (name them in Armenian): '.implode('; ', $report['new_kinds']));
        }
        foreach ($report['errors'] as $error) {
            $this->error("{$error['file']}:{$error['line']} — {$error['reason']}");
        }
        if (! $report['apply']) {
            $this->info('Run again with --apply to write it.');
        }

        // A partial import (a row or a file refused) is not a success for a script that runs this.
        return $report['errors'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
