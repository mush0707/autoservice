<?php

namespace App\Http\Requests\Service;

/** S9: a work of the services library — its group, its names, its default price in whole drams. */
final class LibraryServiceRequest extends ServiceRequest
{
    public function rules(): array
    {
        return [
            'group_id' => ['required', 'integer', 'exists:service_groups,id'],
            'name_hy' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'price' => self::price(),
        ];
    }
}
