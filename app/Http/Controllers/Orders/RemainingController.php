<?php

namespace App\Http\Controllers\Orders;

use App\Http\Requests\Orders\RemainingOrderRequest;
use App\Orders\RemainingService;
use Illuminate\Http\RedirectResponse;

/** O10: a new draft from the general «Մնացած»'s picked lines of one supplier — its page is the new order's. */
final class RemainingController
{
    public function store(RemainingOrderRequest $request, RemainingService $remaining): RedirectResponse
    {
        $order = $remaining->newOrder((int) $request->validated('supplier_id'), $request->picked(), $request->user());

        return Flash::saved($order->id, [], redirect()->route('orders.show', $order));
    }
}
