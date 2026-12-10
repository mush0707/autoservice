<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Requests\Warehouse\KindsOrderRequest;
use App\Http\Requests\Warehouse\MakeRequest;
use App\Http\Requests\Warehouse\NamesRequest;
use App\Http\Requests\Warehouse\VehicleModelRequest;
use App\Models\PartKind;
use App\Models\PartSection;
use App\Models\VehicleMake;
use App\Models\VehicleModel;
use App\Warehouse\Library\LibraryService;
use Illuminate\Http\RedirectResponse;

/** Scenarios C1, C6: sections and kinds, makes and models. */
final class LibraryController
{
    public function __construct(private LibraryService $library) {}

    public function updateSection(NamesRequest $request, PartSection $section): RedirectResponse
    {
        $this->library->renameSection($section, $request->validated('name_hy'), $request->validated('name_en'));

        return Flash::saved();
    }

    public function storeKind(NamesRequest $request, PartSection $section): RedirectResponse
    {
        $kind = $this->library->createKind($section, $request->validated('name_hy'), $request->validated('name_en'));

        return Flash::saved($kind->id);
    }

    public function updateKind(NamesRequest $request, PartKind $kind): RedirectResponse
    {
        $this->library->renameKind($kind, $request->validated('name_hy'), $request->validated('name_en'));

        return Flash::saved();
    }

    public function orderKinds(KindsOrderRequest $request, PartSection $section): RedirectResponse
    {
        $this->library->orderKinds($section, $request->validated('ids'));

        return Flash::saved();
    }

    public function storeMake(MakeRequest $request): RedirectResponse
    {
        return Flash::saved($this->library->saveMake(null, $request->validated('name'))->id);
    }

    public function updateMake(MakeRequest $request, VehicleMake $make): RedirectResponse
    {
        $this->library->saveMake($make, $request->validated('name'));

        return Flash::saved();
    }

    public function storeModel(VehicleModelRequest $request, VehicleMake $make): RedirectResponse
    {
        $model = $this->library->saveModel($make, null, $request->validated('name'), $request->validated('year_from'), $request->validated('year_to'));

        return Flash::saved($model->id);
    }

    public function updateModel(VehicleModelRequest $request, VehicleModel $vehicleModel): RedirectResponse
    {
        $this->library->saveModel($vehicleModel->make, $vehicleModel, $request->validated('name'), $request->validated('year_from'), $request->validated('year_to'));

        return Flash::saved();
    }
}
