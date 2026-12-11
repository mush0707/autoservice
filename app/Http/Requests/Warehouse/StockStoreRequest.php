<?php

namespace App\Http\Requests\Warehouse;

use App\Models\Part;
use App\Warehouse\Price\PriceService;
use Illuminate\Validation\Validator;

/**
 * Scenario E1 (D-AS-3; D1 grown): enter a part — the part from the library (`part_id`) or a new one by its name and kind
 * and its main code (`new_part`, Q1 (a); the code — D-AS-10), the quantity there is now (added to what lies in that place, Q2 (a)), the place, and the sale price
 * (`sale_price`, whole drams; left out = unchanged). A new part needs `warehouse.parts.manage`; a price other than the
 * part's current one needs `warehouse.prices.manage` — without them the request is refused (403), not quietly trimmed.
 */
final class StockStoreRequest extends PlaceRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($this->filled('new_part') && ! $user->hasPermission('warehouse.parts.manage')) {
            return false;
        }
        if ($this->filled('sale_price') && ! $user->hasPermission('warehouse.prices.manage')) {
            // the price shown read-only may come back unchanged; any other number is a price change
            $current = $this->filled('part_id') ? Part::query()->whereKey((int) $this->input('part_id'))->value('sale_price') : 0;

            // an unknown part is the rules' refusal on its field (422), not a 403
            return $current === null || (string) $this->input('sale_price') === (string) $current;
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'part_id' => ['nullable', 'required_without:new_part', 'prohibits:new_part', 'integer', 'exists:parts,id'],
            'new_part' => ['nullable', 'array:name_hy,kind_id,oem_code'],
            'new_part.name_hy' => ['required_with:new_part', 'string', 'max:255'],
            'new_part.kind_id' => ['required_with:new_part', 'integer', 'exists:part_kinds,id'],
            'new_part.oem_code' => ['required_with:new_part', 'string', 'max:64'],
            'sale_price' => ['nullable', 'integer', 'min:0', 'max:'.PriceService::MAX],
            ...$this->placeRules(),
        ];
    }

    public function messages(): array
    {
        $whole = __('app.warehouse.price_whole');

        return [
            ...parent::messages(),
            'part_id.required_without' => __('app.warehouse.part_or_new'),
            'part_id.prohibits' => __('app.warehouse.part_or_new'),
            'new_part.oem_code.required_with' => __('app.warehouse.code_required'),
            'sale_price.integer' => $whole, 'sale_price.min' => $whole,
        ];
    }

    public function after(): array
    {
        return [...parent::after(), function (Validator $validator) {
            // D-AS-10 (Q1 (a)): a part without its main code is not entered until it gets one (K1)
            if ($this->filled('part_id') && ! $validator->errors()->has('part_id')
                && Part::query()->whereKey((int) $this->input('part_id'))->whereNull('oem_code')->exists()) {
                $validator->errors()->add('part_id', __('app.warehouse.part_no_code'));
            }
        }, function (Validator $validator) {
            // E1: a part with no price yet (a new one, or one at 0) gets its price here — when the person may set it
            if ($this->filled('sale_price') || ! $this->user()->hasPermission('warehouse.prices.manage') || $validator->errors()->has('part_id')) {
                return;
            }
            $current = $this->filled('part_id') ? (int) Part::query()->whereKey((int) $this->input('part_id'))->value('sale_price') : 0;
            if ($current === 0) {
                $validator->errors()->add('sale_price', __('app.warehouse.price_required'));
            }
        }];
    }

    /** @return array{name_hy: string, kind_id: int, oem_code: string}|null */
    public function newPart(): ?array
    {
        $new = $this->validated('new_part');

        return $new ? ['name_hy' => (string) $new['name_hy'], 'kind_id' => (int) $new['kind_id'], 'oem_code' => (string) $new['oem_code']] : null;
    }

    /** The price to write — never for a person without the prices' key (only the unchanged price got past authorize()). */
    public function salePrice(): ?int
    {
        if (! $this->user()->hasPermission('warehouse.prices.manage')) {
            return null;
        }
        $price = $this->validated('sale_price');

        return $price === null ? null : (int) $price;
    }
}
