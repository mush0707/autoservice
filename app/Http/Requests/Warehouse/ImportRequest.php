<?php

namespace App\Http\Requests\Warehouse;

/** Scenario C7: a dry run (`apply` false) or the import itself. */
final class ImportRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['apply' => ['required', 'boolean']];
    }
}
