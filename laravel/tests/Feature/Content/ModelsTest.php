<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use App\Models\Article;
use App\Models\CaseStudy;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Service;
use App\Support\ContentCache;
use Illuminate\Support\Carbon;
use Tests\SiteTestCase;

/** The rules every kind of content follows: slugs, languages, lists, search meta, the cache. */
class ModelsTest extends SiteTestCase
{
    public function test_slugs_are_made_from_the_name_and_stay_unique(): void
    {
        $first = Service::factory()->create(['name' => ['ro' => 'Publicitate plătită']]);
        $second = Service::factory()->create(['name' => ['ro' => 'Publicitate plătită', 'en' => 'Paid ads']]);

        $this->assertSame(['publicitate-platita', null], [$first->slug_ro, $first->slug_en]);
        $this->assertSame(['publicitate-platita-2', 'paid-ads'], [$second->slug_ro, $second->slug_en]);
        $this->assertSame('/ro/servicii/publicitate-platita', $first->publicPath('ro'));
        $this->assertNull($first->publicPath('en'));
        $this->assertSame(['ro', 'en'], $second->translatedLocales());
    }

    public function test_a_changed_slug_leaves_a_redirect_from_the_old_address(): void
    {
        $case = CaseStudy::factory()->create(['slug_ro' => 'dent-wolf']);
        $case->update(['slug_ro' => 'dent-wolf-sua']);

        $this->assertSame(['/ro/studii-de-caz/dent-wolf', '/ro/studii-de-caz/dent-wolf-sua'], Redirect::query()->sole()->only(['from_path', 'to_path']) |> array_values(...));
    }

    public function test_lists_come_out_in_one_language_without_empty_rows(): void
    {
        $service = Service::factory()->create([
            'steps' => [['title' => ['ro' => 'Audit', 'en' => 'Audit EN']], ['title' => ['ro' => 'Lansare']], ['title' => []]],
            'facts' => [['ro' => 'Unu', 'en' => 'One'], ['ro' => 'Doi']],
        ]);

        $this->assertSame([['title' => 'Audit'], ['title' => 'Lansare']], $service->rowsOf('steps', 'ro'));
        // Without a translation, the main language answers.
        $this->assertSame([['title' => 'Audit EN'], ['title' => 'Lansare']], $service->rowsOf('steps', 'en'));
        $this->assertSame(['One', 'Doi'], $service->trList('facts', 'en'));
    }

    public function test_search_meta_fall_back_to_the_content(): void
    {
        $service = Service::factory()->create(['name' => ['ro' => 'SEO'], 'lead' => ['ro' => str_repeat('Text lung. ', 40)]]);

        $this->assertSame('SEO', $service->seoTitle('ro'));
        $this->assertLessThanOrEqual(156, mb_strlen((string) $service->seoDescription('ro')));

        $service->update(['seo_title' => ['ro' => 'SEO în Chișinău']]);
        $this->assertSame('SEO în Chișinău', $service->seoTitle('ro'));
    }

    public function test_an_article_is_public_only_once_published_and_its_date_has_come(): void
    {
        Article::factory()->create();
        Article::factory()->draft()->create();
        Article::factory()->create(['published_at' => Carbon::now()->addDay()]);

        $this->assertSame(1, Article::query()->published()->count());
        $this->assertNotNull(Article::factory()->create(['published_at' => null])->published_at);
    }

    public function test_pages_hold_their_texts_by_field(): void
    {
        $page = new Page(['title' => ['ro' => 'Acasă'], 'content' => ['hero.title' => ['ro' => 'Titlu'], 'planner.questions' => [['text' => ['ro' => 'Ce vinzi?']]], 'system.visible' => true]]);
        $page->forceFill(['key' => Page::HOME, 'template' => 'home'])->save();

        $this->assertSame('Titlu', $page->text('hero.title', 'ro'));
        $this->assertNull($page->text('hero.title', 'en'));
        $this->assertSame(['Ce vinzi?'], $page->lines('planner.questions', 'ro'));
        $this->assertTrue($page->value('system.visible'));
        $this->assertSame('/ro', $page->publicPath('ro'));
    }

    public function test_saving_content_makes_the_public_cache_stale(): void
    {
        $before = ContentCache::version();
        Service::factory()->create();

        $this->assertNotSame($before, ContentCache::version());
    }
}
