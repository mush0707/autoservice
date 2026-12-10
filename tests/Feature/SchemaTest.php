<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The access tables are db.md § 1 (TR-694), without personal_access_tokens: the login is by session (D-PX-973). */
final class SchemaTest extends TestCase
{
    use RefreshDatabase;

    private function columns(string $table): array
    {
        return DB::table('information_schema.columns')
            ->where('table_schema', 'public')->where('table_name', $table)
            ->orderBy('ordinal_position')->pluck('column_name')->all();
    }

    public function test_the_tables_are_exactly_the_access_base(): void
    {
        $tables = DB::table('information_schema.tables')->where('table_schema', 'public')->orderBy('table_name')->pluck('table_name')->all();

        $this->assertSame(['migrations', 'permissions', 'role_permission', 'roles', 'user_role', 'users'], $tables);
    }

    public function test_the_columns(): void
    {
        $this->assertSame(['id', 'name', 'email', 'password', 'is_active', 'last_login_at', 'created_at', 'updated_at'], $this->columns('users'));
        $this->assertSame(['id', 'key', 'name_hy', 'created_at', 'updated_at'], $this->columns('roles'));
        $this->assertSame(['id', 'key', 'name_hy', 'created_at', 'updated_at'], $this->columns('permissions'));
        $this->assertSame(['role_id', 'permission_id', 'created_at', 'updated_at'], $this->columns('role_permission'));
        $this->assertSame(['user_id', 'role_id', 'created_at', 'updated_at'], $this->columns('user_role'));
    }
}
