<?php

namespace App\Warehouse\Stock;

use App\Models\PlaceDescription;
use App\Models\WarehouseCell;

/** Where a part lies: a cell, or a described place outside the cells (db.md § 4 — exactly one of the two). */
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

    /** @return array{cell_id: ?int, place_description_id: ?int} */
    public function columns(): array
    {
        return ['cell_id' => $this->cell?->id, 'place_description_id' => $this->description?->id];
    }

    public function label(): string
    {
        return $this->cell !== null ? $this->cell->full_code : $this->description->text;
    }
}
