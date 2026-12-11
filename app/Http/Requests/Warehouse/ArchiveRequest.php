<?php

namespace App\Http\Requests\Warehouse;

/** Scenario C5: archive or bring back a part. */
final class ArchiveRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['is_archived' => ['required', 'boolean']];
    }
}
