<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Rolurile conturilor din admin. Administratorul poate tot; editorul
 * lucrează cu conținutul, dar nu cu utilizatorii și nici cu setările site-ului;
 * „viewer” vede ce vede editorul, fără să poată schimba sau adăuga ceva.
 */
enum Role: string
{
    case Administrator = 'administrator';
    case Editor = 'editor';
    case Viewer = 'viewer';

    /** @return list<Permission> */
    public function permissions(): array
    {
        return match ($this) {
            self::Administrator => Permission::cases(),
            self::Editor => [
                Permission::ManageContent,
                Permission::ManageMedia,
                Permission::ManageMessages,
                Permission::ManageSeo,
                ...self::Viewer->permissions(),
            ],
            self::Viewer => [
                Permission::ViewContent,
                Permission::ViewMedia,
                Permission::ViewMessages,
                Permission::ViewSeo,
            ],
        };
    }

    public function allows(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /** Un rol care doar vede: nici măcar propriul profil nu și-l schimbă. */
    public function isReadOnly(): bool
    {
        return $this === self::Viewer;
    }

    public function label(): string
    {
        return __('auth.roles.'.$this->value);
    }

    /** @return array<string, string> valoare → nume tradus, pentru selecturi */
    public static function options(): array
    {
        return array_combine(
            array_map(static fn (self $role): string => $role->value, self::cases()),
            array_map(static fn (self $role): string => $role->label(), self::cases()),
        );
    }
}
