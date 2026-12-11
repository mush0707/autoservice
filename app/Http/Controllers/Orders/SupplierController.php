<?php

namespace App\Http\Controllers\Orders;

use App\Http\Requests\Orders\SupplierActiveRequest;
use App\Http\Requests\Orders\SupplierRequest;
use App\Models\Supplier;
use App\Orders\SupplierService;
use Illuminate\Http\RedirectResponse;

/** O11: the suppliers' window — add, edit, archive / restore; back to the page with `flash`. */
final class SupplierController
{
    public function __construct(private SupplierService $suppliers) {}

    public function store(SupplierRequest $request): RedirectResponse
    {
        return Flash::saved($this->suppliers->save(null, $request->validated())->id);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        return Flash::saved($this->suppliers->save($supplier, $request->validated())->id);
    }

    public function active(SupplierActiveRequest $request, Supplier $supplier): RedirectResponse
    {
        $this->suppliers->setActive($supplier, $request->boolean('is_active'));

        return Flash::saved($supplier->id);
    }
}
