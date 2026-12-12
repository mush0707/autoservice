<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/** The shell's pages (TR-699 → TR-700): the home and the UI kit (every section has its own pages since AS-020). */
final class PageController
{
    public function home(): Response
    {
        return Inertia::render('Home');
    }

    public function kit(): Response
    {
        return Inertia::render('UiKit');
    }
}
