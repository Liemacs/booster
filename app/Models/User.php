<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\Permission;
use App\Enums\Role;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

/**
 * Un cont din panoul de administrare. Nu există înregistrare publică:
 * conturile se creează din admin sau cu `php artisan admin:create`.
 *
 * Rolul, starea și parola nu se pot seta prin atribuire în masă — codul
 * care le schimbă o face explicit (forceFill), după ce a verificat dreptul.
 */
#[Fillable(['name', 'email', 'phone', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Coloanele opționale au valoare și pe un cont abia creat (nu doar după
     * citirea din baza de date), ca modelul să fie complet oricând.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'phone' => null,
        'locale' => null,
        'avatar_path' => null,
        'password_changed_at' => null,
        'last_login_at' => null,
        'last_login_ip' => null,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => AccountStatus::class,
        ];
    }

    /** @return HasMany<LoginCode, $this> */
    public function loginCodes(): HasMany
    {
        return $this->hasMany(LoginCode::class);
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }

    public function isAdministrator(): bool
    {
        return $this->role === Role::Administrator;
    }

    public function allows(Permission $permission): bool
    {
        return $this->isActive() && $this->role->allows($permission);
    }

    /** Numele rolului, așa cum îl arată interfața (App\Dashboard\Support\CurrentUser). */
    public function roleLabel(): ?string
    {
        return $this->role?->label();
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    /** Emailurile către cont se scriu în limba lui (sau a aplicației). */
    public function preferredLocale(): string
    {
        return $this->locale ?: config('app.locale');
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
