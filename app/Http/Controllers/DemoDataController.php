<?php

namespace App\Http\Controllers;

use App\Services\DemoDataService;
use Illuminate\Http\RedirectResponse;

/**
 * The header's «Հեռացնել փորձնական տվյալները» (AS-026, D-AS-53, B-DEMO-6, -7): removes the demo and answers on the management's home (/admin)
 * (B-DEMO-7) — the counts in `flash`, a refusal on `demo` (the confirm keeps it); with nothing left it says so and removes nothing.
 */
final class DemoDataController
{
    public function destroy(DemoDataService $demo): RedirectResponse
    {
        if (! DemoDataService::any()) {
            return back()->with('flash', ['type' => 'info', 'message' => __('app.demo.none')]);
        }
        $counts = $demo->purge();
        $list = collect($counts)->map(fn (int $n, string $kind) => trans_choice('app.demo.count.'.$kind, $n, ['n' => $n]))->implode(', ');

        // to the management's home (/admin): the page it was pressed on may be a demo record's, now gone (a refusal stays on it, in the confirm)
        return redirect()->route('home')->with('flash', ['type' => 'success', 'message' => $list !== '' ? __('app.demo.removed', ['list' => $list]) : __('app.demo.none'), 'counts' => $counts]);
    }
}
