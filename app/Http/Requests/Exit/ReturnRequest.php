<?php

namespace App\Http\Requests\Exit;

/** W4: a return of a sale — its lines, how many of each and whether it came back broken; a note. */
final class ReturnRequest extends ExitRequest
{
    public function rules(): array
    {
        return [
            'sale_id' => ['required', 'integer', 'exists:sales,id'],
            'note' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'max:'.self::MAX_LINES],
            'lines.*' => ['array'],
            'lines.*.sale_line_id' => ['required', 'integer', 'distinct'],
            'lines.*.quantity' => self::quantity(),
            'lines.*.broken' => ['sometimes', 'boolean'],
        ];
    }

    /** @return list<array{sale_line_id: int, quantity: int, broken: bool}> */
    public function lines(): array
    {
        return array_values(array_map(fn (array $l) => [
            'sale_line_id' => (int) $l['sale_line_id'], 'quantity' => self::milli($l['quantity']), 'broken' => (bool) ($l['broken'] ?? false),
        ], (array) $this->validated('lines')));
    }
}
