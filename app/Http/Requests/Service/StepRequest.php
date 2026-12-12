<?php

namespace App\Http\Requests\Service;

use App\Models\WorkOrder;
use Illuminate\Validation\Rule;

/** S5 (this ticket's part): the next step — «Աշխատանքում» or «Պատրաստ»; «Հանձնված» is taken so the service refuses it in its words (B-WORK-9). */
final class StepRequest extends ServiceRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::in([WorkOrder::IN_WORK, WorkOrder::READY, WorkOrder::HANDED_OVER])]];
    }
}
