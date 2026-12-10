<?php

namespace Database\Factories;

use App\Access\AccessSync;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
        ];
    }

    /** With the role admin (every permission of config/permissions.php). */
    public function admin(): static
    {
        return $this->afterCreating(function (User $user) {
            $user->roles()->syncWithoutDetaching([app(AccessSync::class)->sync()->id]);
        });
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
