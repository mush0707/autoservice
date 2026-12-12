<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A group of the services library (clients' db.md § 2, S9): «Շարժիչ», «Ընթացային մաս», «Դիագնոստիկա» … */
#[Fillable(['name_hy', 'name_en', 'sort'])]
class ServiceGroup extends Model
{
    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'group_id')->orderBy('name_hy')->orderBy('id');
    }
}
