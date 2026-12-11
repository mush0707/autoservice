<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// A part's main code and its history (D-AS-10, approved D-AS-11 — program/analysis/warehouse/codes.md): one row per change
// of `parts.oem_code`, written in the same transaction, never edited or deleted — the shape of `part_price_changes`
// (AS-006). `old_code_norm` lets the part search find a part by a code it no longer has. `parts.oem_code` stays nullable
// while parts without a code exist (Q1 (a)): the rule «a part has its code» is held by the forms, the entry and the import.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_code_changes', function (Blueprint $table) {
            $table->id();
            // a part that is deleted (never stocked, C5) takes its history with it
            $table->foreignId('part_id')->constrained('parts')->cascadeOnDelete();
            $table->string('old_code', 64)->nullable();
            $table->string('old_code_norm', 64)->nullable()->index();
            $table->string('new_code', 64);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
        });

        DB::statement('CREATE INDEX part_code_changes_part_created_index ON part_code_changes (part_id, created_at DESC, id DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('part_code_changes');
    }
};
