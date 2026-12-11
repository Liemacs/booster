<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use App\Livewire\Admin\BotVisits;
use App\Livewire\Admin\SeoAudit;
use App\Livewire\Admin\SeoSettings;
use App\Models\BotVisit;
use App\Models\Page;
use App\Site\Audit;
use App\Support\Settings;
use Livewire\Livewire;
use Tests\Feature\Site\Concerns\BuildsSite;
use Tests\SiteTestCase;

/**
 * The SEO pages of the admin: the settings (verification, analytics,
 * IndexNow, crawlers), the crawler visits and the audit of public pages.
 */
class SeoAdminTest extends SiteTestCase
{
    use BuildsSite;

    public function test_the_seo_pages_ask_for_an_account(): void
    {
        foreach (['/admin/seo/settings', '/admin/seo/bots', '/admin/seo/audit'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }

        // Editors look after SEO too.
        $this->asEditor();

        foreach (['/admin/seo/settings', '/admin/seo/bots', '/admin/seo/audit'] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_the_settings_keep_the_verification_codes_the_analytics_id_and_the_key(): void
    {
        $this->asAdministrator();

        Livewire::test(SeoSettings::class)
            ->assertSet('state.seo__google_verification', '')
            ->set('state.seo__google_verification', 'google-abc_123')
            ->set('state.seo__bing_verification', 'BING456')
            ->set('state.seo__analytics_id', 'G-ABC1234567')
            ->set('state.seo__gtm_id', 'GTM-5R6PXR65')
            ->set('state.seo__indexnow_key', 'abcdef1234567890')
            ->set('state.contact__opening_hours', 'Mo-Fr 09:00-18:00; Sa 10:00-14:00')
            ->call('save')
            ->assertHasNoErrors();

        Settings::forget();

        $this->assertSame('google-abc_123', Settings::get('seo.google_verification'));
        $this->assertSame('G-ABC1234567', Settings::get('seo.analytics_id'));
        $this->assertSame('GTM-5R6PXR65', Settings::get('seo.gtm_id'));
        $this->assertSame('abcdef1234567890', Settings::get('seo.indexnow_key'));

        // The public pages carry them: the verification tags, the analytics id for the script, the hours in the data.
        $page = new Page(['title' => ['ro' => 'Acasă', 'en' => 'Home'], 'is_published' => true]);
        $page->forceFill(['key' => Page::HOME, 'template' => 'home'])->save();

        $this->get('/ro')
            // Scripturile Google le pornește analytics.js, doar după acordul pentru cookie-uri: în pagină stau doar ID-urile.
            ->assertSee('<html lang="ro" data-analytics="G-ABC1234567" data-gtm="GTM-5R6PXR65">', false)
            ->assertDontSee('googletagmanager.com/gtm.js', false)
            ->assertSee('<meta name="google-site-verification" content="google-abc_123">', false)
            ->assertSee('<meta name="msvalidate.01" content="BING456">', false)
            ->assertSee('"openingHours":["Mo-Fr 09:00-18:00","Sa 10:00-14:00"]', false);

        // What is not a code is refused.
        Livewire::test(SeoSettings::class)
            ->set('state.seo__google_verification', '"><script>')
            ->set('state.seo__analytics_id', 'UA-123')
            ->set('state.seo__gtm_id', 'GTM-"><b>')
            ->set('state.seo__indexnow_key', 'scurt')
            ->set('state.contact__opening_hours', 'luni-vineri 9-18')
            ->call('save')
            ->assertHasErrors(['state.seo__google_verification', 'state.seo__analytics_id', 'state.seo__gtm_id', 'state.seo__indexnow_key', 'state.contact__opening_hours']);
    }

    public function test_each_crawler_can_be_allowed_or_blocked(): void
    {
        $this->asAdministrator();

        // The switches start from the defaults: AI crawlers on, the aggressive ones off.
        Livewire::test(SeoSettings::class)
            ->assertSet('state.seo__bots__GPTBot', true)
            ->assertSet('state.seo__bots__ClaudeBot', true)
            ->assertSet('state.seo__bots__Bytespider', false)
            ->set('state.seo__bots__GPTBot', false)
            ->call('save')
            ->assertHasNoErrors();

        $robots = $this->get('/robots.txt')->getContent();

        $this->assertMatchesRegularExpression('/User-agent: GPTBot\n(User-agent: [^\n]+\n)*Disallow: \//', $robots);
        $this->assertMatchesRegularExpression('/User-agent: ClaudeBot\n(User-agent: [^\n]+\n)*Allow: \//', $robots);
    }

    public function test_the_crawler_visits_are_summed_up_and_listed(): void
    {
        $this->asEditor();
        app()->setLocale('ro');

        Livewire::test(BotVisits::class)->assertSee('Nicio vizită notată încă');

        foreach ([['GPTBot', '/ro', 200], ['GPTBot', '/ro/vinuri', 200], ['ClaudeBot', '/ro', 200], ['ClaudeBot', '/ro/nimic', 404]] as [$bot, $path, $status]) {
            BotVisit::query()->create(['bot' => $bot, 'path' => $path, 'status' => $status, 'visited_at' => now()->subHour()]);
        }

        Livewire::test(BotVisits::class)
            ->assertSeeHtmlInOrder(['Pe robot, în ultimele 30 de zile', 'GPTBot', '2 vizite', '2 pagini'])
            ->assertSeeHtmlInOrder(['Paginile cele mai citite', '/ro', '2 vizite', '2 roboți'])
            ->assertSee('/ro/nimic')
            ->set('search', 'vinuri')
            ->assertSee('/ro/vinuri')
            ->assertDontSee('/ro/nimic');
    }

    public function test_the_audit_renders_every_public_page_and_says_what_to_fix(): void
    {
        $this->asEditor();
        app()->setLocale('ro');
        $this->site();
        $this->service();
        $this->caseStudy();
        $this->article();
        $this->article('Fără text', ['body' => null]);
        $this->page('long', 'text', ['ro' => 'O pagină cu un titlu mult prea lung pentru rezultatele căutării Google'], ['body.text' => ['ro' => '<p>Scurt.</p>']]);
        $this->page('full', 'text', ['ro' => 'O pagină plină'], [
            'body.text' => ['ro' => '<p>'.str_repeat('Agenția construiește sisteme care aduc clienți în fiecare lună. ', 20).'<a href="/ro/servicii">Vezi serviciile</a>.</p>'],
        ])->update(['seo_description' => ['ro' => 'O descriere proprie a paginii, scrisă în admin.']]);

        Livewire::test(SeoAudit::class)
            ->assertSee('Auditul nu a fost rulat încă')
            ->call('run')
            ->assertSee('Rulat')
            ->assertSee('Titlu prea lung');

        $rows = collect(Audit::last()['rows'])->keyBy(fn (array $row): string => $row['type'].':'.$row['label'].':'.$row['locale']);

        foreach (['pages:Acasă:ro', 'pages:Contacte:ro', 'services:Publicitate plătită:ro', 'cases:Dent Wolf:ro', 'articles:De ce reclamele aduc click-uri:ro'] as $key) {
            $this->assertTrue($rows->has($key), $key);
            $this->assertNotContains('error', array_column($rows[$key]['issues'], 'code'), $key);
            $this->assertNotContains('h1_missing', array_column($rows[$key]['issues'], 'code'), $key);
            $this->assertNotContains('h1_multiple', array_column($rows[$key]['issues'], 'code'), $key);
            $this->assertNotContains('images_without_alt', array_column($rows[$key]['issues'], 'code'), $key);
        }
        $this->assertFalse($rows->has('pages:Acasă:en'));
        $this->assertFalse($rows->has('articles:Fără text:ro'));
        $this->assertSame([], $rows['pages:O pagină plină:ro']['issues']);

        // Only the pages with something to fix are listed, unless asked otherwise.
        Livewire::test(SeoAudit::class)->assertDontSee('În regulă')->set('all', true)->assertSee('În regulă');
    }

    public function test_the_checks_read_the_html_of_a_page(): void
    {
        $inspect = fn (string $head, string $main): array => array_column(
            Audit::inspect("<html><head>$head</head><body><nav><a href=\"/ro\">Meniu</a></nav><main>$main</main></body></html>")['issues'],
            'code',
        );

        $words = str_repeat('cuvânt ', Audit::MIN_WORDS);

        $this->assertSame([], $inspect(
            '<title>Un titlu bun</title><meta name="description" content="O descriere.">',
            "<h1>Titlu</h1><p>$words</p><a href=\"/ro/vinuri\">Vinuri</a><img src=\"a.jpg\" alt=\"O vie\"><img src=\"b.jpg\" alt=\"\">",
        ));

        $this->assertSame(
            ['title_missing', 'description_missing', 'h1_missing', 'images_without_alt', 'no_internal_links', 'thin_content'],
            $inspect('', '<p>Puțin text.</p><img src="a.jpg"><a href="https://altundeva.example">Afară</a><a href="mailto:a@b.md">Email</a>'),
        );

        $this->assertSame(
            ['title_long', 'description_long', 'h1_multiple'],
            $inspect(
                '<title>'.str_repeat('a', Audit::TITLE_MAX + 1).'</title><meta name="description" content="'.str_repeat('b', Audit::DESCRIPTION_MAX + 1).'">',
                "<h1>Unu</h1><h1>Doi</h1><p>$words</p><a href=\"/ro\">Acasă</a>",
            ),
        );
    }
}
