<?php

namespace App\Http\Requests\Service;

/**
 * S3: a work of the order — on add, from the library (`service_id`, the price may be changed) or typed (the name and price
 * required); on edit, the name, the price and the note.
 */
final class WorkRequest extends ServiceRequest
{
    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return [
                'service_id' => ['nullable', 'integer', 'exists:services,id'],
                'name' => ['required_without:service_id', 'nullable', 'string', 'max:255'],
                'price' => ['required_without:service_id', ...self::price(false)],
                'note' => ['nullable', 'string', 'max:1000'],
            ];
        }

        // an edit sends only what the person changed: a value left out keeps what another person saved meanwhile (AS-006)
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'price' => ['sometimes', ...self::price()],
            'note' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array{service_id?: ?int, name?: ?string, price?: ?int, note?: ?string} on an edit only the keys sent */
    public function work(): array
    {
        $v = $this->validated();
        if (! $this->isMethod('POST')) {
            return $v; // the service casts the price
        }

        return [
            'service_id' => isset($v['service_id']) ? (int) $v['service_id'] : null,
            'name' => $v['name'] ?? null,
            'price' => isset($v['price']) ? (int) $v['price'] : null,
            'note' => $v['note'] ?? null,
        ];
    }
}
