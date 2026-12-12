<?php

namespace App\Services;

use App\Models\Part;
use App\Orders\OrderService;
use App\Warehouse\Quantity;
use App\Warehouse\Stock\Place;
use App\Warehouse\Stock\StockService;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * The demo data (AS-026, D-AS-53; B-DEMO-1…8): the rows the demo seeders write are recorded in `demo_rows` when written
 * (`record`), counted for the header's button (`counts`) and removed by the admin in one transaction (`purge`).
 *
 * What is demo: every recorded row, and every row that belongs to one of them as its part (an order's lines, history and
 * files; an invoice's rows and their damaged; a client's phones; a car's owner changes; a work order's history, works and
 * part requests with their reservations; a sale's lines; a return's lines) — also when made later by a person (B-DEMO-3).
 * A document made later that only points at a demo row (a sale to a demo client, an order of a demo supplier, a work order
 * of a demo car) is real: it stops the purge and is named (B-DEMO-4). Never touched: the accounts, roles, the warehouse's
 * places, the parts library, makes and models, the services library, the orders' scenario (B-DEMO-2).
 *
 * The stock is a shared counter (one row per part and place), so it is never recorded: what the demo's documents put in
 * (a received demo invoice's good rows, a demo return) and took out (a demo sale, a demo write-off from a shelf) is taken
 * back from the part's places, the unplaced row first; a place brought to 0 is removed (B-STOCK-10, B-DEMO-5).
 */
final class DemoDataService
{
    /**
     * The tables the demo writes, in the order the purge deletes them (children before parents).
     */
    public const TABLES = [
        'sale_return_lines', 'sale_returns', 'write_offs', 'sale_lines', 'sales',
        'stock_reservations', 'work_order_parts', 'work_order_works', 'work_order_status_changes', 'work_orders',
        'damaged_items', 'invoice_lines', 'invoices', 'order_files', 'order_status_changes', 'order_lines', 'orders', 'suppliers',
        'car_owner_changes', 'cars', 'client_phones', 'clients',
    ];

    /** The kinds the confirm names with their counts (B-DEMO-6), in the order it lists them. */
    public const KINDS = ['suppliers', 'orders', 'invoices', 'clients', 'cars', 'work_orders', 'sales', 'sale_returns', 'write_offs'];

    /**
     * Every foreign key between the demo's tables: [child table, column, parent table, owned]. An owned child is a part of
     * its parent and goes with it (B-DEMO-3); any other child of a demo row that is not demo itself stops the purge (B-DEMO-4).
     */
    public const LINKS = [
        ['order_lines', 'order_id', 'orders', true],
        ['order_status_changes', 'order_id', 'orders', true],
        ['order_files', 'order_id', 'orders', true],
        ['invoice_lines', 'invoice_id', 'invoices', true],
        ['damaged_items', 'invoice_line_id', 'invoice_lines', true],
        ['client_phones', 'client_id', 'clients', true],
        ['car_owner_changes', 'car_id', 'cars', true],
        ['work_order_status_changes', 'work_order_id', 'work_orders', true],
        ['work_order_works', 'work_order_id', 'work_orders', true],
        ['work_order_parts', 'work_order_id', 'work_orders', true],
        ['stock_reservations', 'work_order_part_id', 'work_order_parts', true],
        ['sale_lines', 'sale_id', 'sales', true],
        ['sale_return_lines', 'sale_return_id', 'sale_returns', true],
        ['order_lines', 'carried_to_line_id', 'order_lines', false],
        ['orders', 'supplier_id', 'suppliers', false],
        ['invoices', 'supplier_id', 'suppliers', false],
        ['invoice_lines', 'order_id', 'orders', false],
        ['invoice_lines', 'order_line_id', 'order_lines', false],
        ['write_offs', 'damaged_item_id', 'damaged_items', false],
        ['cars', 'client_id', 'clients', false],
        ['car_owner_changes', 'from_client_id', 'clients', false],
        ['car_owner_changes', 'to_client_id', 'clients', false],
        ['work_orders', 'client_id', 'clients', false],
        ['work_orders', 'car_id', 'cars', false],
        ['work_order_parts', 'order_line_id', 'order_lines', false],
        ['sales', 'work_order_id', 'work_orders', false],
        ['sales', 'client_id', 'clients', false],
        ['sale_returns', 'sale_id', 'sales', false],
        ['sale_returns', 'client_id', 'clients', false],
        ['sale_return_lines', 'sale_line_id', 'sale_lines', false],
        ['sale_return_lines', 'write_off_id', 'write_offs', false],
    ];

    /** How many real rows a refusal names before «and N more» (B-DEMO-4). */
    private const NAMED = 3;

    public function __construct(private StockService $stock) {}

    /**
     * Runs a demo seeder's `$make` in one transaction and records every row it wrote in the demo's tables (B-DEMO-1): the
     * rows above each table's highest id before it ran. The demo's tables are locked against other writers for the run
     * (they wait), so a real row made meanwhile — the launcher's retry runs beside a working app — is never taken for demo.
     */
    public function record(Closure $make): void
    {
        DB::transaction(function () use ($make) {
            DB::statement('LOCK TABLE '.implode(', ', self::TABLES).' IN SHARE ROW EXCLUSIVE MODE');
            $before = [];
            foreach (self::TABLES as $table) {
                $before[$table] = (int) DB::table($table)->max('id');
            }
            $make();
            foreach (self::TABLES as $table) {
                DB::statement(
                    'INSERT INTO demo_rows (table_name, row_id, created_at) SELECT ?, id, now() FROM '.$table.' WHERE id > ? ON CONFLICT (table_name, row_id) DO NOTHING',
                    [$table, $before[$table]],
                );
            }
        });
    }

    /**
     * The recorded rows that still exist, per kind the confirm names — only the kinds above 0; empty when no demo is left
     * (the header's button is then gone, B-DEMO-6).
     *
     * @return array<string, int>
     */
    public static function counts(): array
    {
        $parts = [];
        $bindings = [];
        foreach (self::KINDS as $kind) {
            $parts[] = "SELECT ? AS kind, count(*) AS n FROM demo_rows d JOIN {$kind} t ON t.id = d.row_id WHERE d.table_name = ?";
            array_push($bindings, $kind, $kind);
        }
        $out = [];
        foreach (DB::select(implode(' UNION ALL ', $parts), $bindings) as $row) {
            if ((int) $row->n > 0) {
                $out[$row->kind] = (int) $row->n;
            }
        }

        return array_replace(array_intersect_key(array_flip(self::KINDS), $out), $out);
    }

    /** Whether any recorded row is left (the route's «nothing to remove», B-DEMO-7). */
    public static function any(): bool
    {
        return DB::table('demo_rows')->exists();
    }

    /**
     * Removes the demo (B-DEMO-3…5): in one transaction, every demo row locked, the real rows that point at one refused
     * on `demo` with their names (nothing deleted), the demo's stock taken back, the rows deleted children first, the
     * registry emptied; the demo's files are removed after the commit.
     *
     * @return array<string, int> what went, per kind (the toast's counts)
     *
     * @throws ValidationException on `demo` when a real row depends on a demo row, or the demo's stock is no longer there
     */
    public function purge(): array
    {
        $files = [];
        $counts = DB::transaction(function () use (&$files) {
            // one purge at a time: a second press waits, then finds nothing left
            DB::statement('LOCK TABLE demo_rows IN EXCLUSIVE MODE');
            $ids = $this->demoSet();
            $this->refuseReal($ids);
            $this->refuseLostStock($ids);

            $counts = [];
            foreach (self::KINDS as $kind) {
                if (($n = count($ids[$kind])) > 0) {
                    $counts[$kind] = $n;
                }
            }
            $files = [
                ...DB::table('invoices')->whereIn('id', $ids['invoices'])->pluck('file_path')->all(),
                ...DB::table('order_files')->whereIn('id', $ids['order_files'])->pluck('path')->all(),
            ];
            $deltas = $this->stockDeltas($ids);
            foreach (self::TABLES as $table) {
                if ($ids[$table] !== []) {
                    if ($table === 'order_lines') {
                        // a demo line carried into another demo line: the link first, so the rows go in any order
                        DB::table('order_lines')->whereIn('id', $ids[$table])->update(['carried_to_line_id' => null]);
                    }
                    foreach (array_chunk($ids[$table], 1000) as $chunk) {
                        DB::table($table)->whereIn('id', $chunk)->delete();
                    }
                }
            }
            $this->takeBack($deltas);
            DB::table('demo_rows')->delete();

            return $counts;
        });
        foreach (array_filter($files) as $path) {
            Storage::disk(OrderService::DISK)->delete($path);
        }

        return $counts;
    }

    /**
     * The demo's rows, locked: the recorded ones that exist, then the owned children of every demo row, to the end.
     *
     * @return array<string, list<int>> by table, every table of TABLES present
     */
    private function demoSet(): array
    {
        $ids = [];
        // locked parents first, as the services lock them (a work order, then its lines), so an edit never deadlocks with it
        foreach (array_reverse(self::TABLES) as $table) {
            $ids[$table] = DB::table($table)->whereIn('id', DB::table('demo_rows')->where('table_name', $table)->select('row_id'))
                ->orderBy('id')->lockForUpdate()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }
        do {
            $grew = false;
            foreach (self::LINKS as [$child, $column, $parent, $owned]) {
                if (! $owned || $ids[$parent] === []) {
                    continue;
                }
                $more = DB::table($child)->whereIn($column, $ids[$parent])->whereNotIn('id', $ids[$child] ?: [0])
                    ->orderBy('id')->lockForUpdate()->pluck('id')->map(fn ($id) => (int) $id)->all();
                if ($more !== []) {
                    $ids[$child] = [...$ids[$child], ...$more];
                    $grew = true;
                }
            }
        } while ($grew);

        return $ids;
    }

    /**
     * B-DEMO-4: a real row (not in the demo) that points at a demo row stops the purge; the first ones are named.
     *
     * @param  array<string, list<int>>  $ids
     */
    private function refuseReal(array $ids): void
    {
        $found = [];
        $total = 0;
        foreach (self::LINKS as [$child, $column, $parent]) {
            if ($ids[$parent] === []) {
                continue;
            }
            $q = DB::table($child)->whereIn($column, $ids[$parent])->whereNotIn('id', $ids[$child] ?: [0]);
            $n = (clone $q)->count();
            if ($n === 0) {
                continue;
            }
            $total += $n;
            foreach ($q->orderBy('id')->limit(self::NAMED)->get(['id', $column]) as $row) {
                if (count($found) < self::NAMED) {
                    $found[] = __('app.demo.real_row', ['child' => $this->label($child, (int) $row->id), 'parent' => $this->label($parent, (int) $row->{$column})]);
                }
            }
        }
        if ($total > 0) {
            $more = $total - count($found);
            $words = [...$found, ...($more > 0 ? [__('app.demo.real_more', ['n' => $more])] : []), __('app.demo.nothing_removed')];

            throw ValidationException::withMessages(['demo' => implode(' ', $words)]);
        }
    }

    /**
     * The demo's net quantity per part in thousandths: what its received invoices' good rows and its returns put in, less
     * what its sales and its shelf write-offs took out (B-DEMO-5).
     *
     * @param  array<string, list<int>>  $ids
     * @return array<int, int> part id => thousandths (a negative one: the demo took real stock out — it goes back)
     */
    private function stockDeltas(array $ids): array
    {
        $delta = [];
        $add = function (iterable $rows, int $sign) use (&$delta) {
            foreach ($rows as $r) {
                $delta[(int) $r->part_id] = ($delta[(int) $r->part_id] ?? 0) + $sign * Quantity::toMilli((string) $r->q);
            }
        };
        $none = [0];
        // a received demo invoice's counted rows put their quantity less the damaged in (InvoiceService::receive)
        $add(DB::table('invoice_lines as l')->join('invoices as i', 'i.id', '=', 'l.invoice_id')
            ->whereIn('l.id', $ids['invoice_lines'] ?: $none)->where('i.status', 'received')->where('l.is_ignored', false)
            ->selectRaw('l.part_id, l.quantity - coalesce((SELECT sum(d.quantity) FROM damaged_items d WHERE d.invoice_line_id = l.id), 0) AS q')->get(), 1);
        $add(DB::table('sale_lines')->whereIn('id', $ids['sale_lines'] ?: $none)->get(['part_id', 'quantity as q']), -1);
        // a returned part goes back to the stock unless it was written off at once (ReturnService)
        $add(DB::table('sale_return_lines')->whereIn('id', $ids['sale_return_lines'] ?: $none)->whereNull('write_off_id')->get(['part_id', 'quantity as q']), 1);
        // a write-off from a shelf took stock out; a damaged item's or a broken return's never lay in it
        $add(DB::table('write_offs as w')->whereIn('w.id', $ids['write_offs'] ?: $none)->whereNull('w.damaged_item_id')
            ->whereNotExists(fn ($q) => $q->from('sale_return_lines as r')->whereColumn('r.write_off_id', 'w.id'))
            ->get(['w.part_id', 'w.quantity as q']), -1);

        return array_filter($delta, fn (int $m) => $m !== 0);
    }

    /**
     * B-DEMO-5: the demo's stock that is no longer free in the warehouse (sold, written off or held for a real work order)
     * stops the purge, named by its part — before anything is deleted.
     *
     * @param  array<string, list<int>>  $ids
     */
    private function refuseLostStock(array $ids): void
    {
        foreach ($this->stockDeltas($ids) as $partId => $milli) {
            if ($milli <= 0) {
                continue;
            }
            $free = array_sum(array_column($this->freeRows($partId, $ids['stock_reservations']), 'free'));
            if ($free < $milli) {
                $part = Part::query()->findOrFail($partId);
                throw ValidationException::withMessages(['demo' => __('app.demo.stock_gone', [
                    'part' => $part->name_hy, 'code' => $part->oem_code ?? '—', 'want' => Quantity::human($milli),
                    'free' => Quantity::human(max(0, $free)), 'unit' => __('app.units.'.$part->unit),
                ]).' '.__('app.demo.stock_hint')]);
            }
        }
    }

    /**
     * The part's places, locked, the unplaced row first, each with its free quantity — what is held by a reservation that
     * is not the demo's own (`$demoHolds`, removed with it) stays.
     *
     * @param  list<int>  $demoHolds
     * @return list<array{id: int, quantity: int, free: int}>
     */
    private function freeRows(int $partId, array $demoHolds): array
    {
        $rows = DB::table('stock')->where('part_id', $partId)->orderBy('id')->lockForUpdate()->get(['id', 'quantity', 'cell_id', 'place_description_id']);
        $held = DB::table('stock_reservations')->whereIn('stock_id', $rows->pluck('id')->all() ?: [0])->whereNotIn('id', $demoHolds ?: [0])
            ->groupBy('stock_id')->selectRaw('stock_id, sum(quantity) AS held')->pluck('held', 'stock_id');
        $out = [];
        foreach ($rows->sortBy(fn ($r) => [$r->cell_id === null && $r->place_description_id === null ? 0 : 1, $r->id]) as $r) {
            $have = Quantity::toMilli((string) $r->quantity);
            $out[] = ['id' => (int) $r->id, 'quantity' => $have, 'free' => $have - Quantity::toMilli((string) ($held[$r->id] ?? '0'))];
        }

        return $out;
    }

    /**
     * Takes the demo's stock back (B-DEMO-5): from the part's free quantities, the unplaced row first; a row brought to 0
     * is removed (B-STOCK-10). What the demo took out of real stock goes back with no place. Runs after the demo's
     * reservations were deleted, inside the purge's transaction (refuseLostStock() checked the quantities under lock).
     *
     * @param  array<int, int>  $deltas
     */
    private function takeBack(array $deltas): void
    {
        foreach ($deltas as $partId => $milli) {
            if ($milli < 0) {
                $this->stock->put(Part::query()->findOrFail($partId), Place::none(), -$milli);

                continue;
            }
            foreach ($this->freeRows($partId, []) as $row) {
                if ($milli === 0) {
                    break;
                }
                $take = min($milli, $row['free']);
                if ($take <= 0) {
                    continue;
                }
                $left = $row['quantity'] - $take;
                $left === 0
                    ? DB::table('stock')->where('id', $row['id'])->delete()
                    : DB::table('stock')->where('id', $row['id'])->update(['quantity' => Quantity::format($left), 'updated_at' => now()]);
                $milli -= $take;
            }
        }
    }

    /** A row's name in a refusal: its kind and its number or name («վաճառք S-0007», «հաճախորդ «Տիգրան»»). */
    private function label(string $table, int $id): string
    {
        [$kind, $name] = match ($table) {
            'suppliers', 'clients' => [$table, DB::table($table)->where('id', $id)->value('name')],
            'orders', 'invoices', 'work_orders', 'sales', 'sale_returns' => [$table, DB::table($table)->where('id', $id)->value('number')],
            'cars' => ['cars', DB::table('cars')->where('id', $id)->value('plate') ?? DB::table('cars')->where('id', $id)->value('vin') ?? '#'.$id],
            'order_lines' => ['orders', DB::table('orders')->where('id', DB::table('order_lines')->where('id', $id)->value('order_id'))->value('number')],
            'invoice_lines', 'damaged_items' => ['invoices', DB::table('invoices')->where('id', DB::table('invoice_lines')->where('id', $table === 'damaged_items'
                ? DB::table('damaged_items')->where('id', $id)->value('invoice_line_id') : $id)->value('invoice_id'))->value('number')],
            'work_order_parts' => ['work_orders', DB::table('work_orders')->where('id', DB::table('work_order_parts')->where('id', $id)->value('work_order_id'))->value('number')],
            'car_owner_changes' => ['cars', DB::table('cars')->where('id', DB::table('car_owner_changes')->where('id', $id)->value('car_id'))->value('plate') ?? '#'.$id],
            'sale_lines' => ['sales', DB::table('sales')->where('id', DB::table('sale_lines')->where('id', $id)->value('sale_id'))->value('number')],
            'sale_return_lines' => ['sale_returns', DB::table('sale_returns')->where('id', DB::table('sale_return_lines')->where('id', $id)->value('sale_return_id'))->value('number')],
            default => [$table, '#'.$id],
        };

        return __('app.demo.kinds.'.$kind, ['name' => (string) $name]);
    }
}
