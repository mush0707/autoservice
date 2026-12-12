<?php

namespace App\Http\Requests\Clients;

/** C4: a car — the model (make → model, the warehouse's), the year, the plate, the VIN, the mileage, a note. */
final class CarRequest extends ClientsRequest
{
    public function rules(): array
    {
        return self::carRules();
    }

    /** @return array<string, mixed> */
    public function car(): array
    {
        return $this->validated();
    }
}
