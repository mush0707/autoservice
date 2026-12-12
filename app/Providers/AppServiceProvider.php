<?php

namespace App\Providers;

use App\Service\WorkOrderCancelled;
use App\Warehouse\Exit\RequestService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // S7 / B-WORK-16, D-AS-30 Q2 (a): a cancelled work order's reservations are released by themselves, inside the cancel's
        // transaction — a failed release cancels nothing.
        Event::listen(WorkOrderCancelled::class, fn (WorkOrderCancelled $e) => app(RequestService::class)->release($e->order));
    }
}
