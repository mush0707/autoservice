<?php

namespace App\Http\Requests\Warehouse;

use App\Models\Warehouse;
use App\Models\WarehouseCell;
use App\Warehouse\Places\DescriptionLibrary;
use App\Warehouse\Quantity;
use App\Warehouse\Stock\Place;
use Illuminate\Validation\Validator;

/**
 * Scenarios D1, D3: a quantity and a place — a cell (`cell_id`, picked from the tree or by its code) or a description
 * (`description`, typed with the autocomplete; a new text joins the library) — exactly one of the two.
 */
abstract class PlaceRequest extends WarehouseRequest
{
    /** @return array<string, list<mixed>> */
    protected function placeRules(): array
    {
        return [
            'quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:999999999'],
            'cell_id' => ['nullable', 'integer', 'exists:warehouse_cells,id'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $cell = $this->filled('cell_id');
            $text = $this->filled('description');
            if (! $cell && ! $text) {
                $validator->errors()->add('cell_id', __('app.warehouse.place_required'));
            } elseif ($cell && $text) {
                $validator->errors()->add('cell_id', __('app.warehouse.place_one'));
            }
        }];
    }

    public function place(): Place
    {
        if ($this->filled('cell_id')) {
            return Place::cell(WarehouseCell::query()->findOrFail($this->validated('cell_id')));
        }

        return Place::described(app(DescriptionLibrary::class)->findOrCreate(Warehouse::main(), (string) $this->validated('description')));
    }

    public function milli(): int
    {
        return Quantity::toMilli((string) $this->validated('quantity'));
    }
}
