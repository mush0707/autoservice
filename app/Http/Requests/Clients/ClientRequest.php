<?php

namespace App\Http\Requests\Clients;

use App\Models\Client;
use Illuminate\Validation\Rule;

/**
 * C2: the client's form — person or company, the name, the phones (one at least), a company's ՀՎՀՀ (8 digits), the e-mail,
 * the note; on create, optionally the first car (`car.*`, C4).
 */
final class ClientRequest extends ClientsRequest
{
    public const MAX_PHONES = 10;

    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(Client::KINDS)],
            'name' => ['required', 'string', 'max:255'],
            // B-CLIENT-3: a person's ՀՎՀՀ is dropped, never refused (the person's form has no such field)
            'tax_number' => ['exclude_unless:kind,company', 'nullable', 'string', 'regex:/^\d{8}$/'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'phones' => ['required', 'array', 'min:1', 'max:'.self::MAX_PHONES],
            'phones.*' => ['array'],
            'phones.*.phone' => ['required', 'string', 'max:32'],
            'phones.*.label' => ['nullable', 'string', 'max:64'],
            ...($this->isMethod('POST') ? ['car' => ['nullable', 'array'], ...self::carRules('car.', false)] : []),
        ];
    }

    /** @return array{kind: string, name: string, tax_number: ?string, email: ?string, note: ?string, phones: list<array{phone: string, label: ?string}>, car: ?array<string, mixed>} */
    public function client(): array
    {
        $v = $this->validated();

        return [
            'kind' => $v['kind'], 'name' => $v['name'], 'tax_number' => $v['tax_number'] ?? null, 'email' => $v['email'] ?? null, 'note' => $v['note'] ?? null,
            'phones' => array_values(array_map(fn (array $p) => ['phone' => (string) $p['phone'], 'label' => $p['label'] ?? null], $v['phones'])),
            'car' => ! empty($v['car']) ? $v['car'] : null,
        ];
    }
}
