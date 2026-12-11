<?php

declare(strict_types=1);

namespace Tests\Feature\Site;

use App\Models\Client;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Site\Concerns\BuildsSite;
use Tests\SiteTestCase;

/** The public pages: what they show, what they leave out, what they ask the database for. */
class PublicPagesTest extends SiteTestCase
{
    use BuildsSite;

    protected function setUp(): void
    {
        parent::setUp();

        $this->site();
    }

    public function test_the_root_sends_to_the_default_language(): void
    {
        $this->get('/')->assertRedirect('/ro')->assertStatus(301);
    }

    public function test_the_home_page_has_its_hero_services_cases_and_clients(): void
    {
        $this->service();
        $this->caseStudy();
        Client::query()->create(['name' => 'Eurocons', 'logo' => 'eurocons.svg']);

        $this->get('/ro')->assertOk()
            // The animated word, the letters that turn into logos.
            ->assertSee('<em><span data-tech-text>Clienți</span>.</em>', false)
            ->assertSee('<span class="logo-swap" data-logo="telegram">C</span>', false)
            ->assertSee('data-href="'.url('/ro/studii-de-caz/dent-wolf').'"', false)
            ->assertSee('href="'.url('/ro/servicii/publicitate-platita').'"', false)
            ->assertSee('alt="Eurocons"', false)
            ->assertSee('<span class="spark">Nu trebuie să scrii singur</span><br> <em>un brief.</em>', false)
            // Hidden until it is switched on in the admin.
            ->assertDontSee('id="sistem"', false);

        $page = Page::query()->where('key', Page::HOME)->sole();
        $page->update(['content' => [...$page->content, 'system.visible' => true, 'system.title' => ['ro' => 'Primești un sistem.']]]);

        $this->get('/ro')->assertSee('id="sistem"', false)->assertSee('Primești un sistem.');
    }

    public function test_a_service_has_its_page_with_only_the_parts_it_has(): void
    {
        $service = $this->service();
        $case = $this->caseStudy();
        $service->cases()->sync([$case->id => ['position' => 0]]);
        $service->faqs()->create(['question' => ['ro' => 'Cât buget îmi trebuie?'], 'answer' => ['ro' => 'Îl stabilim împreună.']]);
        Page::query()->where('key', 'services')->sole()->faqs()->create(['question' => ['ro' => 'Pot începe cu un serviciu?'], 'answer' => ['ro' => 'Da.']]);
        $this->service('SEO + AEO', ['tint' => 'blue']);

        $this->get('/ro/servicii')->assertOk()->assertSee('Alege ce vrei <em>să rezolvi.</em>', false)->assertSee('Telefonul nu sună.')->assertSee('SEO + AEO');

        $this->get('/ro/servicii/publicitate-platita')->assertOk()
            ->assertSee('Reclame care aduc cereri, <em>nu doar click-uri</em>', false)
            ->assertSee('Audit cont')->assertSee('Google Search')->assertSee('Reclame legate de cereri')
            ->assertSeeInOrder(['Structura', 'Textele'])
            // The reasons shared by every service, the questions of the service and the shared ones.
            ->assertSee('Conturile sunt ale tale')
            ->assertSeeInOrder(['Cât buget îmi trebuie?', 'Pot începe cu un serviciu?'])
            ->assertSee('name="service" value="Publicitate plătită"', false)
            // Formularul serviciului pleacă doar pe email, cu confirmarea pregătită în locul câmpurilor.
            ->assertSee('name="channel" value="email"', false)
            ->assertSee('data-form-done', false)
            ->assertSee('Trimite mesajul')
            ->assertSee('Dent Wolf · Auto')
            ->assertSee('href="'.url('/ro/servicii/seo-aeo').'"', false);

        $service->update(['stages' => [], 'problems' => []]);
        $this->get('/ro/servicii/publicitate-platita')->assertOk()->assertDontSee('sp-stages', false)->assertDontSee('sp-solve', false);

        $service->update(['is_published' => false]);
        $this->get('/ro/servicii/publicitate-platita')->assertNotFound();
    }

    public function test_the_cases_are_grouped_and_each_has_its_page(): void
    {
        $this->caseStudy('Dent Wolf', ['is_featured' => true, 'group_position' => 2, 'position' => 1, 'feature_stats' => [['value' => ['ro' => '$1.59'], 'label' => ['ro' => 'cost per click']]]]);
        $this->caseStudy('Eurocons', ['group_name' => ['ro' => 'Construcții'], 'group_position' => 1, 'position' => 2, 'numbers' => [], 'quote' => ['ro' => 'Recomand.']]);

        $this->get('/ro/studii-de-caz')->assertOk()
            ->assertSee('$1.59')
            ->assertSeeInOrder(['id="group-1" data-reveal>Construcții', 'id="group-2" data-reveal>Auto'], false);

        $this->get('/ro/studii-de-caz/dent-wolf')->assertOk()
            ->assertSee('01 / 02')->assertSee('cereri de programare')->assertSee('Tracking complet')->assertSee('425')
            ->assertSee('Vezi dentwolf.test ↗')->assertDontSee('case-voice', false);

        $this->get('/ro/studii-de-caz/eurocons')->assertOk()->assertSee('„Recomand.”', false)->assertDontSee('case-table', false);
    }

