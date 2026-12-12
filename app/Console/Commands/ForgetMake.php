<?php

namespace App\Console\Commands;

use App\Warehouse\Quantity;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * D-AS-28 (B-PARTS-13): a car make forgotten — the make, its models, the parts of that brand and the parts that fit only
 * its models, with every row that hangs on them (codes, code and price history, model links, stock). A dry run unless
 * `--apply`; the apply recomputes the plan inside one transaction with the parts' rows locked. It refuses, deleting
 * nothing, when such a part is on an order's line, an invoice's row or among the damaged (the history keeps its part —
 * B-PARTS-12), when a part fits one of the make's models and a model of another make, or when a part of another brand
 * fits only the make's models (the owner decides). A part that only names the make (its name, brand or a code) is listed,
 * never deleted.
 */
#[Signature('as:forget-make {make : the make\'s name, any case («Nevo»)} {--apply : delete; without it nothing is written}')]
#[Description('Forget a car make: its models, its parts and every row on them (a dry run unless --apply)')]
final class ForgetMake extends Command
{
    public function handle(): int
    {
        $name = trim((string) $this->argument('make'));
        if ($name === '') {
            $this->error('Name the make.');

            return self::FAILURE;
        }
        $apply = (bool) $this->option('apply');

        $result = DB::transaction(function () use ($name, $apply) {
            $plan = $this->plan($name, $apply);
            $this->report($plan, $apply);
            if ($plan['refusals'] !== [] || ! $apply) {
                return $plan;
            }
            $plan['deleted'] = $this->delete($plan);

            return $plan;
        });

        if ($result['refusals'] !== []) {
            $this->error('Refused — nothing deleted: '.implode(' ', $result['refusals']).' Ask the owner.');

            return self::FAILURE;
        }
        if ($apply) {
            $this->info("Applied: «{$result['label']}» forgotten.");
            $this->table(['table', 'rows deleted'], collect($result['deleted'])->map(fn ($n, $t) => [$t, $n])->values()->all());
        } else {
            $this->info('Dry run — nothing deleted. Run again with --apply to delete it.');
        }

        return self::SUCCESS;
    }

