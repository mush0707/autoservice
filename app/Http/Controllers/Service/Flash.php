<?php

namespace App\Http\Controllers\Service;

use Illuminate\Http\RedirectResponse;

/** The note a service's action leaves for the page (the shared prop `flash`): its type, its words, what it made. */
final class Flash
{
    /** @param array<string, mixed> $more */
    public static function saved(?int $id = null, array $more = [], ?RedirectResponse $to = null): RedirectResponse
    {
        return ($to ?? back())->with('flash', ['type' => 'success', 'message' => __('app.service.saved'), 'id' => $id, ...$more]);
    }
}
