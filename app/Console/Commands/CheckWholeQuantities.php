<?php

namespace App\Console\Commands;

use App\Models\Part;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * D-AS-16: no quantity of a part counted in whole units («հատ», «հավաքածու») holds a fraction — in stock, an order's
 * line (ordered and confirmed), an invoice's row, the damaged, the minimum. Reads only; a fraction found is a failure
 * (the ticket's STOP: stored data is never rounded by code).
 */
#[Signature('as:check-whole')]
#[Description('Check that no quantity of a part in «հատ» / «հավաքածու» holds a fraction (reads only)')]
final class CheckWholeQuantities extends Command
{
    public function handle(): int
    {
        $found = self::fractions();
        $this->table(['table.column', 'rows with a fraction'], collect($found)->map(fn ($n, $k) => [$k, $n])->values()->all());
        $total = array_sum($found);
        if ($total > 0) {
            $this->error("{$total} quantities in ".implode(', ', Part::WHOLE_UNITS).' hold a fraction — nothing changed; ask the owner (D-AS-16).');

            return self::FAILURE;
        }
        $this->info('No fraction in '.implode(', ', Part::WHOLE_UNITS).'.');

        return self::SUCCESS;
    }

    /** @return array<string, int> «table.column» => the rows of whole-unit parts whose value has a fraction */
    public static function fractions(): array
    {
        $out = [];
        foreach (Part::QUANTITY_COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                $out["{$table}.{$column}"] = Part::quantityRows($table)->join('parts', 'parts.id', '=', "{$table}.part_id")
                    ->whereIn('parts.unit', Part::WHOLE_UNITS)->whereRaw("{$table}.{$column} <> trunc({$table}.{$column})")->count();
            }
        }
        $out['parts.min_stock'] = DB::table('parts')->whereIn('unit', Part::WHOLE_UNITS)->whereRaw('min_stock <> trunc(min_stock)')->count();

        return $out;
    }
}
