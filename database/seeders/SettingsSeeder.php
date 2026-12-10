<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Settings;
use Illuminate\Database\Seeder;

/**
 * Datele companiei, așa cum apar pe site. Se scriu doar setările care lipsesc:
 * ce s-a schimbat din admin nu este suprascris.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'company.name' => 'Booster.md',
            'company.legal_name' => 'Global Win Hub S.R.L.',
            'company.about' => ['ro' => 'Agenție de marketing din Chișinău. Construim sisteme care aduc clienți, în Moldova, România, UE și SUA.'],
            'contact.address' => ['ro' => 'Chișinău, Moldova'],
            'contact.phone' => '+373 68 383 902',
            'contact.whatsapp' => '+373 68 383 902',
            'contact.email' => 'boostermd.md@gmail.com',
            'contact.hours' => [['ro' => 'Luni–Vineri, 9:00–18:00']],
            'contact.opening_hours' => 'Mo-Fr 09:00-18:00',
        ];

        Settings::forget();

        $missing = array_filter($defaults, static fn (string $key): bool => Settings::get($key) === null, ARRAY_FILTER_USE_KEY);

        if ($missing !== []) {
            Settings::put($missing);
        }
    }
}