    /**
     * What forgetting the make touches, read in the open transaction (locked when it is the apply).
     *
     * @return array{label: string, make: ?object, models: Collection, parts: Collection, stock: Collection, counts: array<string, int>, named: Collection, refusals: list<string>}
     */
    private function plan(string $name, bool $lock): array
    {
        $needle = mb_strtolower($name);
        $make = DB::table('vehicle_makes')->whereRaw('lower(name) = ?', [$needle])->when($lock, fn ($q) => $q->lockForUpdate())->first();
        // the models locked too: a link made to one of them meanwhile waits, then fails on its foreign key
        $models = $make ? DB::table('vehicle_models')->where('make_id', $make->id)->when($lock, fn ($q) => $q->lockForUpdate())
            ->orderBy('name')->get(['id', 'name']) : collect();
        $modelIds = $models->pluck('id')->all();

        // the parts of the brand, and the parts whose every model link is one of the make's models
        $onlyHere = $modelIds === [] ? [] : DB::table('part_vehicle_model as here')->whereIn('here.vehicle_model_id', $modelIds)
            ->whereNotExists(fn ($q) => $q->from('part_vehicle_model as other')->whereColumn('other.part_id', 'here.part_id')
                ->whereNotIn('other.vehicle_model_id', $modelIds))
            ->distinct()->pluck('here.part_id')->all();
        $parts = DB::table('parts')
            ->where(fn ($q) => $q->whereRaw('lower(trim(brand)) = ?', [$needle])->orWhereIn('id', $onlyHere))
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->orderBy('id')->get(['id', 'name_hy', 'oem_code', 'brand', 'unit']);
        $ids = $parts->pluck('id')->all();

        $refusals = [];
        $orders = DB::table('order_lines')->join('orders', 'orders.id', '=', 'order_lines.order_id')
            ->whereIn('order_lines.part_id', $ids)->distinct()->orderBy('orders.number')->pluck('orders.number');
        $invoiceLines = DB::table('invoice_lines')->leftJoin('order_lines', 'order_lines.id', '=', 'invoice_lines.order_line_id')
            ->where(fn ($q) => $q->whereIn('invoice_lines.part_id', $ids)->orWhereIn('order_lines.part_id', $ids))
            ->pluck('invoice_lines.invoice_id');
        $damagedLines = DB::table('damaged_items')->whereIn('damaged_items.part_id', $ids)
            ->join('invoice_lines', 'invoice_lines.id', '=', 'damaged_items.invoice_line_id')->pluck('invoice_lines.invoice_id');
        $invoices = DB::table('invoices')->whereIn('id', $invoiceLines->merge($damagedLines)->unique()->all())->orderBy('number')->pluck('number');
        // a work order's part request names the part (AS-020): kept as the orders' are
        $workOrders = DB::table('work_order_parts')->join('work_orders', 'work_orders.id', '=', 'work_order_parts.work_order_id')
            ->whereIn('work_order_parts.part_id', $ids)->distinct()->orderBy('work_orders.number')->pluck('work_orders.number');
        // a sale or a write-off of «Ելք» names the part (AS-021): its history is never edited
        $sales = DB::table('sale_lines')->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
            ->whereIn('sale_lines.part_id', $ids)->distinct()->orderBy('sales.number')->pluck('sales.number');
        $writeOffs = DB::table('write_offs')->whereIn('part_id', $ids)->orderBy('id')->pluck('id')->map(fn ($id) => "write-off #{$id}");
        $orders = $orders->concat($workOrders)->concat($sales)->concat($writeOffs);
        // a client's car of one of the make's models (AS-020): its service book would lose its model — the owner decides
        $cars = $modelIds === [] ? collect() : DB::table('cars')->whereIn('model_id', $modelIds)->orderBy('id')->get(['id', 'plate', 'vin']);
        if ($cars->isNotEmpty()) {
            $refusals[] = 'Clients\' cars of its models: '.$cars->map(fn ($c) => "#{$c->id} ".($c->plate ?? $c->vin ?? ''))->implode(', ').'.';
        }
        if ($orders->isNotEmpty() || $invoices->isNotEmpty()) {
            $refusals[] = 'Parts on orders / invoices (B-PARTS-12): '
                .collect([$orders->implode(', '), $invoices->map(fn ($n) => "invoice {$n}")->implode(', ')])->filter()->implode('; ').'.';
        }
        // a part of the brand, or one fitting the make's models, that fits a model of another make too: forgetting it
        // would take that car's part away (or change it) — the owner decides
        $linked = $modelIds === [] ? [] : DB::table('part_vehicle_model')->whereIn('vehicle_model_id', $modelIds)->distinct()->pluck('part_id')->all();
        $mixed = DB::table('parts')->whereIn('parts.id', array_values(array_unique([...$ids, ...$linked])))
            ->whereExists(fn ($q) => $q->from('part_vehicle_model')->whereColumn('part_vehicle_model.part_id', 'parts.id')
                ->when($modelIds !== [], fn ($q) => $q->whereNotIn('part_vehicle_model.vehicle_model_id', $modelIds)))
            ->orderBy('parts.id')->get(['parts.id', 'parts.name_hy', 'parts.brand']);
        // a part that fits only the make's models but carries another brand («Changan» linked by mistake): never taken
        // silently with the make — the owner decides (B-PARTS-13)
        $otherBrand = $parts->filter(fn ($p) => trim((string) $p->brand) !== '' && mb_strtolower(trim($p->brand)) !== $needle);
        if ($otherBrand->isNotEmpty()) {
            $refusals[] = 'Parts of another brand fitting only this make: '
                .$otherBrand->map(fn ($p) => "#{$p->id} {$p->name_hy} ({$p->brand})")->implode(', ').'.';
        }
        if ($mixed->isNotEmpty()) {
            $refusals[] = 'Parts fitting another make\'s model too: '
                .$mixed->map(fn ($p) => "#{$p->id} {$p->name_hy} ({$p->brand})")->implode(', ').'.';
        }

        $stock = DB::table('stock')->whereIn('stock.part_id', $ids)
            ->join('parts', 'parts.id', '=', 'stock.part_id')
            ->leftJoin('warehouse_cells', 'warehouse_cells.id', '=', 'stock.cell_id')
            ->leftJoin('place_descriptions', 'place_descriptions.id', '=', 'stock.place_description_id')
            ->orderBy('stock.id')
            ->get(['stock.id', 'stock.cell_id', 'stock.place_description_id', 'stock.quantity', 'parts.name_hy', 'parts.unit',
                'warehouse_cells.full_code', 'place_descriptions.text']);

        // listed, never deleted: another part that names the make — in its name, its brand («BYD Auto») or one of its codes
        $like = '%'.addcslashes($needle, '%_\\').'%';
        $named = DB::table('parts')->whereNotIn('id', $ids)
            ->where(fn ($q) => $q->whereRaw('lower(name_hy) like ?', [$like])->orWhereRaw('lower(name_en) like ?', [$like])
                ->orWhereRaw('lower(oem_code) like ?', [$like])->orWhereRaw('lower(brand) like ?', [$like])
                ->orWhereExists(fn ($c) => $c->from('part_codes')->whereColumn('part_codes.part_id', 'parts.id')
                    ->whereRaw('lower(part_codes.code) like ?', [$like])))
            ->orderBy('id')->get(['id', 'name_hy', 'brand']);

        $counts = [
            'vehicle_makes' => $make ? 1 : 0,
            'vehicle_models' => count($modelIds),
            'parts' => count($ids),
            'part_codes' => DB::table('part_codes')->whereIn('part_id', $ids)->count(),
            'part_code_changes' => DB::table('part_code_changes')->whereIn('part_id', $ids)->count(),
            'part_price_changes' => DB::table('part_price_changes')->whereIn('part_id', $ids)->count(),
            'part_vehicle_model' => DB::table('part_vehicle_model')
                ->where(fn ($q) => $q->whereIn('part_id', $ids)->orWhereIn('vehicle_model_id', $modelIds))->count(),
            'stock' => $stock->count(),
        ];

        return ['label' => $make->name ?? $name, 'make' => $make, 'models' => $models, 'parts' => $parts, 'stock' => $stock,
            'counts' => $counts, 'named' => $named, 'refusals' => $refusals];
    }

