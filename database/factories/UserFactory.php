<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** Parola folosită de fabrică: „password”, hash-uită o singură dată pe rulare. */
    protected static ?string $password;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::Administrator,
            'status' => AccountStatus::Active,
        ];
    }

    public function editor(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => Role::Editor]);
    }

    public function viewer(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => Role::Viewer]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => AccountStatus::Suspended]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => ['email_verified_at' => null]);
    }
}
