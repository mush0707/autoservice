<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// program/analysis/orders/db.md § 4 (D-AS-6 (1)): «Ստացված» puts the good quantity in the warehouse with no place yet — a
// `stock` row with neither a cell nor a description, at most one per part; placing it later is a move (D3). The check
// «exactly one place» becomes «not both».
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE stock DROP CONSTRAINT stock_one_place_check');
        DB::statement('ALTER TABLE stock ADD CONSTRAINT stock_one_place_check CHECK (cell_id IS NULL OR place_description_id IS NULL)');
        DB::statement('CREATE UNIQUE INDEX stock_part_no_place_unique ON stock (part_id) WHERE cell_id IS NULL AND place_description_id IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX stock_part_no_place_unique');
        DB::statement('ALTER TABLE stock DROP CONSTRAINT stock_one_place_check');
        DB::statement('ALTER TABLE stock ADD CONSTRAINT stock_one_place_check CHECK ((cell_id IS NULL) <> (place_description_id IS NULL))');
    }
};
