<?php

namespace App\Http\Controllers\Clients;

use Illuminate\Http\RedirectResponse;

/** The note a clients' or a service's action leaves for the page (the shared prop `flash`, as the orders'): its type, its words, what it made. */
final class Flash
{
    /** @param array<string, mixed> $more */
    public static function saved(?int $id = null, array $more = [], ?RedirectResponse $to = null): RedirectResponse
    {
        return ($to ?? back())->with('flash', ['type' => 'success', 'message' => __('app.clients.saved'), 'id' => $id, ...$more]);
    }
}
