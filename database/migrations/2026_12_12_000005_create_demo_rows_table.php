<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The demo's registry (AS-026, D-AS-53): every row the demo seeders write, by its table and id, so the admin's
// «Հեռացնել փորձնական տվյալները» removes exactly them (B-DEMO-1). No foreign key: a row of any table; the purge empties it.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_rows', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 64);
            $table->unsignedBigInteger('row_id');
            $table->timestampTz('created_at');
            $table->unique(['table_name', 'row_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_rows');
    }
};
