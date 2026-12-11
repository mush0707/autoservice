<?php

namespace App\Warehouse\Stock;

use App\Models\PlaceDescription;
use App\Models\WarehouseCell;

/**
 * Where a part lies: a cell, or a described place outside the cells (db.md § 4) — or, for what an invoice brought in and nobody
 * has placed yet, no place at all (orders' db.md § 4, D-AS-6 (1): «Չդասավորված»). Never both.
 */
final readonly class Place
{
    private function __construct(public ?WarehouseCell $cell, public ?PlaceDescription $description) {}

    public static function cell(WarehouseCell $cell): self
    {
        return new self($cell, null);
    }

    public static function described(PlaceDescription $description): self
    {
        return new self(null, $description);
    }

    /** Received, not placed yet (O8 «Ստացված»): at most one such row per part; placing it is a move (D3). */
    public static function none(): self
    {
        return new self(null, null);
    }

    public function isNone(): bool
    {
        return $this->cell === null && $this->description === null;
    }

    /** @return array{cell_id: ?int, place_description_id: ?int} */
    public function columns(): array
    {
        return ['cell_id' => $this->cell?->id, 'place_description_id' => $this->description?->id];
    }

    public function label(): string
    {
        return $this->cell?->full_code ?? $this->description?->text ?? __('app.warehouse.no_place');
    }
}
