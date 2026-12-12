<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Orders;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Warehouse;
use Illuminate\Support\Facades\Route;

// Every page is an Inertia page (D-PX-973): no JSON API — only the three lookups the warehouse page fetches while a person
// types (AS-002). The login is the only route without a permission; every other one is behind the session and names exactly
// one key of config/permissions.php.
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', [PageController::class, 'home'])->middleware('permission:home.view')->name('home');
    foreach (['service', 'clients'] as $section) {
        Route::get($section, [PageController::class, 'section'])->defaults('section', $section)
            ->middleware("permission:{$section}.view")->name($section);
    }
    Route::get('ui', [PageController::class, 'kit'])->middleware('permission:ui.view')->name('ui');

    // Պատվերներ (AS-008, program/analysis/orders/scenarios.md O1–O11 and its routes table): the list, an order, an invoice,
    // the general «Մնացած»; actions answer back to the page with `flash` (the invoice's preview too — no JSON API).
    Route::prefix('orders')->name('orders')->group(function () {
        Route::middleware('permission:orders.view')->group(function () {
            Route::get('/', [Orders\PageController::class, 'index']);
            Route::get('remaining', [Orders\PageController::class, 'remaining'])->name('.remaining');
            Route::get('invoices/{invoice}', [Orders\PageController::class, 'invoice'])->whereNumber('invoice')->name('.invoices.show');
            Route::get('invoices/{invoice}/file', [Orders\InvoiceController::class, 'file'])->whereNumber('invoice')->name('.invoices.file');
            Route::get('{order}', [Orders\PageController::class, 'show'])->whereNumber('order')->name('.show');
            Route::get('{order}/files/{file}', [Orders\OrderController::class, 'downloadFile'])->whereNumber(['order', 'file'])->scopeBindings()->name('.files.show');
        });

        Route::middleware('permission:orders.manage')->group(function () {
            // O2 / O3: the form is a page of its own (the approved design D-AS-14)
            Route::get('new', [Orders\PageController::class, 'create'])->name('.create');
            Route::get('{order}/edit', [Orders\PageController::class, 'edit'])->whereNumber('order')->name('.edit');
            Route::controller(Orders\OrderController::class)->whereNumber('order')->group(function () {
                Route::post('/', 'store')->name('.store');
                Route::put('{order}', 'update')->name('.update');
                Route::put('{order}/waiting', 'waiting')->name('.waiting');
                Route::put('{order}/active', 'active')->name('.active');
                Route::put('{order}/cancel', 'cancel')->name('.cancel');
                Route::post('{order}/files', 'storeFile')->name('.files.store');
                Route::delete('{order}/files/{file}', 'destroyFile')->whereNumber('file')->scopeBindings()->name('.files.destroy');
            });
            Route::post('remaining/new', [Orders\RemainingController::class, 'store'])->name('.remaining.store');
            Route::put('invoices/{invoice}/customs', [Orders\InvoiceController::class, 'customs'])->whereNumber('invoice')->name('.invoices.customs');
        });

        Route::middleware('permission:orders.invoices.upload')->group(function () {
            Route::post('invoices/preview', [Orders\InvoiceController::class, 'preview'])->name('.invoices.preview');
            Route::post('invoices', [Orders\InvoiceController::class, 'store'])->name('.invoices.store');
        });
        Route::put('invoices/{invoice}/received', [Orders\InvoiceController::class, 'received'])->whereNumber('invoice')
            ->middleware('permission:orders.receive')->name('.invoices.received');
    });

    // O11: the suppliers' window of the orders' page.
    Route::prefix('suppliers')->name('suppliers')->middleware('permission:suppliers.manage')->controller(Orders\SupplierController::class)->group(function () {
        Route::post('/', 'store')->name('.store');
        Route::put('{supplier}', 'update')->whereNumber('supplier')->name('.update');
        Route::put('{supplier}/active', 'active')->whereNumber('supplier')->name('.active');
    });

    // The warehouse (AS-002, scenarios A1–D5): three tabs and a part's card; actions answer back to the page with `flash`.
    Route::prefix('warehouse')->name('warehouse')->group(function () {
        Route::middleware('permission:warehouse.view')->group(function () {
            Route::get('/', [Warehouse\PageController::class, 'parts']);
            Route::get('places', [Warehouse\PageController::class, 'places'])->name('.places');
            Route::get('low-stock', [Warehouse\PageController::class, 'lowStock'])->name('.low-stock');
            Route::get('parts/{part}', [Warehouse\PageController::class, 'part'])->name('.parts.show');
            Route::get('lookup/descriptions', [Warehouse\LookupController::class, 'descriptions'])->name('.lookup.descriptions');
            Route::get('lookup/parts', [Warehouse\LookupController::class, 'parts'])->name('.lookup.parts');
            Route::get('lookup/cells', [Warehouse\LookupController::class, 'cells'])->name('.lookup.cells');
        });

        Route::middleware('permission:warehouse.structure.manage')->controller(Warehouse\StructureController::class)->group(function () {
            Route::put('warehouse', 'updateWarehouse')->name('.update');
            Route::post('rows', 'storeRow')->name('.rows.store');
            Route::put('rows/{row}', 'updateRow')->name('.rows.update');
            Route::put('rows/{row}/active', 'rowActive')->name('.rows.active');
            Route::post('rows/{row}/racks', 'storeRack')->name('.racks.store');
            Route::put('racks/{rack}', 'updateRack')->name('.racks.update');
            Route::put('racks/{rack}/active', 'rackActive')->name('.racks.active');
            Route::post('racks/{rack}/cells', 'storeCells')->name('.cells.store');
            Route::put('cells/{cell}', 'updateCell')->name('.cells.update');
            Route::put('cells/{cell}/active', 'cellActive')->name('.cells.active');
        });
        Route::middleware('permission:warehouse.structure.manage')->controller(Warehouse\DescriptionController::class)->group(function () {
            Route::put('descriptions/{description}', 'update')->name('.descriptions.update');
            Route::delete('descriptions/{description}', 'destroy')->name('.descriptions.destroy');
        });

        Route::middleware('permission:warehouse.parts.manage')->group(function () {
            Route::controller(Warehouse\LibraryController::class)->group(function () {
                Route::put('sections/{section}', 'updateSection')->name('.sections.update');
                Route::post('sections/{section}/kinds', 'storeKind')->name('.kinds.store');
                Route::put('sections/{section}/kinds/order', 'orderKinds')->name('.kinds.order');
                Route::put('kinds/{kind}', 'updateKind')->name('.kinds.update');
                Route::post('makes', 'storeMake')->name('.makes.store');
                Route::put('makes/{make}', 'updateMake')->name('.makes.update');
                Route::post('makes/{make}/models', 'storeModel')->name('.models.store');
                Route::put('models/{vehicleModel}', 'updateModel')->name('.models.update');
            });
            Route::controller(Warehouse\PartController::class)->group(function () {
                Route::post('parts', 'store')->name('.parts.store');
                Route::put('parts/{part}', 'update')->name('.parts.update');
                Route::put('parts/{part}/archived', 'archive')->name('.parts.archive');
                Route::delete('parts/{part}', 'destroy')->name('.parts.destroy');
            });
            // The main code's window (D-AS-10, K1): one change, written to its history.
            Route::put('parts/{part}/code', [Warehouse\CodeController::class, 'update'])->name('.parts.code');
        });
        // The sale price's window (D-AS-3, E2): one change, written to its history.
        Route::put('parts/{part}/price', [Warehouse\PriceController::class, 'update'])->middleware('permission:warehouse.prices.manage')->name('.parts.price');
        // The CSV import (C7, AS-017): the dry run takes the person's files, the apply its token; a sample per kind.
        Route::controller(Warehouse\ImportController::class)->middleware('permission:warehouse.parts.import')->group(function () {
            Route::post('import', 'store')->name('.import');
            Route::delete('import/{token}', 'destroy')->name('.import.destroy');
            Route::get('import/sample/{type}', 'sample')->whereIn('type', ['parts', 'materials', 'accessories'])->name('.import.sample');
        });

        Route::post('stock', [Warehouse\StockController::class, 'store'])->middleware('permission:warehouse.stock.receive')->name('.stock.store');
        Route::put('stock/{stock}', [Warehouse\StockController::class, 'update'])->middleware('permission:warehouse.stock.adjust')->name('.stock.update');
        Route::post('stock/{stock}/move', [Warehouse\StockController::class, 'move'])->middleware('permission:warehouse.stock.move')->name('.stock.move');
    });
});
