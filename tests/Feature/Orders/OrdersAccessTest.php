<?php

namespace Tests\Feature\Orders;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Orders\Builds;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** Every route of the orders (scenarios.md § The routes): a guest goes to the login, a person without its one key gets 403. */
final class OrdersAccessTest extends TestCase
{
    use Builds, Http, RefreshDatabase;

    /** @return list<array{0: string, 1: string, 2: string}> method, url, the permission it names */
    private function routes(Order $order, Invoice $invoice, OrderFile $file, Supplier $supplier): array
    {
        return [
            ['get', '/orders', 'orders.view'], ['get', '/orders/remaining', 'orders.view'], ['get', "/orders/{$order->id}", 'orders.view'],
            ['get', "/orders/invoices/{$invoice->id}", 'orders.view'], ['get', "/orders/invoices/{$invoice->id}/file", 'orders.view'],
            ['get', "/orders/{$order->id}/files/{$file->id}", 'orders.view'],
            ['get', '/orders/new', 'orders.manage'], ['get', "/orders/{$order->id}/edit", 'orders.manage'],
            ['post', '/orders', 'orders.manage'], ['put', "/orders/{$order->id}", 'orders.manage'], ['put', "/orders/{$order->id}/waiting", 'orders.manage'],
            ['put', "/orders/{$order->id}/active", 'orders.manage'], ['put', "/orders/{$order->id}/cancel", 'orders.manage'],
            ['post', '/orders/remaining/new', 'orders.manage'], ['post', "/orders/{$order->id}/files", 'orders.manage'],
            ['delete', "/orders/{$order->id}/files/{$file->id}", 'orders.manage'], ['put', "/orders/invoices/{$invoice->id}/customs", 'orders.manage'],
            ['post', '/orders/invoices/preview', 'orders.invoices.upload'], ['post', '/orders/invoices', 'orders.invoices.upload'],
            ['put', "/orders/invoices/{$invoice->id}/received", 'orders.receive'],
            ['post', '/suppliers', 'suppliers.manage'], ['put', "/suppliers/{$supplier->id}", 'suppliers.manage'], ['put', "/suppliers/{$supplier->id}/active", 'suppliers.manage'],
        ];
    }

    public function test_a_guest_goes_to_the_login_and_a_person_without_the_key_is_refused(): void
    {
        Storage::fake('local');
        $this->setUpHttp();
        $s = $this->supplier();
        $order = $this->order(['A-1' => '1'], $s, Order::ACTIVE, 'ORD-1');
        $file = app(\App\Orders\OrderService::class)->addFile($order, \Illuminate\Http\UploadedFile::fake()->create('a.pdf', 1), 'other', $this->someone());
        $invoice = $this->invoice([['A-1', '1', 'ORD-1']]);
        $routes = $this->routes($order, $invoice, $file, $s);
        $this->assertCount(23, $routes); // every route of the orders and the suppliers (RoutesTest counts them)

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect('/login');
        }

        $keys = array_values(array_unique(array_column($routes, 2)));
        foreach ($keys as $key) {
            // a person with every orders' key but this one (and orders.view, which opens the section)
            $person = $this->personWith(array_values(array_diff([...$keys, 'home.view'], [$key])));
            foreach ($routes as [$method, $url, $needs]) {
                if ($needs === $key) {
                    $this->actingAs($person)->{$method}($url)->assertForbidden();
                }
            }
        }
    }
}
