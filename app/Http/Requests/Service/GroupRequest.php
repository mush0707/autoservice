<?php

namespace App\Http\Requests\Service;

/** S9: a group of the services library — its names in Armenian and English, its place in the list. */
final class GroupRequest extends ServiceRequest
{
    public function rules(): array
    {
        return [
            'name_hy' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
