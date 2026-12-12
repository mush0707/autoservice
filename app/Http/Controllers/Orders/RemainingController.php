<?php

namespace App\Http\Controllers\Orders;

use App\Http\Requests\Exit\MissingRequest;
use App\Http\Requests\Orders\RemainingOrderRequest;
use App\Orders\RemainingService;
use Illuminate\Http\RedirectResponse;

/** O10: a new draft from the general «Մնացած»'s picked lines of one supplier, or the lines attached to its order — its page next. */
final class RemainingController
{
    public function store(RemainingOrderRequest $request, RemainingService $remaining): RedirectResponse
    {
        $order = $remaining->newOrder((int) $request->validated('supplier_id'), $request->picked(), $request->user());

        return Flash::saved($order->id, [], redirect()->route('orders.show', $order));
    }

    /** O10 «Կցել պատվերին» (D-AS-25 (6)): the picked lines added to a draft / waiting order of their supplier — its page next. */
    public function attach(MissingRequest $request, RemainingService $remaining): RedirectResponse
    {
        $order = $remaining->attach((int) $request->validated('supplier_id'), (int) $request->orderId(), $request->picked());

        return Flash::saved($order->id, [], redirect()->route('orders.show', $order));
    }
}
