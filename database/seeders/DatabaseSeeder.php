<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Populează baza de date cu conținutul site-ului: setări, studii de caz,
 * servicii, clienți, articole, pagini. Poate fi rulat din nou: ce există nu se suprascrie.
 *
 *   php artisan migrate --seed
 *
 * Conturile de admin nu se creează aici: `php artisan admin:create`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            PortfolioSeeder::class,
            ArticlesSeeder::class,
            PagesSeeder::class,
        ]);

        // Variantele publice ale imaginilor (AVIF, WebP, rezervă), pe loc: site-ul este complet imediat.
        $this->command?->newLine();
        $this->command?->call('media:process');
    }
}
