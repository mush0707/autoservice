<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// db.md § 3 (D-PX-961, -964, -967): the library in two levels — the car's section → the part's kind — and the models a part
// fits. No «material» flag: a part of the section «Հեղուկներ և նյութեր» is the material. Money in integer drams.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_sections', function (Blueprint $table) {
            $table->id();
            $table->string('name_hy');
            $table->string('name_en');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique('name_en');
        });

        Schema::create('part_kinds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('part_sections');
            $table->string('name_hy');
            $table->string('name_en');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['section_id', 'name_en']);
        });

        Schema::create('vehicle_makes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('vehicle_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('make_id')->constrained('vehicle_makes');
            $table->string('name');
            $table->unsignedSmallInteger('year_from')->nullable();
            $table->unsignedSmallInteger('year_to')->nullable();
            $table->timestamps();
            $table->unique(['make_id', 'name']);
        });

        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kind_id')->constrained('part_kinds');
            $table->string('name_hy');
            $table->string('name_en')->nullable();
            $table->string('oem_code', 64)->nullable();
            $table->string('brand', 100)->nullable();
            $table->string('unit', 20)->default('հատ');
            $table->string('image_url', 2048)->nullable();
            $table->unsignedBigInteger('sale_price')->default(0);
            $table->decimal('min_stock', 12, 3)->default(0);
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
            $table->index('kind_id');
        });

        Schema::create('part_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained('parts')->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('code_norm', 64);
            $table->string('type', 20);
            $table->timestamps();
            $table->unique(['part_id', 'code_norm']);
            $table->index('code_norm');
        });

        Schema::create('part_vehicle_model', function (Blueprint $table) {
            $table->foreignId('part_id')->constrained('parts')->cascadeOnDelete();
            $table->foreignId('vehicle_model_id')->constrained('vehicle_models');
            $table->timestamps();
            $table->primary(['part_id', 'vehicle_model_id']);
            $table->index('vehicle_model_id');
        });

        DB::statement("ALTER TABLE parts ADD CONSTRAINT parts_unit_check CHECK (unit IN ('հատ', 'լ', 'կգ', 'մ', 'հավաքածու'))");
        DB::statement('ALTER TABLE parts ADD CONSTRAINT parts_min_stock_check CHECK (min_stock >= 0)');
        DB::statement("ALTER TABLE part_codes ADD CONSTRAINT part_codes_type_check CHECK (type IN ('oem', 'aftermarket', 'supplier'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('part_vehicle_model');
        Schema::dropIfExists('part_codes');
        Schema::dropIfExists('parts');
        Schema::dropIfExists('vehicle_models');
        Schema::dropIfExists('vehicle_makes');
        Schema::dropIfExists('part_kinds');
        Schema::dropIfExists('part_sections');
    }
};
