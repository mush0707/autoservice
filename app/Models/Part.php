<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** A spare part, a material or an accessory (db.md § 3); its section through its kind. */
#[Fillable(['kind_id', 'name_hy', 'name_en', 'oem_code', 'brand', 'unit', 'image_url', 'sale_price', 'min_stock', 'is_archived'])]
class Part extends Model
{
    public const UNITS = ['հատ', 'լ', 'կգ', 'մ', 'հավաքածու'];

    /** D-AS-16: the units counted in whole numbers only — every quantity of such a part (B-STOCK-10); լ, կգ, մ keep three decimals. */
    public const WHOLE_UNITS = ['հատ', 'հավաքածու'];

    /** Every table that keeps a quantity of a part, with its quantity columns (the minimum is the part's own); an ignored
     *  invoice row counts nowhere (D-AS-12, B-INVOICE-11) and is left out by `quantityRows()`. */
    public const QUANTITY_COLUMNS = [
        'stock' => ['quantity'],
        'order_lines' => ['quantity', 'confirmed_quantity'],
        'invoice_lines' => ['quantity'],
        'damaged_items' => ['quantity'],
        'work_order_parts' => ['quantity', 'issued_quantity'],
        'sale_lines' => ['quantity'],
        'sale_return_lines' => ['quantity'],
        'write_offs' => ['quantity'],
    ];

    /** The rows of `$table` that hold a counted quantity (an ignored invoice row is kept, never counted). */
    public static function quantityRows(string $table): Builder
    {
        return DB::table($table)->when($table === 'invoice_lines', fn ($q) => $q->where('invoice_lines.is_ignored', false));
    }

    public static function countsWhole(?string $unit): bool
    {
        return in_array($unit, self::WHOLE_UNITS, true);
    }

    protected $attributes = ['unit' => 'հատ', 'sale_price' => 0, 'min_stock' => '0.000', 'is_archived' => false];

    protected function casts(): array
    {
        return ['sale_price' => 'integer', 'min_stock' => 'decimal:3', 'is_archived' => 'boolean'];
    }

    public function kind(): BelongsTo
    {
        return $this->belongsTo(PartKind::class, 'kind_id');
    }

    public function codes(): HasMany
    {
        return $this->hasMany(PartCode::class)->orderBy('id');
    }

    public function models(): BelongsToMany
    {
        return $this->belongsToMany(VehicleModel::class, 'part_vehicle_model')->withTimestamps();
    }

    public function stock(): HasMany
    {
        return $this->hasMany(Stock::class);
    }
}
