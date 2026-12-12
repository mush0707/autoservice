<?php

namespace App\Http\Requests\Exit;

use App\Models\WriteOff;
use Illuminate\Validation\Rule;

/** W5: a place (a stock row) or an order's damaged item, the quantity, the reason from the fixed list, a note («Այլ» needs it). */
final class WriteOffRequest extends ExitRequest
{
    public function rules(): array
    {
        return [
            // one source: a place or a damaged item, never both (B-WRITEOFF-3)
            'stock_id' => ['required_without:damaged_item_id', 'prohibits:damaged_item_id', 'nullable', 'integer'],
            'damaged_item_id' => ['nullable', 'integer', 'exists:damaged_items,id'],
            'quantity' => self::quantity(),
            'reason' => ['required', 'string', Rule::in(WriteOff::REASONS)],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array{stock_id: ?int, damaged_item_id: ?int, quantity: int, reason: string, note: ?string} */
    public function writeOff(): array
    {
        $v = $this->validated();

        return [
            'stock_id' => isset($v['stock_id']) ? (int) $v['stock_id'] : null,
            'damaged_item_id' => isset($v['damaged_item_id']) ? (int) $v['damaged_item_id'] : null,
            'quantity' => self::milli($v['quantity']), 'reason' => (string) $v['reason'], 'note' => $v['note'] ?? null,
        ];
    }
}
