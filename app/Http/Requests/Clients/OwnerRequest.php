<?php

namespace App\Http\Requests\Clients;

/** C5: «Փոխել տիրոջը» — the new owner. */
final class OwnerRequest extends ClientsRequest
{
    public function rules(): array
    {
        return ['client_id' => ['required', 'integer', 'exists:clients,id']];
    }
}
