<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Ce se poate face în admin. Fiecare valoare este și numele unui Gate
 * (definit în AppServiceProvider), deci se verifică peste tot la fel:
 * `can('content.manage')`, `$user->can(Permission::ManageContent->value)`.
 */
enum Permission: string
{
    case ManageUsers = 'users.manage';
    case ManageSettings = 'settings.manage';
    case ManageContent = 'content.manage';
    case ManageMedia = 'media.manage';
    case ManageMessages = 'messages.manage';
    case ManageSeo = 'seo.manage';
    case ViewContent = 'content.view';
    case ViewMedia = 'media.view';
    case ViewMessages = 'messages.view';
    case ViewSeo = 'seo.view';

    /** Dreptul care ajunge doar ca să vezi ce schimbă acesta; conturile și setările le vede numai cine le poate schimba. */
    public function view(): self
    {
        return match ($this) {
            self::ManageContent => self::ViewContent,
            self::ManageMedia => self::ViewMedia,
            self::ManageMessages => self::ViewMessages,
            self::ManageSeo => self::ViewSeo,
            default => $this,
        };
    }
}
