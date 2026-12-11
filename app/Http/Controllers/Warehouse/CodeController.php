<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Requests\Warehouse\CodeRequest;
use App\Models\Part;
use App\Warehouse\Code\CodeService;
use Illuminate\Http\RedirectResponse;

/** Scenario K1 (D-AS-10): the main code's window — a new code, written to the history; the same code writes nothing. */
final class CodeController
{
    public function __construct(private CodeService $codes) {}

    public function update(CodeRequest $request, Part $part): RedirectResponse
    {
        $change = $this->codes->change($part, $request->code(), $request->user());

        return Flash::saved($change?->id);
    }
}
