<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Clients;
use App\Http\Controllers\DemoDataController;
use App\Http\Controllers\Orders;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Service;
use App\Http\Controllers\Site;
use App\Http\Controllers\Warehouse;
use Illuminate\Support\Facades\Route;

// Every page is an Inertia page (D-PX-973): no JSON API — only the three lookups the warehouse page fetches while a person
// types (AS-002). The login and the public site are the only routes without a permission; every other one is behind the
// session and names exactly one key of config/permissions.php.

// The public site (AS-024, D-AS-44, -48; program/analysis/landing/scenarios.md P1–P11): anyone, no login, Armenian at `/`,
// Russian under `/ru` (B-SITE-1). Its data comes from the site's client layer (resources/js/site/api/, mocked now — B-SITE-2).
foreach (['' => 'site.', 'ru' => 'site.ru.'] as $prefix => $name) {
    Route::prefix($prefix)->name($name)->controller(Site\PageController::class)->group(function () {
        Route::get('/', 'home')->name('home');
        Route::get('cars', 'cars')->name('cars');
        // P3 (scenarios.md: `/cars/{car}`) stands at `/car/{car}` while the management's client car page holds `/cars/{car}`
        // (AS-022); moving that one under /admin is the owner's word (AS-024's STOP)
        Route::get('car/{car}', 'car')->whereNumber('car')->name('car');
        Route::get('parts', 'parts')->name('parts');
        Route::get('parts/{part}', 'part')->whereNumber('part')->name('part');
        Route::get('accessories', 'accessories')->name('accessories');
        Route::get('services', 'services')->name('services');
        Route::get('services/{service}', 'service')->whereNumber('service')->name('service');
        Route::get('about', 'about')->name('about');
        Route::get('contacts', 'contacts')->name('contacts');
        Route::get('request', 'request')->name('request');
    });
}
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    // The management's home moved from `/` to `/admin` when the public site took `/` (AS-024); the login lands here.
    Route::get('admin', [PageController::class, 'home'])->middleware('permission:home.view')->name('home');
    Route::get('ui', [PageController::class, 'kit'])->middleware('permission:ui.view')->name('ui');
    // The demo data's removal (AS-026, D-AS-53): the header's button, only to its key's holder (B-DEMO-6).
    Route::delete('demo-data', [DemoDataController::class, 'destroy'])->middleware('permission:system.demo.purge')->name('demo-data.destroy');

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
            Route::post('remaining/attach', [Orders\RemainingController::class, 'attach'])->name('.remaining.attach');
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

        // «Ելք» (AS-021, clients-service scenarios W1–W5): the requests answered, a direct sale, a return, a write-off.
        Route::prefix('exit')->name('.exit')->middleware('permission:warehouse.exit')->controller(Warehouse\ExitController::class)->group(function () {
            Route::get('/', 'index');
            Route::put('requests/{workOrderPart}', 'answer')->whereNumber('workOrderPart')->name('.answer');
            Route::post('sales', 'sell')->name('.sales.store');
            Route::post('returns', 'giveBack')->name('.returns.store');
            Route::post('write-offs', 'writeOff')->name('.write-offs.store');
        });
    });

    // Հաճախորդներ (AS-020, program/analysis/clients-service/scenarios.md C1–C6): the list, a client, a car; actions answer back
    // to the page with `flash`. The pages are AS-022's (interim pages until then).
    Route::middleware('permission:clients.view')->group(function () {
        Route::get('clients', [Clients\PageController::class, 'index'])->name('clients');
        Route::get('clients/{client}', [Clients\PageController::class, 'show'])->whereNumber('client')->name('clients.show');
        Route::get('cars/{car}', [Clients\PageController::class, 'car'])->whereNumber('car')->name('cars.show');
    });
    Route::middleware('permission:clients.manage')->group(function () {
        Route::controller(Clients\ClientController::class)->whereNumber('client')->group(function () {
            Route::post('clients', 'store')->name('clients.store');
            Route::put('clients/{client}', 'update')->name('clients.update');
            Route::put('clients/{client}/archived', 'archive')->name('clients.archive');
        });
        Route::controller(Clients\CarController::class)->group(function () {
            Route::post('clients/{client}/cars', 'store')->whereNumber('client')->name('cars.store');
            Route::put('cars/{car}', 'update')->whereNumber('car')->name('cars.update');
            Route::put('cars/{car}/owner', 'owner')->whereNumber('car')->name('cars.owner');
        });
    });

    // Տեխսպասարկում (AS-020, scenarios S1–S9): the list, a work order, the services library; «Հանձնել» (the sale) and the
    // missing ordered are AS-021's.
    Route::prefix('service')->name('service')->group(function () {
        Route::middleware('permission:service.view')->group(function () {
            Route::get('/', [Service\PageController::class, 'index']);
            Route::get('{workOrder}', [Service\PageController::class, 'show'])->whereNumber('workOrder')->name('.show');
        });
        // S2, the new work order's page (AS-022, the approved design: a page, not a window)
        Route::get('new', [Service\PageController::class, 'create'])->middleware('permission:service.manage')->name('.create');
        Route::middleware('permission:service.manage')->controller(Service\WorkOrderController::class)
            ->whereNumber(['workOrder', 'work', 'part'])->scopeBindings()->group(function () {
                Route::post('/', 'store')->name('.store');
                Route::put('{workOrder}/status', 'status')->name('.status');
                Route::put('{workOrder}/cancel', 'cancel')->name('.cancel');
                Route::put('{workOrder}/handover', 'handOver')->name('.handover');
                Route::post('{workOrder}/works', 'storeWork')->name('.works.store');
                Route::put('{workOrder}/works/{work}', 'updateWork')->name('.works.update');
                Route::delete('{workOrder}/works/{work}', 'destroyWork')->name('.works.destroy');
                Route::post('{workOrder}/parts', 'storePart')->name('.parts.store');
                Route::put('{workOrder}/parts/{part}', 'updatePart')->name('.parts.update');
                Route::delete('{workOrder}/parts/{part}', 'destroyPart')->name('.parts.destroy');
            });
        // S6 «Պատվիրել պակասը» (AS-021): it makes or changes an order — the orders' key
        Route::post('{workOrder}/missing', [Service\WorkOrderController::class, 'orderMissing'])->whereNumber('workOrder')
            ->middleware('permission:orders.manage')->name('.missing');
    });

    // S9: the services library's window of the service's page.
    Route::prefix('services')->name('services')->middleware('permission:services.manage')->controller(Service\LibraryController::class)->group(function () {
        Route::post('groups', 'storeGroup')->name('.groups.store');
        Route::put('groups/{group}', 'updateGroup')->whereNumber('group')->name('.groups.update');
        Route::post('/', 'store')->name('.store');
        Route::put('{service}', 'update')->whereNumber('service')->name('.update');
        Route::put('{service}/archived', 'archive')->whereNumber('service')->name('.archive');
    });
});
