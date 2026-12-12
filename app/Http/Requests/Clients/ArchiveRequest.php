<?php

namespace App\Http\Requests\Clients;

/** C3: archive or restore a client. */
final class ArchiveRequest extends ClientsRequest
{
    public function rules(): array
    {
        return ['is_archived' => ['required', 'boolean']];
    }
}
