<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** An order's scenario (D-AS-4): seeded, not managed — today one, `china` «Պատվեր դեպի Չինաստան». */
#[Fillable(['key', 'name_hy', 'name_en'])]
class OrderScenario extends Model
{
    public const CHINA = 'china';

    /** The one scenario (its row seeded by `OrderScenarioSeeder`; made here when a fresh database has not been seeded). */
    public static function china(): self
    {
        return self::query()->firstOrCreate(['key' => self::CHINA], ['name_hy' => 'Պատվեր դեպի Չինաստան', 'name_en' => 'Order to China']);
    }
}
