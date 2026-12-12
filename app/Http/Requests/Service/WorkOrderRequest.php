<?php

namespace App\Http\Requests\Service;

/** S2: a new work order — the client, its car, the arrival mileage (km), the complaint. */
final class WorkOrderRequest extends ServiceRequest
{
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'car_id' => ['required', 'integer', 'exists:cars,id'],
            'mileage' => ['required', 'integer', 'min:0', 'max:9999999'],
            'complaint' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
