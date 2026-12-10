<?php

namespace App\Access;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

/**
 * The permissions table follows config/permissions.php: every key listed there is a row (its name_hy kept current),
 * a key no longer listed is removed, and the role `admin` holds them all (D-PX-967).
 */
final class AccessSync
{
    /** @return array<string, string> key => name_hy, sorted by key */
    public function catalogue(): array
    {
        $keys = (array) config('permissions', []);
        ksort($keys);

        return $keys;
    }

    public function sync(): Role
    {
        return DB::transaction(function () {
            $catalogue = $this->catalogue();

            foreach ($catalogue as $key => $name) {
                Permission::query()->updateOrCreate(['key' => $key], ['name_hy' => $name]);
            }
            Permission::query()->whereNotIn('key', array_keys($catalogue))->delete();

            $admin = Role::query()->updateOrCreate(['key' => Role::ADMIN], ['name_hy' => 'Ադմինիստրատոր']);
            $admin->permissions()->sync(Permission::query()->pluck('id'));

            return $admin;
        });
    }
}
