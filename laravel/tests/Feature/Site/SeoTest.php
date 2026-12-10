<?php

declare(strict_types=1);

namespace Tests\Feature\Site;

use App\Jobs\SubmitToIndexNow;
use App\Models\BotVisit;
use App\Models\Page;
use App\Models\Redirect;
use App\Site\IndexNow;
use App\Site\Markdown;
use App\Site\OgImage;
use App\Support\Settings;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Site\Concerns\BuildsSite;
use Tests\SiteTestCase;

/**
 * What search engines and AI engines get: the head of every page, the
 * structured data, the sitemaps and robots.txt, the Markdown versions,
 * llms.txt, redirects, IndexNow and the log of crawler visits.
 */
class SeoTest extends SiteTestCase
{
    use BuildsSite;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->site();
        Page::query()->where('key', Page::HOME)->sole()->update(['seo_description' => ['ro' => 'Agenție de marketing din Chișinău.']]);
    }

    /** @return array<string, array<string, mixed>> the nodes of the page's JSON-LD graph, by type */
    private function graph(string $uri): array
    {
        $html = $this->get($uri)->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $found), 'One JSON-LD block per page.');

        $nodes = [];

        foreach (json_decode($found[1][0], true, flags: JSON_THROW_ON_ERROR)['@graph'] as $node) {
            $nodes[$node['@type']] = $node;
        }

        return $nodes;
    }

    public function test_the_head_has_the_social_cards_the_icons_and_the_markdown_version(): void
    {
        $html = $this->get('/ro')->assertOk()
            ->assertSee('<meta name="description" content="Agenție de marketing din Chișinău.">', false)
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<meta property="og:title" content="Acasă — Booster.md">', false)
            ->assertSee('<meta property="og:url" content="'.url('/ro').'">', false)
            ->assertSee('<meta property="og:locale" content="ro_RO">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<link rel="alternate" type="text/markdown" href="'.url('/ro.md').'">', false)
            ->assertSee('<link rel="icon" href="'.url('/favicon.svg').'" type="image/svg+xml">', false)
            ->assertSee('<link rel="manifest" href="'.url('/site.webmanifest').'">', false)
            ->getContent();

        // One <h1>, one <main>: the semantic skeleton.
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(1, substr_count($html, '<main'));

        // The share image exists on the public disk, at the size the cards ask for.
        preg_match('#<meta property="og:image" content="[^"]*/(og/[a-f0-9]+\.jpg)">#', $html, $image);
        Storage::disk('public')->assertExists($image[1]);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($image[1]));
        $this->assertSame([OgImage::WIDTH, OgImage::HEIGHT], [$width, $height]);
    }

    public function test_a_site_that_is_not_open_to_indexing_says_so_everywhere(): void
    {
        config(['site.indexable' => false]);

        $this->get('/ro')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->get('/robots.txt')->assertOk()->assertSee("User-agent: *\nDisallow: /", false)->assertDontSee('Sitemap');
    }

    public function test_every_page_carries_one_connected_graph_of_structured_data(): void
    {
        $service = $this->service();
        $service->faqs()->create(['question' => ['ro' => 'Cât costă?'], 'answer' => ['ro' => 'Depinde de obiectiv.']]);
        $this->caseStudy();
        $this->article();

        $home = $this->graph('/ro');
        $this->assertSame('Booster.md', $home['ProfessionalService']['name']);
        $this->assertSame(['Publicitate plătită'], $home['ProfessionalService']['knowsAbout']);
        $this->assertArrayNotHasKey('potentialAction', $home['WebSite']);

        $page = $this->graph('/ro/servicii/publicitate-platita');
        $this->assertSame($home['ProfessionalService']['@id'], $page['Service']['provider']['@id']);
        $this->assertSame('Cât costă?', $page['FAQPage']['mainEntity'][0]['name']);
        $this->assertCount(3, $page['BreadcrumbList']['itemListElement']);

        $this->assertSame('Dent Wolf', $this->graph('/ro/studii-de-caz/dent-wolf')['Article']['about']['name']);
        $this->assertSame('Google Ads', $this->graph('/ro/blog/de-ce-reclamele-aduc-click-uri')['BlogPosting']['articleSection']);

        // Every reference of the graph leads to an entity of the same page.
        foreach (['/ro', '/ro/servicii', '/ro/servicii/publicitate-platita', '/ro/studii-de-caz/dent-wolf', '/ro/blog', '/ro/contact'] as $uri) {
            $nodes = $this->graph($uri);
            $ids = array_filter(array_column($nodes, '@id'));
            $ids[] = $home['ProfessionalService']['logo']['@id'];
            array_walk_recursive($nodes, function (mixed $value, string|int $key) use ($ids, $uri): void {
                if ($key === '@id') {
                    $this->assertContains($value, $ids, $uri);
                }
            });
        }
    }

    public function test_the_sitemaps_list_what_is_indexed(): void
    {
        $service = $this->service();
        $this->caseStudy();
        $this->article();
        $this->article('Fără text', ['body' => null]);
        $this->page('hidden', 'text', ['ro' => 'Ascunsă'], [])->update(['robots_index' => false]);
        $this->page('draft', 'text', ['ro' => 'Ciornă'], [], published: false);

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSeeInOrder([url('/sitemap-pages.xml'), url('/sitemap-services.xml'), url('/sitemap-cases.xml'), url('/sitemap-articles.xml'), url('/sitemap-images.xml')], false);

        $pages = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $this->assertNotFalse(simplexml_load_string($pages), 'The sitemap is well-formed XML.');
        $this->assertStringContainsString('<loc>'.url('/ro/contact').'</loc>', $pages);
        $this->assertStringNotContainsString('ascunsa', $pages);
        $this->assertStringNotContainsString('ciorna', $pages);

        $this->get('/sitemap-services.xml')->assertSee(url('/ro/servicii/publicitate-platita'), false);
        $this->get('/sitemap-cases.xml')->assertSee(url('/ro/studii-de-caz/dent-wolf'), false);
        $this->get('/sitemap-articles.xml')->assertSee(url('/ro/blog/de-ce-reclamele-aduc-click-uri'), false)->assertDontSee('fara-text', false);
        $this->get('/sitemap-images.xml')->assertSee('hero-960.jpg', false);
        $this->get('/sitemap-nimic.xml')->assertNotFound();

        // A service taken off the site leaves the sitemap at once (the cache follows the content).
        $service->update(['is_published' => false]);
        $this->get('/sitemap-services.xml')->assertDontSee('publicitate-platita', false);
    }

    public function test_robots_txt_names_the_ai_crawlers_and_follows_the_admin(): void
    {
        $robots = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->getContent();

        foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-User', 'Claude-SearchBot', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'Bingbot', 'CCBot', 'Meta-ExternalAgent'] as $bot) {
            $this->assertMatchesRegularExpression('/User-agent: '.preg_quote($bot, '/').'\n(User-agent: [^\n]+\n)*Allow: \//', $robots, "$bot is allowed by name.");
        }

        $this->assertMatchesRegularExpression('/User-agent: Bytespider\n(User-agent: [^\n]+\n)*Disallow: \//', $robots);
        $this->assertStringEndsWith('Sitemap: '.url('/sitemap.xml')."\n", $robots);
        // The admin's address is never advertised.
        $this->assertStringNotContainsString('admin', $robots);

        // Each crawler can be switched from the admin.
        Settings::put(['seo.bots.GPTBot' => false, 'seo.bots.Bytespider' => true]);
        $robots = $this->get('/robots.txt')->getContent();

        $this->assertMatchesRegularExpression('/User-agent: GPTBot\n(User-agent: [^\n]+\n)*Disallow: \//', $robots);
        $this->assertMatchesRegularExpression('/User-agent: Bytespider\n(User-agent: [^\n]+\n)*Allow: \//', $robots);
    }

    public function test_every_page_has_a_markdown_version_without_the_menu_and_the_footer(): void
    {
        $this->service();

        $this->get('/ro/servicii/publicitate-platita.md')->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
            ->assertSee('# Reclame care aduc cereri, *nu doar click-uri*', false)
            ->assertSee('Vedem unde se pierd banii.')
            ->assertDontSee('Discutăm obiectivul tău](#', false);

        $this->get('/ro/contact', ['Accept' => 'text/markdown'])->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
        $this->get('/ro/nimic.md')->assertNotFound();
        $this->get('/admin/login.md')->assertNotFound();
    }

    public function test_the_converter_keeps_structure_and_drops_what_is_not_content(): void
    {
        $html = '<html><body><nav><a href="/x">Meniu</a></nav><main>'
            .'<h1>Titlu</h1><p>Un <em>paragraf</em> cu <a href="/ro/servicii">un link</a>.</p>'
            .'<table><tr><th>Lună</th><th>An</th></tr><tr><td>Iulie</td><td>2022</td></tr></table>'
            .'<details><summary>O întrebare?</summary><div><p>Un răspuns.</p></div></details>'
            .'<img src="/a.jpg" alt=""><img src="/b.jpg" alt="O captură"><form><input name="q"><button>Trimite</button></form>'
            .'<script>alert(1)</script><span aria-hidden="true">decor</span></main><footer>Subsol</footer></body></html>';

        $this->assertSame(
            "# Titlu\n\nUn *paragraf* cu [un link](https://exemplu.md/ro/servicii).\n\n| Lună | An |\n| --- | --- |\n| Iulie | 2022 |\n\n### O întrebare?\n\nUn răspuns.\n\n![O captură](https://exemplu.md/b.jpg)\n",
            Markdown::fromPage($html, 'https://exemplu.md/ro/pagina'),
        );
    }

    public function test_llms_txt_presents_the_company_and_its_pages(): void
    {
        $this->service();
        $this->caseStudy();

        $this->get('/llms.txt')->assertOk()
            ->assertSee('# Booster.md', false)
            ->assertSee('> Agenție de marketing din Chișinău.', false)
            ->assertSee('['.'Publicitate plătită]('.url('/ro/servicii/publicitate-platita').'.md)', false);

        $this->get('/llms-full.txt')->assertOk()
            ->assertSee('<!-- '.url('/ro/contact').' -->', false)
            ->assertSee('Spune-ne obiectivul.')
            ->assertSee('Tracking complet');
    }

    public function test_a_changed_slug_answers_with_a_redirect(): void
    {
        $service = $this->service();
        $service->update(['slug_ro' => 'reclame']);

        $this->get('/ro/servicii/publicitate-platita')->assertStatus(301)->assertRedirect('/ro/servicii/reclame');
        $this->assertSame(1, Redirect::query()->where('from_path', '/ro/servicii/publicitate-platita')->sole()->hits);
    }

    public function test_publishing_announces_the_address_through_indexnow(): void
    {
        Queue::fake();
        $service = $this->service();

        // No key: nothing is announced.
        $service->update(['lead' => ['ro' => 'Alt text.']]);
        Queue::assertNothingPushed();

        Settings::put(['seo.indexnow_key' => 'abcdef1234567890']);
        $service->update(['lead' => ['ro' => 'Text nou.']]);
        Queue::assertPushed(SubmitToIndexNow::class, fn (SubmitToIndexNow $job): bool => $job->urls === [url('/ro/servicii/publicitate-platita')]);

        $this->get('/abcdef1234567890.txt')->assertOk()->assertSee('abcdef1234567890');
        $this->get('/altceva12345678.txt')->assertNotFound();

        Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);
        (new SubmitToIndexNow([url('/ro/contact')]))->handle(app(IndexNow::class));
        Http::assertSent(fn (HttpRequest $request): bool => $request['key'] === 'abcdef1234567890' && $request['urlList'] === [url('/ro/contact')]);

        // A site closed to indexing announces nothing.
        Queue::fake();
        config(['site.indexable' => false]);
        $service->update(['lead' => ['ro' => 'Iar altul.']]);
        Queue::assertNothingPushed();
    }

    public function test_the_visits_of_ai_crawlers_are_noted_and_people_are_not(): void
    {
        $this->get('/ro', ['User-Agent' => 'Mozilla/5.0 (compatible; GPTBot/1.2; +https://openai.com/gptbot)'])->assertOk();
        $this->get('/ro/nimic', ['User-Agent' => 'Mozilla/5.0 (compatible; ClaudeBot/1.0)'])->assertNotFound();
        $this->get('/ro/contact.md', ['User-Agent' => 'PerplexityBot/1.0'])->assertOk();
        $this->get('/ro', ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0 Safari/537.36'])->assertOk();

        $this->assertSame(
            [['GPTBot', '/ro', 200], ['ClaudeBot', '/ro/nimic', 404], ['PerplexityBot', '/ro/contact.md', 200]],
            BotVisit::query()->orderBy('id')->get()->map(fn (BotVisit $visit): array => [$visit->bot, $visit->path, $visit->status])->all(),
        );

        // Old visits are pruned.
        BotVisit::query()->create(['bot' => 'GPTBot', 'path' => '/ro', 'status' => 200, 'visited_at' => now()->subDays(config('seo.bot_log_days') + 1)]);
        $this->artisan('model:prune', ['--model' => [BotVisit::class]])->assertSuccessful();
        $this->assertSame(3, BotVisit::query()->count());
    }
}
