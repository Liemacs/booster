<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use App\Models\Article;
use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\Media;
use App\Models\Page;
use App\Models\Service;
use App\Support\Settings;
use Database\Seeders\ArticlesSeeder;
use Database\Seeders\PagesSeeder;
use Database\Seeders\PortfolioSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\SiteTestCase;

/** The site’s content comes from database/seeders, once, and stays as the admin changed it. */
class SeedersTest extends SiteTestCase
{
    private const array SEEDERS = [SettingsSeeder::class, PortfolioSeeder::class, ArticlesSeeder::class, PagesSeeder::class];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_the_whole_site_is_filled_and_every_page_opens(): void
    {
        $this->seed(self::SEEDERS);

        $this->assertSame([5, 4, 4, 7, 7], [Service::query()->count(), CaseStudy::query()->count(), Client::query()->count(), Article::query()->count(), Page::query()->count()]);
        $this->assertSame('Booster.md', Settings::get('company.name'));

        foreach (Service::query()->get() as $service) {
            $this->get((string) $service->publicPath('ro'))->assertOk();
        }
        foreach (CaseStudy::query()->get() as $case) {
            $this->get((string) $case->publicPath('ro'))->assertOk();
        }
        foreach (['/ro', '/ro/servicii', '/ro/studii-de-caz', '/ro/blog', '/ro/blog/click-uri-fara-apeluri', '/ro/contact'] as $path) {
            $this->get($path)->assertOk();
        }
        // Not confirmed yet: no text, no page.
        $this->get('/ro/confidentialitate')->assertNotFound();
    }

    public function test_running_them_again_adds_nothing_and_keeps_what_the_admin_changed(): void
    {
        $this->seed(self::SEEDERS);
        Service::query()->where('slug_ro', 'seo-aeo')->sole()->update(['lead' => ['ro' => 'Schimbat din admin']]);
        $counts = [Service::query()->count(), Media::query()->count(), Article::query()->count()];

        $this->seed(self::SEEDERS);

        $this->assertSame($counts, [Service::query()->count(), Media::query()->count(), Article::query()->count()]);
        $this->assertSame('Schimbat din admin', Service::query()->where('slug_ro', 'seo-aeo')->sole()->tr('lead', 'ro'));
    }
}
