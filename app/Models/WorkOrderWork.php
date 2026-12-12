<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A work of a work order (S3): from the library (`service_id`, its name and price copied) or typed; the price editable while open. */
#[Fillable(['work_order_id', 'service_id', 'name', 'price', 'note'])]
class WorkOrderWork extends Model
{
    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
