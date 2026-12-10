<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Requests\Warehouse\ImportRequest;
use App\Warehouse\Import\PartsImporter;
use Illuminate\Http\RedirectResponse;

/** Scenario C7 from the page: the dry run's report first, then the import — the files of config('warehouse.import_dir'). */
final class ImportController
{
    public function store(ImportRequest $request, PartsImporter $importer): RedirectResponse
    {
        set_time_limit(300);
        $report = $importer->run(rtrim((string) config('warehouse.import_dir'), '/'), $request->boolean('apply'));
        $counts = ['new' => $report['new'], 'updated' => $report['updated'], 'unchanged' => $report['unchanged'], 'errors' => count($report['errors'])];

        return back()->with('flash', [
            'type' => $report['errors'] === [] ? 'success' : 'warning',
            'message' => __($report['apply'] ? 'app.warehouse.import_done' : 'app.warehouse.import_dry', $counts),
            'report' => $report,
        ]);
    }
}
