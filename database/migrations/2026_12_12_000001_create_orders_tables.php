<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Պատվերներ (AS-008) — program/analysis/orders/db.md §§ 1–3, approved D-AS-12: the suppliers, the orders with their lines,
// history and files, the invoice (one shipment over several orders) with its lines, the damaged items. Foreign prices in
// their currency's minor units (D-AS-10 (4)), quantities numeric(12,3). The never-edited tables keep only `created_at`
// (timestamptz, the pattern of `part_price_changes`).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('country', 255)->nullable();
            $table->string('phone', 64)->nullable();
            $table->string('email', 255)->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        // the name unique ignoring case and spaces (O11): «MOBITECH CO., LTD» and «mobitech co.,ltd» are one supplier
        DB::statement("CREATE UNIQUE INDEX suppliers_name_unique ON suppliers (lower(regexp_replace(name, '\\s', '', 'g')))");

        Schema::create('order_scenarios', function (Blueprint $table) {
            $table->id();
            $table->string('key', 32)->unique();
            $table->string('name_hy');
            $table->string('name_en');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 16)->unique();
            $table->foreignId('scenario_id')->constrained('order_scenarios');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers');
            $table->string('status', 16)->default('draft');
            $table->string('supplier_order_no', 64)->nullable();
            $table->text('cancel_reason')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->index(['status', 'id']);
            $table->index('supplier_id');
        });
        // our number P-0001… (Q2): given from this sequence in the order's own transaction — never reused, safe under
        // parallel creates (a refused create leaves a gap, never a repeat)
        DB::statement('CREATE SEQUENCE IF NOT EXISTS orders_number_seq OWNED BY orders.number'); // dropped with the table
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('draft', 'waiting', 'active', 'pickup', 'at_customs', 'received', 'cancelled'))");
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_supplier_check CHECK (supplier_id IS NOT NULL OR status IN ('draft', 'cancelled'))");
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_supplier_order_no_check CHECK (supplier_order_no IS NOT NULL OR status IN ('draft', 'waiting', 'cancelled'))");
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_cancel_reason_check CHECK (status <> 'cancelled' OR cancel_reason IS NOT NULL)");
        // the supplier's number unique per supplier, compared as the invoice's ORDER NO is (letters and digits, any case); a
        // cancelled order frees it — the order re-made after a cancel carries the same contract number (AS-008 review)
        DB::statement("CREATE UNIQUE INDEX orders_supplier_order_no_unique ON orders (supplier_id, upper(regexp_replace(supplier_order_no, '[^[:alnum:]]', '', 'g'))) WHERE supplier_order_no IS NOT NULL AND status <> 'cancelled'");

        Schema::create('order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('part_id')->constrained('parts');
            $table->decimal('quantity', 12, 3);
            $table->decimal('confirmed_quantity', 12, 3)->default(0);
            $table->boolean('is_filled')->default(false);
            // the line of the new order its remaining went into (O10); a removed new line gives the remaining back
            $table->foreignId('carried_to_line_id')->nullable()->constrained('order_lines')->nullOnDelete();
            $table->timestamps();
            $table->unique(['order_id', 'part_id']);
            $table->index('part_id');
        });
        DB::statement('ALTER TABLE order_lines ADD CONSTRAINT order_lines_quantity_check CHECK (quantity > 0 AND confirmed_quantity >= 0)');

        Schema::create('order_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->index(['order_id', 'id']);
        });

        Schema::create('order_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('path');
            $table->string('original_name');
            $table->unsignedBigInteger('size');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->index('order_id');
        });
        DB::statement("ALTER TABLE order_files ADD CONSTRAINT order_files_kind_check CHECK (kind IN ('po_contract', 'other'))");

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 64);
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->string('currency', 3);
            $table->string('file_path');
            $table->string('original_name');
            $table->string('status', 16)->default('pickup');
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();
        });
        DB::statement("ALTER TABLE invoices ADD CONSTRAINT invoices_status_check CHECK (status IN ('pickup', 'at_customs', 'received'))");
        DB::statement('CREATE UNIQUE INDEX invoices_supplier_number_unique ON invoices (supplier_id, lower(number))');

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->unsignedInteger('row_no');
            $table->foreignId('order_id')->nullable()->constrained('orders');
            $table->foreignId('order_line_id')->nullable()->constrained('order_lines');
            $table->foreignId('part_id')->nullable()->constrained('parts');
            $table->boolean('is_ignored')->default(false);
            $table->string('code', 64);
            $table->string('description')->nullable();
            $table->decimal('quantity', 12, 3);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('amount');
            $table->string('case_no', 64)->nullable();
            $table->string('package_no', 64)->nullable();
            $table->string('remark')->nullable();
            $table->timestamps();
            $table->index('invoice_id');
            $table->index('order_id');
            $table->index('order_line_id');
        });
        DB::statement('ALTER TABLE invoice_lines ADD CONSTRAINT invoice_lines_line_check CHECK (is_ignored OR order_line_id IS NOT NULL)');
        DB::statement('ALTER TABLE invoice_lines ADD CONSTRAINT invoice_lines_quantity_check CHECK (quantity > 0)');

        Schema::create('damaged_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_line_id')->constrained('invoice_lines');
            $table->foreignId('part_id')->constrained('parts');
            $table->decimal('quantity', 12, 3);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->index('invoice_line_id');
        });
        DB::statement('ALTER TABLE damaged_items ADD CONSTRAINT damaged_items_quantity_check CHECK (quantity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('damaged_items');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('order_files');
        Schema::dropIfExists('order_status_changes');
        Schema::dropIfExists('order_lines');
        Schema::dropIfExists('orders');
        DB::statement('DROP SEQUENCE IF EXISTS orders_number_seq');
        Schema::dropIfExists('order_scenarios');
        Schema::dropIfExists('suppliers');
    }
};
