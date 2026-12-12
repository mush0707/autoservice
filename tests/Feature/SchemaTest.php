<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The tables are db.md: § 1 without personal_access_tokens (the login is by session, D-PX-973), §§ 2–4 without the documents (D-PX-968); the orders' and the clients / service's db.md; the demo's registry `demo_rows` (AS-026, D-AS-53). */
final class SchemaTest extends TestCase
{
    use RefreshDatabase;

    private function columns(string $table): array
    {
        return DB::table('information_schema.columns')
            ->where('table_schema', 'public')->where('table_name', $table)
            ->orderBy('ordinal_position')->pluck('column_name')->all();
    }

    public function test_the_tables_are_exactly_db_md_and_the_price_and_code_histories_without_the_documents(): void
    {
        $tables = DB::table('information_schema.tables')->where('table_schema', 'public')->orderBy('table_name')->pluck('table_name')->all();

        $this->assertSame([
            'car_owner_changes', 'cars', 'client_phones', 'clients',
            'damaged_items', 'demo_rows', 'invoice_lines', 'invoices', 'migrations', 'order_files', 'order_lines', 'order_scenarios', 'order_status_changes', 'orders',
            'part_code_changes', 'part_codes', 'part_kinds', 'part_price_changes', 'part_sections', 'part_vehicle_model', 'parts', 'permissions', 'place_descriptions',
            'role_permission', 'roles', 'sale_lines', 'sale_return_lines', 'sale_returns', 'sales', 'service_groups', 'services', 'stock',
            'stock_reservations', 'suppliers', 'user_role', 'users', 'vehicle_makes', 'vehicle_models',
            'warehouse_cells', 'warehouse_racks', 'warehouse_rows', 'warehouses',
            'work_order_parts', 'work_order_status_changes', 'work_order_works', 'work_orders', 'write_offs',
        ], $tables);
    }

    public function test_the_columns(): void
    {
        $this->assertSame(['id', 'table_name', 'row_id', 'created_at'], $this->columns('demo_rows'));
        $this->assertSame(['id', 'name', 'email', 'password', 'is_active', 'last_login_at', 'created_at', 'updated_at'], $this->columns('users'));
        $this->assertSame(['id', 'key', 'name_hy', 'created_at', 'updated_at'], $this->columns('roles'));
        $this->assertSame(['id', 'key', 'name_hy', 'created_at', 'updated_at'], $this->columns('permissions'));
        $this->assertSame(['role_id', 'permission_id', 'created_at', 'updated_at'], $this->columns('role_permission'));
        $this->assertSame(['user_id', 'role_id', 'created_at', 'updated_at'], $this->columns('user_role'));
    }

    /** program/analysis/orders/db.md §§ 1–3 (D-AS-12), the never-edited tables with `created_at` only. */
    public function test_the_orders_columns(): void
    {
        $t = ['created_at', 'updated_at'];
        $this->assertSame(['id', 'name', 'country', 'phone', 'email', 'note', 'is_active', ...$t], $this->columns('suppliers'));
        $this->assertSame(['id', 'key', 'name_hy', 'name_en', ...$t], $this->columns('order_scenarios'));
        $this->assertSame(['id', 'number', 'scenario_id', 'supplier_id', 'status', 'supplier_order_no', 'cancel_reason', 'created_by', ...$t], $this->columns('orders'));
        $this->assertSame(['id', 'order_id', 'part_id', 'quantity', 'confirmed_quantity', 'is_filled', 'carried_to_line_id', ...$t], $this->columns('order_lines'));
        $this->assertSame(['id', 'order_id', 'from_status', 'to_status', 'user_id', 'created_at'], $this->columns('order_status_changes'));
        $this->assertSame(['id', 'order_id', 'kind', 'path', 'original_name', 'size', 'user_id', 'created_at'], $this->columns('order_files'));
        $this->assertSame(['id', 'number', 'supplier_id', 'currency', 'file_path', 'original_name', 'status', 'uploaded_by', ...$t], $this->columns('invoices'));
        $this->assertSame(['id', 'invoice_id', 'row_no', 'order_id', 'order_line_id', 'part_id', 'is_ignored', 'code', 'description', 'quantity',
            'unit_price', 'amount', 'case_no', 'package_no', 'remark', ...$t], $this->columns('invoice_lines'));
        $this->assertSame(['id', 'invoice_line_id', 'part_id', 'quantity', 'user_id', 'created_at'], $this->columns('damaged_items'));
    }

