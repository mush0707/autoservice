<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Requests\Warehouse\ActiveRequest;
use App\Http\Requests\Warehouse\CellsStoreRequest;
use App\Http\Requests\Warehouse\CellUpdateRequest;
use App\Http\Requests\Warehouse\LevelRequest;
use App\Http\Requests\Warehouse\WarehouseUpdateRequest;
use App\Models\Warehouse;
use App\Models\WarehouseCell;
use App\Models\WarehouseRack;
use App\Models\WarehouseRow;
use App\Warehouse\Structure\StructureService;
use Illuminate\Http\RedirectResponse;

/** Scenarios A2–A6: the warehouse, its rows, racks and cells. Every answer goes back to the page with a flash note. */
final class StructureController
{
    public function __construct(private StructureService $structure) {}

    public function updateWarehouse(WarehouseUpdateRequest $request): RedirectResponse
    {
        $this->structure->updateWarehouse(Warehouse::main(), $request->validated('name'), $request->validated('address'));

        return Flash::saved();
    }

    public function storeRow(LevelRequest $request): RedirectResponse
    {
        $row = $this->structure->createRow(Warehouse::main(), $request->validated('code'), $request->validated('name'));

        return Flash::saved($row->id);
    }

    public function updateRow(LevelRequest $request, WarehouseRow $row): RedirectResponse
    {
        $this->structure->updateRow($row, $request->validated('code'), $request->validated('name'));

        return Flash::saved();
    }

    public function rowActive(ActiveRequest $request, WarehouseRow $row): RedirectResponse
    {
        $this->structure->setRowActive($row, $request->boolean('is_active'));

        return Flash::saved();
    }

    public function storeRack(LevelRequest $request, WarehouseRow $row): RedirectResponse
    {
        $rack = $this->structure->createRack($row, $request->validated('code'), $request->validated('name'));

        return Flash::saved($rack->id);
    }

    public function updateRack(LevelRequest $request, WarehouseRack $rack): RedirectResponse
    {
        $this->structure->updateRack($rack, $request->validated('code'), $request->validated('name'));

        return Flash::saved();
    }

    public function rackActive(ActiveRequest $request, WarehouseRack $rack): RedirectResponse
    {
        $this->structure->setRackActive($rack, $request->boolean('is_active'));

        return Flash::saved();
    }

    /** A5: the flash names the cells made and the codes skipped because they were there already. */
    public function storeCells(CellsStoreRequest $request, WarehouseRack $rack): RedirectResponse
    {
        $result = $this->structure->addCells($rack, $request->codes());
        $message = __('app.warehouse.cells_added', ['count' => count($result['created'])]);
        if ($result['skipped'] !== []) {
            $message .= ' '.__('app.warehouse.cells_skipped', ['count' => count($result['skipped']), 'codes' => implode(', ', $result['skipped'])]);
        }

        return back()->with('flash', ['type' => $result['created'] === [] ? 'warning' : 'success', 'message' => $message, ...$result]);
    }

    public function updateCell(CellUpdateRequest $request, WarehouseCell $cell): RedirectResponse
    {
        $this->structure->updateCell($cell, $request->validated('code'));

        return Flash::saved();
    }

    public function cellActive(ActiveRequest $request, WarehouseCell $cell): RedirectResponse
    {
        $this->structure->setCellActive($cell, $request->boolean('is_active'));

        return Flash::saved();
    }
}
