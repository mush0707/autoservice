<?php

namespace App\Service;

use Illuminate\Support\Facades\DB;

/**
 * A work order's total (B-WORK-11, clients' db.md § 3): Σ works' price + Σ parts' issued quantity × price, each part line
 * rounded half up to a dram as `WorkOrderService::partAmount` does — for many orders in two queries (the lists, C3, C6).
 */
final class Totals
{
    /**
     * @param  list<int>  $ids
     * @return array<int, array{works: int, parts: int, total: int}>
     */
    public static function of(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $works = DB::table('work_order_works')->whereIn('work_order_id', $ids)->groupBy('work_order_id')
            ->selectRaw('work_order_id, sum(price) as s')->pluck('s', 'work_order_id');
        $parts = DB::table('work_order_parts')->whereIn('work_order_id', $ids)->groupBy('work_order_id')
            ->selectRaw('work_order_id, sum(round(issued_quantity * price)) as s')->pluck('s', 'work_order_id');
        $out = [];
        foreach ($ids as $id) {
            $w = (int) ($works[$id] ?? 0);
            $p = (int) ($parts[$id] ?? 0);
            $out[$id] = ['works' => $w, 'parts' => $p, 'total' => $w + $p];
        }

        return $out;
    }
}
