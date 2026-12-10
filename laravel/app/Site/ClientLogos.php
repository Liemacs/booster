<?php

declare(strict_types=1);

namespace App\Site;

use Illuminate\Support\Str;

/** Logo-urile clienților care vin cu proiectul (resources/images/clients): vectoriale, deci clare la orice mărime. */
final class ClientLogos
{
    private const string DIRECTORY = 'images/clients';

    /** @return array<string, string> fișier → nume afișat */
    public static function options(): array
    {
        $options = [];

        foreach (glob(resource_path(self::DIRECTORY.'/*.{svg,png,webp}'), GLOB_BRACE) ?: [] as $file) {
            $options[basename($file)] = Str::headline(pathinfo($file, PATHINFO_FILENAME));
        }

        return $options;
    }

    /** Calea din resources a unui logo, pentru Vite::asset(); null dacă fișierul nu există. */
    public static function path(?string $file): ?string
    {
        return $file !== null && array_key_exists($file, self::options()) ? 'resources/'.self::DIRECTORY.'/'.$file : null;
    }
}
