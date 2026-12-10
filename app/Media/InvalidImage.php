<?php

declare(strict_types=1);

namespace App\Media;

use RuntimeException;

/** Fișierul nu este o imagine acceptată (tip, mărime sau conținut). Mesajul este pentru utilizator. */
final class InvalidImage extends RuntimeException
{
    public static function type(string $mime): self
    {
        return new self(__('media.errors.type', ['type' => $mime]));
    }

    public static function tooLarge(int $maxKb): self
    {
        return new self(__('media.errors.too_large', ['max' => (int) round($maxKb / 1024)]));
    }

    public static function unreadable(): self
    {
        return new self(__('media.errors.unreadable'));
    }

    public static function tooManyPixels(): self
    {
        return new self(__('media.errors.too_many_pixels'));
    }
}
