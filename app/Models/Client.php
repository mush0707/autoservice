<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A client (clients' db.md § 1, D-AS-23, -30): a person or a company (its ՀՎՀՀ), its phones, its cars — a client may have
 * none; archived, never deleted. `App\Clients\ClientService` writes it.
 */
#[Fillable(['kind', 'name', 'tax_number', 'email', 'note', 'is_archived'])]
class Client extends Model
{
    public const PERSON = 'person';

    public const COMPANY = 'company';

    public const KINDS = [self::PERSON, self::COMPANY];

    protected $attributes = ['kind' => self::PERSON, 'is_archived' => false];

    protected function casts(): array
    {
        return ['is_archived' => 'boolean'];
    }

    public function phones(): HasMany
    {
        return $this->hasMany(ClientPhone::class)->orderBy('sort')->orderBy('id');
    }

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class)->orderBy('id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }
}
