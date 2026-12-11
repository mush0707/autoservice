<?php

namespace App\Orders;

use App\Models\Supplier;
use App\Warehouse\Text;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * The suppliers' list (O11, D-AS-11 (7)): add, edit, archive / restore. The name is unique ignoring case and spaces — the
 * refusal names the supplier that holds it; an archived supplier keeps its orders and is no longer offered for a new one.
 */
final class SupplierService
{
    /** @param array{name: string, country?: ?string, phone?: ?string, email?: ?string, note?: ?string} $data */
    public function save(?Supplier $supplier, array $data): Supplier
    {
        $fields = [
            'name' => Text::clean($data['name']),
            'country' => self::orNull($data['country'] ?? null),
            'phone' => self::orNull($data['phone'] ?? null),
            'email' => self::orNull($data['email'] ?? null),
            'note' => isset($data['note']) && trim($data['note']) !== '' ? trim($data['note']) : null,
        ];
        $holder = Supplier::query()->whereRaw("lower(regexp_replace(name, '\\s', '', 'g')) = ?", [self::key($fields['name'])])
            ->when($supplier, fn ($q) => $q->whereKeyNot($supplier->id))->first();
        if ($holder !== null) {
            throw Refusal::on('name', 'supplier_taken', ['name' => $holder->name]);
        }

        try {
            // in a savepoint: a parallel save of the same name meets the unique index, and the person gets the same refusal
            return DB::transaction(function () use ($supplier, $fields) {
                $supplier ??= new Supplier;
                $supplier->fill($fields)->save();

                return $supplier;
            });
        } catch (UniqueConstraintViolationException) {
            throw Refusal::on('name', 'supplier_taken', ['name' => $fields['name']]);
        }
    }

    public function setActive(Supplier $supplier, bool $active): void
    {
        $supplier->update(['is_active' => $active]);
    }

    /** The name as compared: no spaces at all, lower case (the unique index's expression). */
    public static function key(string $name): string
    {
        return mb_strtolower((string) preg_replace('/\s/u', '', $name));
    }

    private static function orNull(?string $text): ?string
    {
        $text = Text::clean((string) $text);

        return $text === '' ? null : $text;
    }
}
