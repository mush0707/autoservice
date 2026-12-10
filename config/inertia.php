<?php

// Inertia (D-PX-973): the pages are resources/js/Pages/**/*.vue; no server-side rendering (an SPA, D-PX-971).
return [
    'ssr' => [
        'enabled' => (bool) env('INERTIA_SSR_ENABLED', false),
        'url' => env('INERTIA_SSR_URL', 'http://127.0.0.1:13714'),
        'ensure_bundle_exists' => false,
    ],

    'pages' => [
        'ensure_pages_exist' => false,
        'paths' => [resource_path('js/Pages')],
        'extensions' => ['vue'],
    ],

    // A test's assertInertia(fn ($page) => $page->component('X')) fails when resources/js/Pages/X.vue is missing.
    'testing' => [
        'ensure_pages_exist' => true,
    ],

    // Inertia's in-page devtools stay off unless asked for (they write to storage/inertia-devtools).
    'devtools' => [
        'enabled' => (bool) env('INERTIA_DEVTOOLS_ENABLED', false),
    ],

    'history' => [
        'encrypt' => (bool) env('INERTIA_ENCRYPT_HISTORY', false),
    ],
];
