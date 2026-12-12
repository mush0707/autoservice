<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** db.md § 1: a person who logs in by e-mail + password; what they may do is the permissions of their roles. */
#[Fillable(['name', 'email', 'password', 'is_active', 'last_login_at'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /** @var list<string>|null */
    private ?array $permissionKeys = null;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role')->withTimestamps();
    }

    /** @return list<string> the keys of every permission of every role of this user, sorted */
    public function permissionKeys(): array
    {
        return $this->permissionKeys ??= Permission::query()
            ->join('role_permission', 'role_permission.permission_id', '=', 'permissions.id')
            ->join('user_role', 'user_role.role_id', '=', 'role_permission.role_id')
            ->where('user_role.user_id', $this->id)
            ->distinct()
            ->pluck('permissions.key')
            // sorted by bytes, not by the database's collation (which skips the dot: «services.manage» before «service.view»)
            ->sort()->values()
            ->all();
    }

    public function hasPermission(string $key): bool
    {
        return in_array($key, $this->permissionKeys(), true);
    }

    public function forgetPermissions(): void
    {
        $this->permissionKeys = null;
    }
}
