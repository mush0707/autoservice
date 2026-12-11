<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The sale price's history (D-AS-3, approved D-AS-8 — program/analysis/warehouse/entry-and-price.md): one row per change of
// `parts.sale_price`, written in the same transaction, never edited or deleted. No `reason` (Q3 (a)); no `updated_at`.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_price_changes', function (Blueprint $table) {
            $table->id();
            // a part that is deleted (never stocked, C5) takes its history with it
            $table->foreignId('part_id')->constrained('parts')->cascadeOnDelete();
            $table->unsignedBigInteger('old_price')->nullable();
            $table->unsignedBigInteger('new_price');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
        });

        DB::statement('CREATE INDEX part_price_changes_part_created_index ON part_price_changes (part_id, created_at DESC, id DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('part_price_changes');
    }
};
