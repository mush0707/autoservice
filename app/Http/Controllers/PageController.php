<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/** The shell's pages (TR-699 → TR-700): the home, the sections that have no screens yet, the UI kit. */
final class PageController
{
    public function home(): Response
    {
        return Inertia::render('Home');
    }

    /** A section of the sidebar whose screens are not built yet (service, clients — the warehouse and the orders have their own). */
    public function section(string $section): Response
    {
        return Inertia::render('Section', ['section' => $section]);
    }

    public function kit(): Response
    {
        return Inertia::render('UiKit');
    }
}
