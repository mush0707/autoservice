<?php

namespace App\Http\Controllers\Orders;

use App\Http\Requests\Orders\ActivateRequest;
use App\Http\Requests\Orders\CancelRequest;
use App\Http\Requests\Orders\OrderFileRequest;
use App\Http\Requests\Orders\OrderRequest;
use App\Models\Order;
use App\Models\OrderFile;
use App\Orders\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** O2–O6: an order's create, edit, steps, cancel and files — each answers back to the page with `flash`. */
final class OrderController
{
    public function __construct(private OrderService $orders) {}

    /** O2: the new order's page is the order's own (`/orders/{order}`). */
    public function store(OrderRequest $request): RedirectResponse
    {
        $order = $this->orders->create($request->order(), $request->user(), $request->toWaiting());

        return Flash::saved($order->id, [], redirect()->route('orders.show', $order));
    }

    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        $this->orders->update($order, $request->order(), $request->user(), $request->toWaiting());

        return Flash::saved($order->id);
    }

    public function waiting(Order $order): RedirectResponse
    {
        $this->orders->toWaiting($order, request()->user());

        return Flash::saved($order->id);
    }

    public function active(ActivateRequest $request, Order $order): RedirectResponse
    {
        $this->orders->activate($order, (string) $request->validated('supplier_order_no'), $request->file('file'), $request->user());

        return Flash::saved($order->id);
    }

    public function cancel(CancelRequest $request, Order $order): RedirectResponse
    {
        $this->orders->cancel($order, (string) $request->validated('reason'), $request->user());

        return Flash::saved($order->id);
    }

    public function storeFile(OrderFileRequest $request, Order $order): RedirectResponse
    {
        $file = $this->orders->addFile($order, $request->file('file'), (string) $request->validated('kind'), $request->user());

        return Flash::saved($file->id);
    }

    public function destroyFile(Order $order, OrderFile $file): RedirectResponse
    {
        $this->orders->deleteFile($order, $file);

        return back()->with('flash', ['type' => 'success', 'message' => __('app.orders.deleted'), 'id' => null]);
    }

    public function downloadFile(Order $order, OrderFile $file): StreamedResponse
    {
        abort_unless(Storage::disk(OrderService::DISK)->exists($file->path), 404);

        return Storage::disk(OrderService::DISK)->download($file->path, $file->original_name);
    }
}