    /** program/analysis/clients-service/db.md §§ 1–3 (D-AS-30, AS-020), the never-edited tables with `created_at` only. */
    public function test_the_clients_and_service_columns(): void
    {
        $t = ['created_at', 'updated_at'];
        $this->assertSame(['id', 'kind', 'name', 'tax_number', 'email', 'note', 'is_archived', ...$t], $this->columns('clients'));
        $this->assertSame(['id', 'client_id', 'phone', 'label', 'sort', ...$t], $this->columns('client_phones'));
        $this->assertSame(['id', 'client_id', 'vin', 'model_id', 'year', 'plate', 'mileage', 'note', ...$t], $this->columns('cars'));
        $this->assertSame(['id', 'car_id', 'from_client_id', 'to_client_id', 'user_id', 'created_at'], $this->columns('car_owner_changes'));
        $this->assertSame(['id', 'name_hy', 'name_en', 'sort', ...$t], $this->columns('service_groups'));
        $this->assertSame(['id', 'group_id', 'name_hy', 'name_en', 'price', 'is_archived', ...$t], $this->columns('services'));
        $this->assertSame(['id', 'number', 'client_id', 'car_id', 'mileage', 'complaint', 'status', 'cancel_reason', 'created_by', 'handed_over_at', ...$t], $this->columns('work_orders'));
        $this->assertSame(['id', 'work_order_id', 'from_status', 'to_status', 'user_id', 'created_at'], $this->columns('work_order_status_changes'));
        $this->assertSame(['id', 'work_order_id', 'service_id', 'name', 'price', 'note', ...$t], $this->columns('work_order_works'));
        $this->assertSame(['id', 'work_order_id', 'part_id', 'quantity', 'price', 'status', 'issued_quantity', 'order_line_id', ...$t], $this->columns('work_order_parts'));
    }

    public function test_the_warehouse_columns(): void
    {
        $t = ['created_at', 'updated_at'];
        $this->assertSame(['id', 'name', 'address', 'is_active', ...$t], $this->columns('warehouses'));
        $this->assertSame(['id', 'warehouse_id', 'code', 'name', 'is_active', ...$t], $this->columns('warehouse_rows'));
        $this->assertSame(['id', 'row_id', 'code', 'name', 'is_active', ...$t], $this->columns('warehouse_racks'));
        $this->assertSame(['id', 'warehouse_id', 'rack_id', 'code', 'full_code', 'is_active', ...$t], $this->columns('warehouse_cells'));
        $this->assertSame(['id', 'warehouse_id', 'text', 'text_norm', 'used_count', ...$t], $this->columns('place_descriptions'));
        $this->assertSame(['id', 'name_hy', 'name_en', 'sort', ...$t], $this->columns('part_sections'));
        $this->assertSame(['id', 'section_id', 'name_hy', 'name_en', 'sort', ...$t], $this->columns('part_kinds'));
        $this->assertSame(['id', 'name', ...$t], $this->columns('vehicle_makes'));
        $this->assertSame(['id', 'make_id', 'name', 'year_from', 'year_to', ...$t], $this->columns('vehicle_models'));
        $this->assertSame(['id', 'kind_id', 'name_hy', 'name_en', 'oem_code', 'brand', 'unit', 'image_url', 'sale_price', 'min_stock', 'is_archived', ...$t], $this->columns('parts'));
        $this->assertSame(['id', 'part_id', 'code', 'code_norm', 'type', ...$t], $this->columns('part_codes'));
        $this->assertSame(['part_id', 'vehicle_model_id', ...$t], $this->columns('part_vehicle_model'));
        $this->assertSame(['id', 'part_id', 'cell_id', 'place_description_id', 'quantity', ...$t], $this->columns('stock'));
        $this->assertSame(['id', 'part_id', 'old_price', 'new_price', 'user_id', 'created_at'], $this->columns('part_price_changes'));
        $this->assertSame(['id', 'part_id', 'old_code', 'old_code_norm', 'new_code', 'user_id', 'created_at'], $this->columns('part_code_changes'));
    }
}
