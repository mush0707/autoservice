<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The warehouse's «Ելք» (AS-021) — program/analysis/clients-service/db.md § 4, answered D-AS-30, -32: the reservations a
// request's answer makes, the sales (a work order's handover or a direct sale, always with a client), their returns and the
// write-offs. Money in whole drams (bigint), quantities numeric(12,3); the never-edited tables keep only `created_at`.
// A reservation is open while its row exists: the handover turns it into a sale line, a cancel releases it — both delete it.
// `stock_id` of a sale line or a write-off keeps the place it left from until that place is emptied (a place at 0 is removed,
// B-STOCK-10); then it reads «the place was emptied» (null) — the history row itself stays.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_part_id')->constrained('work_order_parts')->cascadeOnDelete();
            $table->foreignId('stock_id')->constrained('stock');
            $table->decimal('quantity', 12, 3);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            // one reservation per request and place (W2 answers once, from one or more places)
            $table->unique(['work_order_part_id', 'stock_id']);
            $table->index('stock_id');
        });
        DB::statement('ALTER TABLE stock_reservations ADD CONSTRAINT stock_reservations_quantity_check CHECK (quantity > 0)');

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('number', 16)->unique();
            $table->foreignId('work_order_id')->nullable()->constrained('work_orders');
            $table->foreignId('client_id')->constrained('clients');
            $table->unsignedBigInteger('total');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->index('client_id');
            $table->index(['created_at', 'id']);
        });
        // a work order is sold once, at its handover (S5)
        DB::statement('CREATE UNIQUE INDEX sales_work_order_unique ON sales (work_order_id) WHERE work_order_id IS NOT NULL');
        // S-0001… (D-AS-30 Q1): from this sequence in the sale's own transaction — never reused, distinct under parallel sales
        DB::statement('CREATE SEQUENCE IF NOT EXISTS sales_number_seq OWNED BY sales.number');

        Schema::create('sale_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('part_id')->constrained('parts');
            $table->foreignId('stock_id')->nullable()->constrained('stock')->nullOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('amount');
            $table->index('sale_id');
            $table->index('part_id');
            $table->index('stock_id'); // an emptied place sets it null (B-STOCK-10)
        });
        DB::statement('ALTER TABLE sale_lines ADD CONSTRAINT sale_lines_quantity_check CHECK (quantity > 0)');

        Schema::create('write_offs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained('parts');
            $table->foreignId('stock_id')->nullable()->constrained('stock')->nullOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->string('reason', 16);
            $table->text('note')->nullable();
            $table->foreignId('damaged_item_id')->nullable()->constrained('damaged_items');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->index('part_id');
            $table->index('damaged_item_id');
            $table->index('stock_id');
            $table->index(['created_at', 'id']);
        });
        DB::statement('ALTER TABLE write_offs ADD CONSTRAINT write_offs_quantity_check CHECK (quantity > 0)');
        DB::statement("ALTER TABLE write_offs ADD CONSTRAINT write_offs_reason_check CHECK (reason IN ('damaged', 'lost', 'internal_use', 'other'))");
        DB::statement("ALTER TABLE write_offs ADD CONSTRAINT write_offs_note_check CHECK (reason <> 'other' OR note IS NOT NULL)");

        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->string('number', 16)->unique();
            $table->foreignId('sale_id')->constrained('sales');
            $table->foreignId('client_id')->constrained('clients');
            $table->text('note')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->index('sale_id');
            $table->index('client_id');
        });
        // R-0001… (D-AS-32)
        DB::statement('CREATE SEQUENCE IF NOT EXISTS sale_returns_number_seq OWNED BY sale_returns.number');

        Schema::create('sale_return_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_return_id')->constrained('sale_returns')->cascadeOnDelete();
            $table->foreignId('sale_line_id')->constrained('sale_lines');
            $table->foreignId('part_id')->constrained('parts');
            $table->decimal('quantity', 12, 3);
            $table->unsignedBigInteger('amount');
            $table->foreignId('write_off_id')->nullable()->constrained('write_offs');
            $table->index('sale_return_id');
            $table->index('sale_line_id');
        });
        DB::statement('ALTER TABLE sale_return_lines ADD CONSTRAINT sale_return_lines_quantity_check CHECK (quantity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_return_lines');
        Schema::dropIfExists('sale_returns');
        DB::statement('DROP SEQUENCE IF EXISTS sale_returns_number_seq');
        Schema::dropIfExists('write_offs');
        Schema::dropIfExists('sale_lines');
        Schema::dropIfExists('sales');
        DB::statement('DROP SEQUENCE IF EXISTS sales_number_seq');
        Schema::dropIfExists('stock_reservations');
    }
};
