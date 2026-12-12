<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Requests\Warehouse\ImportRequest;
use App\Warehouse\Import\PartsImporter;
use App\Warehouse\Import\Samples;
use App\Warehouse\Refusal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Scenario C7 from the page (B-IMPORT-*, AS-017): the person's files. The dry run keeps the uploaded files in the
 * private disk under a token of the person (`imports/<user>/<token>/`) and answers the importer's report with it; the
 * apply runs the same files by that token, then deletes them (B-IMPORT-5); leaving the window without applying deletes
 * them too, and a new dry run clears the person's earlier ones and anyone's older than a day. The server's folder stays the command's
 * (`as:import-parts`); the window no longer offers it (B-IMPORT-2).
 */
final class ImportController
{
    private const DISK = 'local';

    public function store(ImportRequest $request, PartsImporter $importer): RedirectResponse
    {
        set_time_limit(300);
        $disk = Storage::disk(self::DISK);
        $apply = $request->boolean('apply');
        if ($apply) {
            $token = (string) $request->input('token');
            $dir = $this->dir($request, $token);
            if (! $disk->directoryExists($dir)) {
                throw Refusal::on('apply', 'import_gone');
            }
        } else {
            $disk->deleteDirectory($this->dir($request));
            $this->prune();
            $token = (string) Str::uuid();
            $dir = $this->dir($request, $token);
            foreach ($request->uploads() as $kind => $file) {
                $disk->putFileAs($dir, $file, ImportRequest::KINDS[$kind]);
            }
        }
        $files = array_values(array_filter(ImportRequest::KINDS, fn ($file) => $disk->exists($dir.'/'.$file)));

        try {
            $report = $importer->runFiles($disk->path($dir), $files, $apply);
        } catch (\Throwable $e) {
            $disk->deleteDirectory($dir); // a dry run that failed returns no token: its files would stay for nobody

            throw $e;
        } finally {
            if ($apply) {
                $disk->deleteDirectory($dir);
            }
        }
        $counts = ['new' => $report['new'], 'updated' => $report['updated'], 'unchanged' => $report['unchanged'], 'errors' => count($report['errors'])];

        return back()->with('flash', [
            'type' => $report['errors'] === [] ? 'success' : 'warning',
            'message' => __($report['apply'] ? 'app.warehouse.import_done' : 'app.warehouse.import_dry', $counts),
            'report' => [...$report, 'token' => $apply ? null : $token],
        ]);
    }

    /** Leaving a checked, not applied import (B-IMPORT-7): its files go. */
    public function destroy(Request $request, string $token): RedirectResponse
    {
        abort_unless(Str::isUuid($token), 404);
        Storage::disk(self::DISK)->deleteDirectory($this->dir($request, $token));

        return back();
    }

    /** «Ներբեռնել նմուշ» (B-IMPORT-9): the kind's sample, from the importer's columns. */
    public function sample(string $type): Response
    {
        abort_unless(isset(Samples::ROWS[$type]), 404);

        return response(Samples::csv($type), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$type.'-sample.csv"',
        ]);
    }

    /** Checked files nobody applied or left through the window (a closed tab): gone after a day, at anyone's next dry run. */
    private function prune(): void
    {
        $disk = Storage::disk(self::DISK);
        foreach ($disk->directories('imports') as $person) {
            foreach ($disk->directories($person) as $dir) {
                $files = $disk->files($dir);
                if ($files === [] || $disk->lastModified($files[0]) < now()->subDay()->getTimestamp()) {
                    $disk->deleteDirectory($dir);
                }
            }
        }
    }

    /** The person's imports, or one of them: never another person's token. */
    private function dir(Request $request, ?string $token = null): string
    {
        return 'imports/'.$request->user()->getKey().($token === null ? '' : '/'.$token);
    }
}
