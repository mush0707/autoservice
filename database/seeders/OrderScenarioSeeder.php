<?php

namespace Database\Seeders;

use App\Models\OrderScenario;
use Illuminate\Database\Seeder;

/** The orders' one scenario (D-AS-4: seeded, not managed): `china` «Պատվեր դեպի Չինաստան». Idempotent. */
class OrderScenarioSeeder extends Seeder
{
    public function run(): void
    {
        OrderScenario::china();
    }
}
