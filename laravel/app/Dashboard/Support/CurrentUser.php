<?php

namespace App\Dashboard\Support;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The person using the dashboard, as the shell needs it (name, email,
 * avatar, role). Comes from the authenticated user, or from the demo user
 * in config/dashboard.php while demo mode is on.
 */
final class CurrentUser
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $email = null,
        public readonly ?string $avatarUrl = null,
        public readonly ?string $role = null,
        public readonly bool $isDemo = false,
    ) {}

    public static function resolve(): ?self
    {
        $user = auth()->user();

        if ($user !== null) {
            return self::fromAuthenticatable($user);
        }

        if (config('dashboard.demo.enabled')) {
            $demo = config('dashboard.demo.user');

            return new self(
                name: $demo['name'],
                email: $demo['email'] ?? null,
                avatarUrl: $demo['avatar'] ?? null,
                role: $demo['role'] ?? null,
                isDemo: true,
            );
        }

        return null;
    }

    public static function fromAuthenticatable(Authenticatable $user): self
    {
        return new self(
            name: (string) ($user->name ?? $user->email ?? ''),
            email: $user->email ?? null,
            avatarUrl: $user->avatar_url ?? null,
            // The role as text: the app's own label when the model gives one (an enum-backed role).
            role: method_exists($user, 'roleLabel') ? $user->roleLabel() : ($user->role ?? null),
        );
    }

    public function initials(): string
    {
        return Initials::from($this->name);
    }
}
