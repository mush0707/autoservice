<?php

namespace App\Http\Requests\Exit;

/** W2: the places and how many from each; none is «Չկա» (nothing given, all missing). */
final class AnswerRequest extends ExitRequest
{
    public function rules(): array
    {
        return [
            'picks' => ['present', 'array', 'max:'.self::MAX_LINES],
            'picks.*' => ['array'],
            'picks.*.stock_id' => ['required', 'integer', 'distinct'],
            'picks.*.quantity' => self::quantity(),
        ];
    }

    /** @return list<array{stock_id: int, quantity: int}> */
    public function picks(): array
    {
        return array_values(array_map(fn (array $p) => ['stock_id' => (int) $p['stock_id'], 'quantity' => self::milli($p['quantity'])], (array) $this->validated('picks')));
    }
}
