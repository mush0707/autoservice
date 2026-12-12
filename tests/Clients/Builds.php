<?php

namespace Tests\Clients;

use App\Clients\CarService;
use App\Clients\ClientService;
use App\Models\Car;
use App\Models\Client;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Models\User;
use App\Models\WorkOrder;
use App\Service\WorkOrderService;

/**
 * The clients' and the service's records for the tests, made through the services so every rule is the real one. A test uses
 * it beside the warehouse's builders (`Tests\Warehouse\Http`, which carries `part()` and `model()`).
 */
trait Builds
{
    protected function by(): User
    {
        return User::query()->orderBy('id')->first() ?? User::factory()->create();
    }

    /** @param array<string, mixed> $more */
    protected function client(string $name = 'Արամ Պետրոսյան', string $phone = '091 23 45 67', array $more = []): Client
    {
        return app(ClientService::class)->save(null, $more + ['kind' => Client::PERSON, 'name' => $name, 'phones' => [['phone' => $phone]]], $this->by());
    }

    /** @param array<string, mixed> $more */
    protected function car(Client $client, array $more = []): Car
    {
        return app(CarService::class)->create($client, $more + ['model_id' => $this->model()->id, 'year' => 2023, 'plate' => '35 OS 350', 'mileage' => 1000], $this->by());
    }

    protected function workOrder(?Car $car = null, int $mileage = 1000, string $status = WorkOrder::ACCEPTED): WorkOrder
    {
        $car ??= $this->car($this->client());
        $svc = app(WorkOrderService::class);
        $order = $svc->create(['client_id' => $car->client_id, 'car_id' => $car->id, 'mileage' => $mileage, 'complaint' => 'Ճռռում է'], $this->by());
        foreach ([WorkOrder::IN_WORK, WorkOrder::READY] as $step) {
            if ($status === WorkOrder::ACCEPTED || ($status === WorkOrder::IN_WORK && $step === WorkOrder::READY)) {
                break;
            }
            $svc->step($order, $step, $this->by());
        }
        if ($status === WorkOrder::CANCELLED) {
            $svc->cancel($order, 'Չեկավ', $this->by());
        }

        return $order->refresh();
    }

    protected function service(string $name = 'Յուղի փոխարինում', int $price = 5000, string $group = 'Շարժիչ'): Service
    {
        $g = ServiceGroup::query()->firstOrCreate(['name_hy' => $group], ['name_en' => $group, 'sort' => 1]);

        return Service::query()->create(['group_id' => $g->id, 'name_hy' => $name, 'name_en' => $name, 'price' => $price]);
    }
}
