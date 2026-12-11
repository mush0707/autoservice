<?php

namespace App\Http\Controllers\Orders;

use Illuminate\Http\RedirectResponse;

/** The note an orders' action leaves for the page (the shared prop `flash`, as the warehouse's): its type, its words, what it made. */
final class Flash
{
    /** @param array<string, mixed> $more */
    public static function saved(?int $id = null, array $more = [], ?RedirectResponse $to = null): RedirectResponse
    {
        return ($to ?? back())->with('flash', ['type' => 'success', 'message' => __('app.orders.saved'), 'id' => $id, ...$more]);
    }
}
