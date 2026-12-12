<?php

namespace App\Http\Requests\Service;

/** S7: the cancel's reason, required. */
final class CancelRequest extends ServiceRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:1000']];
    }
}
