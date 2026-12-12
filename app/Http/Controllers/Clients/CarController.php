<?php

namespace App\Http\Controllers\Clients;

use App\Clients\CarService;
use App\Http\Requests\Clients\CarRequest;
use App\Http\Requests\Clients\OwnerRequest;
use App\Models\Car;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;

/** C4, C5: a car's create, edit and owner change — each answers back to the page with `flash`. */
final class CarController
{
    public function __construct(private CarService $cars) {}

    /** C4: a client's new car — back to the page that asked (the client's, or S2's form) with its id. */
    public function store(CarRequest $request, Client $client): RedirectResponse
    {
        $car = $this->cars->create($client, $request->car(), $request->user());

        return Flash::saved($car->id);
    }

    public function update(CarRequest $request, Car $car): RedirectResponse
    {
        $this->cars->update($car, $request->car());

        return Flash::saved($car->id);
    }

    public function owner(OwnerRequest $request, Car $car): RedirectResponse
    {
        $this->cars->changeOwner($car, Client::query()->findOrFail((int) $request->validated('client_id')), $request->user());

        return Flash::saved($car->id);
    }
}
