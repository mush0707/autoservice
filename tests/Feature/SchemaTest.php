<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The tables are db.md: § 1 without personal_access_tokens (the login is by session, D-PX-973), §§ 2–4 without the documents (D-PX-968). */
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
            'migrations', 'part_code_changes', 'part_codes', 'part_kinds', 'part_price_changes', 'part_sections', 'part_vehicle_model', 'parts', 'permissions', 'place_descriptions',
            'role_permission', 'roles', 'stock', 'user_role', 'users', 'vehicle_makes', 'vehicle_models',
            'warehouse_cells', 'warehouse_racks', 'warehouse_rows', 'warehouses',
        ], $tables);
    }

    public function test_the_columns(): void
    {
        $this->assertSame(['id', 'name', 'email', 'password', 'is_active', 'last_login_at', 'created_at', 'updated_at'], $this->columns('users'));
        $this->assertSame(['id', 'key', 'name_hy', 'created_at', 'updated_at'], $this->columns('roles'));
        $this->assertSame(['id', 'key', 'name_hy', 'created_at', 'updated_at'], $this->columns('permissions'));
        $this->assertSame(['role_id', 'permission_id', 'created_at', 'updated_at'], $this->columns('role_permission'));
        $this->assertSame(['user_id', 'role_id', 'created_at', 'updated_at'], $this->columns('user_role'));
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
