<?php

namespace App\Http\Controllers\Orders;

use App\Http\Requests\Orders\InvoiceFileRequest;
use App\Http\Requests\Orders\ReceiveRequest;
use App\Models\Invoice;
use App\Orders\Invoice\InvoiceService;
use App\Orders\OrderService;
use App\Warehouse\Quantity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * O7, O8: the invoice's upload from the page's global button — the preview answers the page back (`flash.preview`, the
 * warehouse import's way: no JSON API), «Հաստատել» sends the same file again with the number — and its two steps.
 */
final class InvoiceController
{
    public function __construct(private InvoiceService $invoices) {}

    public function preview(InvoiceFileRequest $request): RedirectResponse
    {
        set_time_limit(120);

        return back()->with('flash', ['type' => 'preview', 'message' => null, 'preview' => $this->invoices->preview($request->file('file'))]);
    }

    public function store(InvoiceFileRequest $request): RedirectResponse
    {
        set_time_limit(120);
        $invoice = $this->invoices->save($request->file('file'), (string) $request->validated('number'), $request->user());

        return Flash::saved($invoice->id, [], redirect()->route('orders.invoices.show', $invoice));
    }

    public function customs(Invoice $invoice): RedirectResponse
    {
        $this->invoices->customs($invoice, request()->user());

        return Flash::saved($invoice->id);
    }

    public function received(ReceiveRequest $request, Invoice $invoice): RedirectResponse
    {
        $done = $this->invoices->receive($invoice, $request->damaged(), $request->user());

        return back()->with('flash', [
            'type' => 'success', 'id' => $invoice->id,
            'message' => __('app.orders.received', ['stocked' => Quantity::human($done['stocked']), 'damaged' => Quantity::human($done['damaged'])]),
        ]);
    }

    public function file(Invoice $invoice): StreamedResponse
    {
        abort_unless(Storage::disk(OrderService::DISK)->exists($invoice->file_path), 404);

        return Storage::disk(OrderService::DISK)->download($invoice->file_path, $invoice->original_name);
    }
}
