<?php

namespace App\Http\Controllers\Warehouse;

use Illuminate\Http\RedirectResponse;

/** The note a warehouse action leaves for the page (the shared prop `flash`): its type, its words, what it made. */
final class Flash
{
    /** @param array<string, int|null> $more what else the page lights up (the entry's part — E1) */
    public static function saved(?int $id = null, array $more = []): RedirectResponse
    {
        return back()->with('flash', ['type' => 'success', 'message' => __('app.warehouse.saved'), 'id' => $id, ...$more]);
    }
}
