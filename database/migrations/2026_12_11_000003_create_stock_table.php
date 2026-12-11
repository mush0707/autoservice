<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db.md § 4 (D-PX-968): the quantities live only here — a part in exactly one place (a cell or a described place), never
// below zero, one row per (part, place). No documents, no movements.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained('parts');
            $table->foreignId('cell_id')->nullable()->constrained('warehouse_cells');
            $table->foreignId('place_description_id')->nullable()->constrained('place_descriptions');
            $table->decimal('quantity', 12, 3);
            $table->timestamps();
            $table->index('cell_id');
            $table->index('place_description_id');
        });

        DB::statement('ALTER TABLE stock ADD CONSTRAINT stock_one_place_check CHECK ((cell_id IS NULL) <> (place_description_id IS NULL))');
        DB::statement('ALTER TABLE stock ADD CONSTRAINT stock_quantity_check CHECK (quantity >= 0)');
        DB::statement('CREATE UNIQUE INDEX stock_part_cell_unique ON stock (part_id, cell_id) WHERE cell_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX stock_part_description_unique ON stock (part_id, place_description_id) WHERE place_description_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock');
    }
};