    /** @param array{label: string, make: ?object, models: Collection, parts: Collection, stock: Collection, counts: array<string, int>, named: Collection} $plan */
    private function report(array $plan, bool $apply): void
    {
        $this->line(($apply ? 'Forgetting' : 'Dry run — would forget')." «{$plan['label']}»"
            .($plan['make'] ? '' : ' (no such make; its brand\'s parts only)'));
        if ($plan['models']->isNotEmpty()) {
            $this->line('Models: '.$plan['models']->pluck('name')->implode(', '));
        }
        $this->line('Parts by brand: '.($plan['parts']->isEmpty() ? 'none' : $plan['parts']->groupBy(fn ($p) => $p->brand ?? '—')
            ->map->count()->map(fn ($n, $b) => "{$b} {$n}")->implode(', ')));
        $this->table(['table', 'rows'], collect($plan['counts'])->map(fn ($n, $t) => [$t, $n])->values()->all());
        if ($plan['stock']->isNotEmpty()) {
            $this->line('Stock that leaves the warehouse, with each place\'s parts before -> after:');
            $this->table(['place', 'part', 'quantity', 'place\'s parts'], $plan['stock']->map(function ($s) use ($plan) {
                $column = $s->cell_id ? 'cell_id' : 'place_description_id';
                $placeId = $s->cell_id ?? $s->place_description_id;
                $before = $placeId === null ? null
                    : DB::table('stock')->where($column, $placeId)->where('quantity', '>', 0)->count();
                $leaving = $plan['stock']->filter(fn ($o) => $placeId !== null && $o->{$column} === $placeId && Quantity::toMilli($o->quantity) > 0)->count();

                return [
                    $s->full_code ?? $s->text ?? 'no place',
                    $s->name_hy,
                    Quantity::human(Quantity::toMilli($s->quantity)).' '.$s->unit,
                    $before === null ? '—' : "{$before} -> ".($before - $leaving),
                ];
            })->all());
        }
        if ($plan['named']->isNotEmpty()) {
            $this->warn('Kept — another brand\'s parts that name «'.$plan['label'].'» (rename them by hand if needed):');
            $this->table(['id', 'name', 'brand'], $plan['named']->map(fn ($p) => [$p->id, $p->name_hy, $p->brand ?? '—'])->all());
        }
    }

    /**
     * The deletes, children first, in the open transaction.
     *
     * @param  array{make: ?object, models: Collection, parts: Collection}  $plan
     * @return array<string, int>
     */
    private function delete(array $plan): array
    {
        $ids = $plan['parts']->pluck('id')->all();
        $modelIds = $plan['models']->pluck('id')->all();
        $deleted = [];
        $deleted['stock'] = DB::table('stock')->whereIn('part_id', $ids)->delete();
        $deleted['part_vehicle_model'] = DB::table('part_vehicle_model')
            ->where(fn ($q) => $q->whereIn('part_id', $ids)->orWhereIn('vehicle_model_id', $modelIds))->delete();
        $deleted['part_codes'] = DB::table('part_codes')->whereIn('part_id', $ids)->delete();
        $deleted['part_code_changes'] = DB::table('part_code_changes')->whereIn('part_id', $ids)->delete();
        $deleted['part_price_changes'] = DB::table('part_price_changes')->whereIn('part_id', $ids)->delete();
        $deleted['parts'] = DB::table('parts')->whereIn('id', $ids)->delete();
        $deleted['vehicle_models'] = DB::table('vehicle_models')->whereIn('id', $modelIds)->delete();
        $deleted['vehicle_makes'] = $plan['make'] ? DB::table('vehicle_makes')->where('id', $plan['make']->id)->delete() : 0;

        return $deleted;
    }
}
