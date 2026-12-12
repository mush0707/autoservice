<?php

namespace App\Http\Requests\Service;

/** S9: archive or restore a work of the library. */
final class ArchiveRequest extends ServiceRequest
{
    public function rules(): array
    {
        return ['is_archived' => ['required', 'boolean']];
    }
}
