<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Requests\Warehouse\DescriptionRequest;
use App\Models\PlaceDescription;
use App\Warehouse\Places\DescriptionLibrary;
use Illuminate\Http\RedirectResponse;

/** Scenario B2: rename a description (everywhere it is used), delete one that holds nothing. */
final class DescriptionController
{
    public function __construct(private DescriptionLibrary $library) {}

    public function update(DescriptionRequest $request, PlaceDescription $description): RedirectResponse
    {
        $this->library->rename($description, $request->validated('text'));

        return Flash::saved();
    }

    public function destroy(PlaceDescription $description): RedirectResponse
    {
        $this->library->delete($description);

        return back()->with('flash', ['type' => 'success', 'message' => __('app.warehouse.deleted'), 'id' => null]);
    }
}
