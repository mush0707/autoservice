<?php

namespace App\Http\Controllers\Warehouse;

use Illuminate\Http\RedirectResponse;

/** The note a warehouse action leaves for the page (the shared prop `flash`): its type, its words, what it made. */
final class Flash
{
    public static function saved(?int $id = null): RedirectResponse
    {
        return back()->with('flash', ['type' => 'success', 'message' => __('app.warehouse.saved'), 'id' => $id]);
    }
}
