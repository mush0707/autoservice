<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Հաճախորդներ / Տեխսպասարկում (AS-020) — program/analysis/clients-service/db.md §§ 1–3, answered D-AS-30, -32: the clients
// with their phones and cars, a car's owner changes, the services library, the work orders with their history, works and
// parts requests. Money in whole drams (bigint), quantities numeric(12,3); the never-edited tables keep only `created_at`.
// `work_order_parts.order_line_id` is AS-021's (the missing ordered, D-AS-25 (6)): here only the column and its key.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 16)->default('person');
            $table->string('name', 255);
            $table->string('tax_number', 8)->nullable();
            $table->string('email', 255)->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
        });
        DB::statement("ALTER TABLE clients ADD CONSTRAINT clients_kind_check CHECK (kind IN ('person', 'company'))");
        // ՀՎՀՀ: eight digits, only a company's, unique when given (C2)
        DB::statement("ALTER TABLE clients ADD CONSTRAINT clients_tax_number_check CHECK (tax_number IS NULL OR (kind = 'company' AND tax_number ~ '^[0-9]{8}$'))");
        DB::statement('CREATE UNIQUE INDEX clients_tax_number_unique ON clients (tax_number) WHERE tax_number IS NOT NULL');

        Schema::create('client_phones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('phone', 16);
            $table->string('label', 64)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            // a phone another client holds is refused (D-AS-30 Q4 (b)): stored normalised, so «091 23-45-67» and «+37491234567» are one
            $table->unique('phone');
            $table->index(['client_id', 'sort']);
        });
        DB::statement("ALTER TABLE client_phones ADD CONSTRAINT client_phones_phone_check CHECK (phone ~ '^\\+[0-9]{8,15}$')");

        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients');
            $table->string('vin', 17)->nullable();
            $table->foreignId('model_id')->constrained('vehicle_models');
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('plate', 32)->nullable();
            $table->unsignedInteger('mileage')->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index('client_id');
        });
        // the VIN unique when given (an old car may have none, C4); the plate searched by its letters and digits (C1, S1)
        DB::statement('CREATE UNIQUE INDEX cars_vin_unique ON cars (vin) WHERE vin IS NOT NULL');
        DB::statement("ALTER TABLE cars ADD CONSTRAINT cars_vin_check CHECK (vin IS NULL OR vin ~ '^[A-HJ-NPR-Z0-9]{17}$')");

        Schema::create('car_owner_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained('cars');
            $table->foreignId('from_client_id')->constrained('clients');
            $table->foreignId('to_client_id')->constrained('clients');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->index(['car_id', 'id']);
        });

        Schema::create('service_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name_hy', 255);
            $table->string('name_en', 255);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('service_groups');
            $table->string('name_hy', 255);
            $table->string('name_en', 255);
            $table->unsignedBigInteger('price')->default(0);
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
            $table->index('group_id');
        });

        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 16)->unique();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('car_id')->constrained('cars');
            $table->unsignedInteger('mileage');
            $table->text('complaint')->nullable();
            $table->string('status', 16)->default('accepted');
            $table->text('cancel_reason')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestampTz('handed_over_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'id']);
            $table->index('client_id');
            $table->index('car_id');
        });
        // T-0001… (D-AS-30 Q1): from this sequence in the work order's own transaction — never reused, distinct under parallel creates
        DB::statement('CREATE SEQUENCE IF NOT EXISTS work_orders_number_seq OWNED BY work_orders.number');
        DB::statement("ALTER TABLE work_orders ADD CONSTRAINT work_orders_status_check CHECK (status IN ('accepted', 'in_work', 'ready', 'handed_over', 'cancelled'))");
        DB::statement("ALTER TABLE work_orders ADD CONSTRAINT work_orders_cancel_reason_check CHECK (status <> 'cancelled' OR cancel_reason IS NOT NULL)");
        DB::statement("ALTER TABLE work_orders ADD CONSTRAINT work_orders_handed_over_check CHECK (status <> 'handed_over' OR handed_over_at IS NOT NULL)");

        Schema::create('work_order_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->index(['work_order_id', 'id']);
        });

        Schema::create('work_order_works', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services');
            $table->string('name', 255);
            $table->unsignedBigInteger('price');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index('work_order_id');
        });

        Schema::create('work_order_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('part_id')->constrained('parts');
            $table->decimal('quantity', 12, 3);
            $table->unsignedBigInteger('price');
            $table->string('status', 16)->default('requested');
            $table->decimal('issued_quantity', 12, 3)->default(0);
            $table->foreignId('order_line_id')->nullable()->constrained('order_lines')->nullOnDelete();
            $table->timestamps();
            $table->index('work_order_id');
            $table->index(['part_id', 'status']);
        });
        DB::statement("ALTER TABLE work_order_parts ADD CONSTRAINT work_order_parts_status_check CHECK (status IN ('requested', 'answered'))");
        DB::statement('ALTER TABLE work_order_parts ADD CONSTRAINT work_order_parts_quantity_check CHECK (quantity > 0 AND issued_quantity >= 0 AND issued_quantity <= quantity)');
        DB::statement("ALTER TABLE work_order_parts ADD CONSTRAINT work_order_parts_issued_check CHECK (status = 'answered' OR issued_quantity = 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_parts');
        Schema::dropIfExists('work_order_works');
        Schema::dropIfExists('work_order_status_changes');
        Schema::dropIfExists('work_orders');
        DB::statement('DROP SEQUENCE IF EXISTS work_orders_number_seq');
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_groups');
        Schema::dropIfExists('car_owner_changes');
        Schema::dropIfExists('cars');
        Schema::dropIfExists('client_phones');
        Schema::dropIfExists('clients');
    }
};
