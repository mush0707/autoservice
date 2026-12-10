<?php

// The permissions of this application (db.md § 1, D-PX-967): every route but the login is checked by one of these keys
// (`->middleware('permission:<key>')`). `php artisan db:seed` writes them into `permissions`, removes a key no longer
// listed here and gives them all to the one role `admin`. A new screen adds its key here, in the same commit as its route.
return [
    'home.view' => 'Գլխավոր էջի դիտում',
    'warehouse.view' => 'Պահեստի դիտում',
    'orders.view' => 'Պատվերների դիտում',
    'service.view' => 'Տեխսպասարկման դիտում',
    'clients.view' => 'Հաճախորդների դիտում',
    'ui.view' => 'UI kit-ի դիտում',
];
