<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Requests\Warehouse\ArchiveRequest;
use App\Http\Requests\Warehouse\PartRequest;
use App\Models\Part;
use App\Warehouse\Library\PartService;
use Illuminate\Http\RedirectResponse;

/** Scenarios C3–C5: add, edit, archive, delete a part. */
final class PartController
{
    public function __construct(private PartService $parts) {}

    public function store(PartRequest $request): RedirectResponse
    {
        return Flash::saved($this->parts->create($request->part())->id);
    }

    public function update(PartRequest $request, Part $part): RedirectResponse
    {
        $this->parts->update($part, $request->part());

        return Flash::saved();
    }

    public function archive(ArchiveRequest $request, Part $part): RedirectResponse
    {
        $this->parts->setArchived($part, $request->boolean('is_archived'));

        return Flash::saved();
    }

    /** Back to the parts' list: the part's own card is gone. */
    public function destroy(Part $part): RedirectResponse
    {
        $this->parts->delete($part);

        return redirect()->route('warehouse')->with('flash', ['type' => 'success', 'message' => __('app.warehouse.deleted'), 'id' => null]);
    }
}