    public function test_articles_are_listed_and_only_those_with_text_have_a_page(): void
    {
        $featured = $this->article(attributes: ['is_featured' => true, 'minutes' => 7, 'checklist_title' => ['ro' => 'Verificarea'], 'checklist' => [['ro' => 'Primul punct.']], 'closing' => ['ro' => '<h2>Pe scurt</h2><p>Atât.</p>']]);
        $this->article('Fără text', ['body' => null]);

        $this->get('/ro/blog')->assertOk()
            ->assertSee('Articol recomandat')->assertSee('7 min')->assertSee('Fără text')
            ->assertSee('href="'.url('/ro/blog/de-ce-reclamele-aduc-click-uri').'"', false)
            ->assertDontSee(url('/ro/blog/fara-text'), false);

        $this->get('/ro/blog/'.$featured->slug_ro)->assertOk()
            ->assertSee('<h2 id="intentia">1. Intenția</h2>', false)
            ->assertSee('<a href="#intentia">Intenția</a>', false)
            ->assertSeeInOrder(['Primul punct.', 'Pe scurt']);

        $this->get('/ro/blog/fara-text')->assertNotFound();
        $this->get('/ro/blog?page=9')->assertNotFound();
    }

    public function test_contact_and_text_pages_open_at_their_slugs(): void
    {
        $this->get('/ro/contact')->assertOk()
            ->assertSee('Landing page')->assertSee('Sub €500')
            ->assertSee('href="tel:+37368383902"', false)
            ->assertSee('https://wa.me/37368383902', false);

        $this->page('privacy', 'text', ['ro' => 'Confidențialitate'], ['body.text' => ['ro' => '<h2>Date</h2><p>Text.</p>']]);
        $this->get('/ro/confidentialitate')->assertOk()->assertSee('<h2>Date</h2>', false);

        $this->page('cookies', 'cookies', ['ro' => 'Cookie-uri'], []);
        $this->get('/ro/cookie-uri')->assertOk()->assertSee('booster-cookie-consent')->assertDontSee('_ga');
    }

    public function test_a_page_without_a_translation_does_not_exist_in_that_language(): void
    {
        $this->service();

        $this->get('/en')->assertNotFound();
        $this->get('/en/services/publicitate-platita')->assertNotFound();

        Page::query()->where('key', Page::HOME)->sole()->update(['title' => ['ro' => 'Acasă', 'en' => 'Home']]);
        $this->get('/en')->assertOk()->assertSee('<html lang="en">', false);
        // The switcher of a Romanian page leads to the English home page once there is one.
        $this->get('/ro/contact')->assertSee('href="'.url('/en').'" hreflang="en"', false);
    }

    public function test_an_address_nobody_serves_gets_the_sites_own_404_and_moved_ones_a_redirect(): void
    {
        $this->get('/ro/nimic')->assertNotFound()->assertSee('Pagina asta <em>nu există.</em>', false)->assertSee('noindex', false);

        Redirect::query()->create(['from_path' => '/ro/vechi', 'to_path' => '/ro/contact', 'status_code' => 301]);
        $this->get('/ro/vechi')->assertRedirect('/ro/contact')->assertStatus(301);

        Redirect::query()->create(['from_path' => '/ro/scos', 'to_path' => '', 'status_code' => 410]);
        $this->get('/ro/scos')->assertStatus(410);
    }

    public function test_what_an_editor_types_is_escaped(): void
    {
        $this->service('<b>Atac</b>', ['slug_ro' => 'atac', 'lead' => ['ro' => '<script>alert(1)</script>']]);

        $this->get('/ro/servicii/atac')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_a_page_asks_the_database_the_same_however_many_items_it_shows(): void
    {
        $count = function (string $url): int {
            $this->get($url)->assertOk();
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($url)->assertOk();

            return count(DB::getQueryLog());
        };

        $this->caseStudy();
        $this->service();
        $this->article();
        $before = [$count('/ro'), $count('/ro/servicii'), $count('/ro/studii-de-caz'), $count('/ro/blog')];

        foreach (range(1, 4) as $number) {
            $case = $this->caseStudy('Caz '.$number);
            $this->service('Serviciu '.$number, ['case_study_id' => $case->id]);
            $this->article('Articol '.$number);
        }

        // Only the highlighted cases of the services may add one query, whatever their number.
        foreach ([$count('/ro'), $count('/ro/servicii'), $count('/ro/studii-de-caz'), $count('/ro/blog')] as $index => $after) {
            $this->assertLessThanOrEqual($before[$index] + 1, $after, "page $index");
        }

        $this->assertSame(5, Service::query()->count());
    }

    public function test_the_first_image_comes_first_and_the_others_wait(): void
    {
        $case = $this->caseStudy('Dent Wolf', ['is_featured' => true]);
        $html = $this->get('/ro/studii-de-caz')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'fetchpriority="high"'));
        $this->assertStringContainsString('type="image/avif"', $html);
        $this->assertMatchesRegularExpression('/<img[^>]*loading="lazy"/', $html);
        $this->assertNotNull($case->heroImage);

        preg_match_all('/<img\b[^>]*>/', $html, $images);
        foreach ($images[0] as $image) {
            $this->assertStringContainsString(' alt="', $image);
        }
    }
}
