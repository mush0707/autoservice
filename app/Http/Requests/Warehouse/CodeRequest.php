<?php

namespace App\Http\Requests\Warehouse;

/** K1 (D-AS-10): a part's new main code — the service refuses an empty one, one without a letter or digit, one held by another part of the brand. */
final class CodeRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:64']];
    }

    public function messages(): array
    {
        return [...parent::messages(), 'code.required' => __('app.warehouse.code_required')];
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }
}
