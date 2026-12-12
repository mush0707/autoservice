<?php

namespace Tests\Feature\Warehouse;

use App\Models\Stock;
use App\Service\WorkOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\Clients\Builds;
use Tests\TestCase;
use Tests\Warehouse\Http;

/**
 * Every warehouse route (AS-002): a guest goes to the login, a person without the route's permission gets 403 and nothing
 * changes, a person holding only that permission gets past the check.
 */
final class WarehouseAccessTest extends TestCase
{
    use Builds, Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> name => [method, url, permission] */
    private function routes(): array
    {
        $cell = $this->aCell();
        $part = $this->part();
        $stock = $this->lay($part, $cell, '1');
        $description = $this->description();
        $kind = $this->kind();
        $model = $this->model();
        // «Ելք»'s answer names a work order's request (AS-021)
        $request = app(WorkOrderService::class)->addPart($this->workOrder(), ['part_id' => $part->id, 'quantity' => 1000]);
        $routes = [];
        foreach (Router::getRoutes()->getRoutes() as $route) {
            /** @var Route $route */
            $name = (string) $route->getName();
            if ($name !== 'warehouse' && ! str_starts_with($name, 'warehouse.')) {
                continue;
            }
            $url = '/'.strtr($route->uri(), [
                '{row}' => $cell->rack->row_id, '{rack}' => $cell->rack_id, '{cell}' => $cell->id, '{part}' => $part->id,
                '{stock}' => $stock->id, '{description}' => $description->id, '{section}' => $kind->section_id, '{kind}' => $kind->id,
                '{make}' => $model->make_id, '{vehicleModel}' => $model->id,
                '{token}' => '9b2f8a52-3c1d-4e5f-8a6b-7c8d9e0f1a2b', '{type}' => 'parts', // the import's leave and sample (AS-017)
                '{workOrderPart}' => $request->id,
            ]);
            $permission = collect($route->gatherMiddleware())->first(fn ($m) => is_string($m) && str_starts_with($m, 'permission:'));
            $routes[$name] = [collect($route->methods())->first(fn ($m) => $m !== 'HEAD'), $url, substr((string) $permission, 11)];
        }

        return $routes;
    }

    public function test_there_are_the_forty_four_routes_each_with_a_warehouse_permission(): void
    {
        $routes = $this->routes();

        // 39 and «Ելք»'s 5 (AS-021)
        $this->assertCount(44, $routes);
        foreach ($routes as $name => [, , $permission]) {
            $this->assertStringStartsWith('warehouse.', $permission, $name);
        }
    }

    public function test_a_guest_is_sent_to_the_login_from_every_route(): void
    {
        foreach ($this->routes() as $name => [$method, $url]) {
            $this->call($method, $url)->assertRedirect('/login');
        }
    }

    public function test_a_person_without_the_routes_permission_is_refused_and_nothing_changes(): void
    {
        $routes = $this->routes();
        foreach ($routes as $name => [$method, $url, $permission]) {
            $others = array_values(array_diff(array_keys(config('permissions')), [$permission]));
            $this->actingAs($this->personWith($others))->call($method, $url, ['quantity' => '0'])->assertForbidden();
        }
        $this->assertSame('1.000', Stock::query()->value('quantity'));
    }

    public function test_a_person_holding_only_the_routes_permission_gets_past_the_check(): void
    {
        foreach ($this->routes() as $name => [$method, $url, $permission]) {
            $status = $this->actingAs($this->personWith([$permission]))->from('/warehouse')->call($method, $url)->getStatusCode();
            $this->assertNotSame(403, $status, $name);
        }
    }
}
