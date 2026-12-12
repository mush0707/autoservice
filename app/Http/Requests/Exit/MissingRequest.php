<?php

namespace App\Http\Requests\Exit;

/**
 * S6 «Պատվիրել պակասը» and O10 «Կցել պատվերին»: the picked lines with their quantities; an order to attach to (S6: none makes a
 * new draft; O10: required, with its supplier).
 */
final class MissingRequest extends ExitRequest
{
    public function rules(): array
    {
        $remaining = $this->routeIs('orders.remaining.attach');

        return [
            'supplier_id' => $remaining ? ['required', 'integer', 'exists:suppliers,id'] : ['nullable'],
            'order_id' => [$remaining ? 'required' : 'nullable', 'integer'],
            'lines' => ['required', 'array', 'max:'.self::MAX_LINES],
            'lines.*' => ['array'],
            'lines.*.line_id' => ['required', 'integer', 'distinct'],
            'lines.*.quantity' => self::quantity(),
        ];
    }

    /** @return list<array{line_id: int, quantity: int}> */
    public function picked(): array
    {
        return array_values(array_map(fn (array $l) => ['line_id' => (int) $l['line_id'], 'quantity' => self::milli($l['quantity'])], (array) $this->validated('lines')));
    }

    public function orderId(): ?int
    {
        $id = $this->validated('order_id');

        return $id === null ? null : (int) $id;
    }
}
