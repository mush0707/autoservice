<?php

namespace App\Http\Requests\Warehouse;

use App\Models\Part;
use App\Models\PartCode;
use Illuminate\Validation\Rule;

/**
 * Scenarios C3, C4: a part's fields, its other codes and the models it fits — never its price (D-AS-3: the entry and the
 * price window set it). The main code is required for a new part and not taken on an edit (D-AS-10: K1 changes it).
 */
final class PartRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return [
            'kind_id' => ['required', 'integer', 'exists:part_kinds,id'],
            'name_hy' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'oem_code' => $this->route('part') ? ['exclude'] : ['required', 'string', 'max:64'],
            'brand' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', Rule::in(Part::UNITS)],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'min_stock' => ['nullable', 'decimal:0,3', 'min:0', 'max:999999999'],
            'codes' => ['nullable', 'array', 'max:30'],
            'codes.*.code' => ['required', 'string', 'max:64'],
            'codes.*.type' => ['required', Rule::in(PartCode::TYPES)],
            'model_ids' => ['nullable', 'array', 'max:100'],
            'model_ids.*' => ['integer', 'distinct', 'exists:vehicle_models,id'],
        ];
    }

    public function messages(): array
    {
        return [...parent::messages(), 'oem_code.required' => __('app.warehouse.code_required')];
    }

    /** @return array<string, mixed> what PartService::create() / update() take */
    public function part(): array
    {
        $data = $this->validated();

        return [
            ...$data,
            'min_stock' => (string) ($data['min_stock'] ?? '0'),
            'codes' => array_values($data['codes'] ?? []),
            'model_ids' => array_values(array_map('intval', $data['model_ids'] ?? [])),
        ];
    }
}
