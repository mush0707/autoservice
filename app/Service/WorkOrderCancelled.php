<?php

namespace App\Service;

use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A work order was cancelled (S7) — dispatched inside the cancel's transaction, its row locked. The hook of the warehouse's
 * «Ելք» (AS-021): its listener releases the order's reservations by themselves (D-AS-30 Q2 (a), B-WORK-16), in the same
 * transaction, so a failed release cancels nothing.
 */
final class WorkOrderCancelled
{
    use Dispatchable;

    public function __construct(public readonly WorkOrder $order, public readonly User $by) {}
}
