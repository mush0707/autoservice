<?php

namespace App\Http\Requests\Warehouse;

use App\Models\Part;
use App\Models\PartCode;
use Illuminate\Validation\Rule;

/** Scenarios C3, C4: a part's fields, its other codes and the models it fits. */
final class PartRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return [
            'kind_id' => ['required', 'integer', 'exists:part_kinds,id'],
            'name_hy' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'oem_code' => ['nullable', 'string', 'max:64'],
            'brand' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', Rule::in(Part::UNITS)],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'sale_price' => ['nullable', 'integer', 'min:0', 'max:2000000000'],
            'min_stock' => ['nullable', 'decimal:0,3', 'min:0', 'max:999999999'],
            'codes' => ['nullable', 'array', 'max:30'],
            'codes.*.code' => ['required', 'string', 'max:64'],
            'codes.*.type' => ['required', Rule::in(PartCode::TYPES)],
            'model_ids' => ['nullable', 'array', 'max:100'],
            'model_ids.*' => ['integer', 'distinct', 'exists:vehicle_models,id'],
        ];
    }

    /** @return array<string, mixed> what PartService::create() / update() take */
    public function part(): array
    {
        $data = $this->validated();

        return [
            ...$data,
            'sale_price' => (int) ($data['sale_price'] ?? 0),
            'min_stock' => (string) ($data['min_stock'] ?? '0'),
            'codes' => array_values($data['codes'] ?? []),
            'model_ids' => array_values(array_map('intval', $data['model_ids'] ?? [])),
        ];
    }
}
