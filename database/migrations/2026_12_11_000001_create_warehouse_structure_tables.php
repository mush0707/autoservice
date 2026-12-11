<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// db.md § 2 (D-PX-967): KKTK's storages → sections → shelves → cells without its departments, read as
// warehouse → row (շարք) → rack (դարակաշար) → cell (բջիջ); no size / capacity — the person picks the cell.
// Nothing is deleted: a row, a rack or a cell is switched off (is_active), never removed.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('warehouse_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->string('code', 10);
            $table->string('name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['warehouse_id', 'code']);
        });

        Schema::create('warehouse_racks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('row_id')->constrained('warehouse_rows');
            $table->string('code', 10);
            $table->string('name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['row_id', 'code']);
        });

        Schema::create('warehouse_cells', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->foreignId('rack_id')->constrained('warehouse_racks');
            $table->string('code', 10);
            $table->string('full_code', 40);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['warehouse_id', 'full_code']);
            $table->index('rack_id');
        });

        Schema::create('place_descriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->string('text');
            $table->string('text_norm');
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamps();
            $table->unique(['warehouse_id', 'text_norm']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('place_descriptions');
        Schema::dropIfExists('warehouse_cells');
        Schema::dropIfExists('warehouse_racks');
        Schema::dropIfExists('warehouse_rows');
        Schema::dropIfExists('warehouses');
    }
};
