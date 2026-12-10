<?php

namespace App\Http\Requests\Warehouse;

use App\Warehouse\Structure\StructureService;

/** Scenario A5: one cell (`code`), or many at once (`from` … `to`, zero-padded to `width`, 2 by default). */
final class CellsStoreRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required_without:from', 'nullable', 'string', 'max:10', 'regex:'.self::CODE],
            'from' => ['required_without:code', 'nullable', 'integer', 'min:0', 'max:99999'],
            'to' => ['required_with:from', 'nullable', 'integer', 'min:0', 'max:99999'],
            'width' => ['nullable', 'integer', 'min:1', 'max:5'],
        ];
    }

    /** @return list<string> */
    public function codes(): array
    {
        if ($this->filled('code')) {
            return [(string) $this->validated('code')];
        }

        return StructureService::cellRange((string) $this->validated('from'), (string) $this->validated('to'), (int) ($this->validated('width') ?? 2));
    }
}
