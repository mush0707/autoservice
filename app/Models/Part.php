<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A spare part, a material or an accessory (db.md § 3); its section through its kind. */
#[Fillable(['kind_id', 'name_hy', 'name_en', 'oem_code', 'brand', 'unit', 'image_url', 'sale_price', 'min_stock', 'is_archived'])]
class Part extends Model
{
    public const UNITS = ['հատ', 'լ', 'կգ', 'մ', 'հավաքածու'];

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
