<?php

// The permissions of this application (db.md § 1, D-PX-967): every route but the login is checked by one of these keys
// (`->middleware('permission:<key>')`). `php artisan db:seed` writes them into `permissions`, removes a key no longer
// listed here and gives them all to the one role `admin`. A new screen adds its key here, in the same commit as its route.
return [
    'home.view' => 'Գլխավոր էջի դիտում',
    'warehouse.view' => 'Պահեստի դիտում',
    'warehouse.structure.manage' => 'Պահեստի տեղերի կառավարում (շարք, դարակաշար, բջիջ, նկարագրեր)',
    'warehouse.parts.manage' => 'Պահեստամասերի գրադարանի կառավարում',
    'warehouse.parts.import' => 'Պահեստամասերի ներմուծում',
    'warehouse.stock.receive' => 'Պահեստամասի դնում տեղում',
    'warehouse.stock.adjust' => 'Մնացորդի ուղղում',
    'warehouse.stock.move' => 'Մնացորդի տեղափոխում',
    'warehouse.prices.manage' => 'Վաճառքի գնի փոփոխում',
    'warehouse.exit' => 'Պահեստի «Ելք» (հարցումների պատասխան, վաճառք, վերադարձ, դուրսգրում)',
    'orders.view' => 'Պատվերների դիտում',
    'orders.manage' => 'Պատվերների կառավարում (ստեղծում, խմբագրում, քայլեր, չեղարկում)',
    'orders.invoices.upload' => 'Ինվոյսի մուտքագրում',
    'orders.receive' => 'Պատվերի ստացում պահեստ (վթարվածի հետ)',
    'suppliers.manage' => 'Մատակարարների կառավարում',
    'service.view' => 'Տեխսպասարկման դիտում',
    'service.manage' => 'Տեխսպասարկման կառավարում (ստեղծում, աշխատանքներ, պահեստամասեր, քայլեր, չեղարկում)',
    'services.manage' => 'Ծառայությունների գրադարանի կառավարում',
    'clients.view' => 'Հաճախորդների դիտում',
    'clients.manage' => 'Հաճախորդների և մեքենաների կառավարում',
    'ui.view' => 'UI kit-ի դիտում',
    'system.demo.purge' => 'Փորձնական տվյալների հեռացում',
];
