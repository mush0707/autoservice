<?php

namespace App\Http\Controllers\Service;

use App\Http\Requests\Exit\MissingRequest;
use App\Http\Requests\Service\CancelRequest;
use App\Http\Requests\Service\PartLineRequest;
use App\Http\Requests\Service\StepRequest;
use App\Http\Requests\Service\WorkOrderRequest;
use App\Http\Requests\Service\WorkRequest;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Models\WorkOrderWork;
use App\Orders\MissingService;
use App\Service\WorkOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** S2–S7: a work order's create, steps, «Հանձնել», the missing ordered, cancel, works and parts — each answers back to the page with `flash`. */
final class WorkOrderController
{
    public function __construct(private WorkOrderService $orders) {}

    /** S2: the new work order's page is its own (`/service/{workOrder}`). */
    public function store(WorkOrderRequest $request): RedirectResponse
    {
        $order = $this->orders->create($request->validated(), $request->user());

        return Flash::saved($order->id, [], redirect()->route('service.show', $order));
    }

    public function status(StepRequest $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->orders->step($workOrder, (string) $request->validated('status'), $request->user());

        return Flash::saved($workOrder->id);
    }

    /**
     * S5 «Հանձնել»: the sale of what the warehouse reserved; the answer names the sale and the requests left out (D-AS-37 Q1).
     */
    public function handOver(WorkOrder $workOrder, Request $request): RedirectResponse
    {
        ['sale' => $sale, 'dropped' => $dropped] = $this->orders->handOver($workOrder, $request->user());

        return Flash::saved($workOrder->id, [
            'sale' => $sale ? ['id' => $sale->id, 'number' => $sale->number, 'total' => $sale->total] : null,
            'dropped' => $dropped,
            'message' => $dropped === [] ? __('app.service.handed_over') : __('app.service.handed_over_dropped', ['parts' => implode(', ', $dropped)]),
        ]);
    }

    /** S6 «Պատվիրել պակասը»: a new draft order (its page next) or the lines attached to an existing one (the page stays). */
    public function orderMissing(MissingRequest $request, WorkOrder $workOrder, MissingService $missing): RedirectResponse
    {
        $order = $missing->order($workOrder, $request->picked(), $request->orderId(), $request->user());

        return Flash::saved($workOrder->id, ['order' => ['id' => $order->id, 'number' => $order->number]]);
    }

    public function cancel(CancelRequest $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->orders->cancel($workOrder, (string) $request->validated('reason'), $request->user());

        return Flash::saved($workOrder->id);
    }

    public function storeWork(WorkRequest $request, WorkOrder $workOrder): RedirectResponse
    {
        return Flash::saved($this->orders->addWork($workOrder, $request->work())->id);
    }

    public function updateWork(WorkRequest $request, WorkOrder $workOrder, WorkOrderWork $work): RedirectResponse
    {
        $this->orders->updateWork($work, $request->work());

        return Flash::saved($work->id);
    }

    public function destroyWork(WorkOrder $workOrder, WorkOrderWork $work): RedirectResponse
    {
        $this->orders->removeWork($work);

        return Flash::saved(null);
    }

    public function storePart(PartLineRequest $request, WorkOrder $workOrder): RedirectResponse
    {
        return Flash::saved($this->orders->addPart($workOrder, $request->line())->id);
    }

    public function updatePart(PartLineRequest $request, WorkOrder $workOrder, WorkOrderPart $part): RedirectResponse
    {
        $this->orders->updatePart($part, $request->line());

        return Flash::saved($part->id);
    }

    public function destroyPart(WorkOrder $workOrder, WorkOrderPart $part): RedirectResponse
    {
        $this->orders->removePart($part);

        return Flash::saved(null);
    }
}
