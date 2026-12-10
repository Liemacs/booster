<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use App\Admin\Resources\Registry;
use App\Jobs\GenerateMediaVariants;
use App\Livewire\Admin\ResourceEditor;
use App\Livewire\Admin\ResourceTable;
use App\Media\MediaLibrary;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\CaseStudy;
use App\Models\Media;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Site\Concerns\BuildsSite;
use Tests\SiteTestCase;

/** The admin's content pages: one list and one editor for every kind of content. */
class ResourceAdminTest extends SiteTestCase
{
    use BuildsSite;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Queue::fake();
    }

    public function test_every_kind_of_content_has_its_list_and_its_editor(): void
    {
        $this->asAdministrator();
        $service = $this->service();
        $page = $this->page('home', 'home', ['ro' => 'Acasă']);

        foreach (Registry::keys() as $key) {
            $resource = Registry::get($key);

            $this->get(route('resources.index', ['resource' => $key]))->assertOk()
                ->assertSee($resource::label('plural'))
                ->assertSee('id="dashboard-sidebar"', escape: false);

            $resource::creatable()
                ? $this->get(route('resources.create', ['resource' => $key]))->assertOk()->assertSee($resource::label('create'))
                : $this->get(route('resources.create', ['resource' => $key]))->assertNotFound();
        }

        $this->get(route('resources.index', ['resource' => 'services']))->assertSee('Publicitate plătită');
        $this->get(route('resources.edit', ['resource' => 'services', 'record' => $service]))->assertOk()->assertSee('How it works');
        // A page's editor has the fields of its template.
        $this->get(route('resources.edit', ['resource' => 'pages', 'record' => $page]))->assertOk()->assertSee('The planner');
        $this->get(route('resources.edit', ['resource' => 'services', 'record' => 99999]))->assertNotFound();
        $this->get('/admin/content/unknown')->assertNotFound();
    }

    public function test_the_pages_are_for_signed_in_accounts_with_the_right_permission(): void
    {
        $this->get(route('resources.index', ['resource' => 'services']))->assertRedirect(route('login'));

        // The components check for themselves too — a request straight to Livewire gets nowhere.
        Livewire::test(ResourceTable::class, ['resource' => 'services'])->assertForbidden();
        Livewire::test(ResourceEditor::class, ['resource' => 'services'])->assertForbidden();

        $this->actingAs(User::factory()->suspended()->create());
        Livewire::test(ResourceEditor::class, ['resource' => 'services'])->assertForbidden();

        $this->asEditor();
        $this->get(route('resources.index', ['resource' => 'services']))->assertOk();
    }

    public function test_a_service_is_added_checked_and_saved_with_its_lists(): void
    {
        $this->asAdministrator();
        $case = $this->caseStudy();

        $editor = Livewire::test(ResourceEditor::class, ['resource' => 'services'])
            ->set('state.tint', 'roz')
            ->call('save')
            ->assertHasErrors(['state.name.ro' => 'required', 'state.tint'])
            ->set('state.name.ro', 'Publicitate plătită')
            ->set('state.name.en', 'Paid ads')
            ->set('state.tint', 'green')->set('state.icon', 'chart')->set('state.visual', 'website')
            ->set('state.headline.ro', 'Reclame care aduc *cereri*')
            ->call('addRow', 'steps')
            ->set('state.steps.0.title.ro', 'Audit')
            ->set('state.steps.0.text.ro', 'Vedem unde se pierd banii.')
            ->call('addRow', 'steps')
            ->set('state.steps.1.title.ro', 'Lansare')
            ->call('moveRow', 'steps', 1, -1)
            ->call('addRow', 'formats')
            ->set('state.formats.0.icon', 'nimic')
            ->set('state.formats.0.name.ro', 'Google Search')
            ->call('save')
            ->assertHasErrors(['state.formats.0.icon'])
            ->set('state.formats.0.icon', 'search')
            ->set('state.cases', [(string) $case->id])
            ->set('state.is_published', true)
            ->call('save')
            ->assertHasNoErrors();

        $service = Service::query()->sole();
        $editor->assertRedirect(route('resources.edit', ['resource' => 'services', 'record' => $service]));

        $this->assertSame(['publicitate-platita', 'paid-ads'], [$service->slug_ro, $service->slug_en]);
        // MySQL keeps the keys of a JSON object in its own order.
        $this->assertEquals([['title' => 'Lansare'], ['title' => 'Audit', 'text' => 'Vedem unde se pierd banii.']], $service->rowsOf('steps', 'ro'));
        $this->assertSame('search', $service->formats[0]['icon']);
        $this->assertSame([$case->id], $service->cases()->pluck('case_studies.id')->all());
    }

    public function test_formatted_text_is_cleaned_before_it_is_stored(): void
    {
        $this->asAdministrator();
        $case = $this->caseStudy();

        Livewire::test(ResourceEditor::class, ['resource' => 'cases', 'record' => $case->id])
            ->set('state.context.ro', '<p onclick="steal()">Bun <strong>venit</strong></p><script>alert(1)</script><p><a href="javascript:alert(1)">aici</a></p>')
            ->call('save')
            ->assertHasNoErrors();

        $context = $case->fresh()->context['ro'];
        $this->assertStringContainsString('<p>Bun <strong>venit</strong></p>', $context);
        foreach (['<script', 'onclick', 'javascript:'] as $dangerous) {
            $this->assertStringNotContainsString($dangerous, $context);
        }
    }

    public function test_an_image_needs_its_alternative_text_then_goes_to_the_library(): void
    {
        $this->asAdministrator();
        $case = $this->caseStudy('Dent Wolf', ['card_image_id' => null, 'hero_image_id' => null, 'photo_image_id' => null]);
        Media::query()->delete();

        $editor = Livewire::test(ResourceEditor::class, ['resource' => 'cases', 'record' => $case->id])
            ->set('uploads.card_image_id', UploadedFile::fake()->image('IMG_0001.png', 900, 900))
            ->call('save')
            ->assertHasErrors(['state.card_image_id.alt.ro']);
        $this->assertSame(0, Media::query()->count());

        $editor->set('state.card_image_id.alt.ro', 'Site-ul Dent Wolf')->call('save')->assertHasNoErrors();

        $media = Media::query()->sole();
        $this->assertSame($media->id, $case->fresh()->card_image_id);
        $this->assertSame(['card', 'site-ul-dent-wolf'], [$media->preset, $media->basename]);
        Queue::assertPushed(GenerateMediaVariants::class);

        Livewire::test(ResourceEditor::class, ['resource' => 'cases', 'record' => $case->id])
            ->set('uploads.hero_image_id', UploadedFile::fake()->createWithContent('hero.jpg', '<?php echo 1;'))
            ->set('state.hero_image_id.alt.ro', 'Hero')
            ->call('save')
            ->assertHasErrors(['uploads.hero_image_id']);
    }

    public function test_the_list_searches_filters_and_pages_in_the_database(): void
    {
        $this->asAdministrator();
        $this->service('Publicitate');
        $this->service('CRM', ['is_published' => false]);
        Service::factory()->count(12)->create();

        Livewire::test(ResourceTable::class, ['resource' => 'services'])
            ->set('search', 'PUBLIC')->assertSee('Publicitate')->assertDontSee('>CRM<', false)
            ->set('search', '')
            ->set('filters.is_published', '0')->assertSee('CRM')->assertDontSee('Publicitate')
            ->call('resetFilters')
            ->set('perPage', 10)
            ->assertViewHas('table', fn ($table): bool => $table->rows->total() === 14 && $table->rows->count() === 10 && $table->rows->lastPage() === 2);
    }

    public function test_rows_are_published_unpublished_and_deleted_unless_something_depends_on_them(): void
    {
        $this->asAdministrator();
        $services = Service::factory()->count(2)->create();
        $ids = $services->pluck('id')->map(fn ($id) => (string) $id)->all();

        Livewire::test(ResourceTable::class, ['resource' => 'services'])->call('runBulkAction', 'unpublish', $ids);
        $this->assertSame(0, Service::query()->published()->count());
        Livewire::test(ResourceTable::class, ['resource' => 'services'])->call('runBulkAction', 'publish', $ids);
        $this->assertSame(2, Service::query()->published()->count());

        // A category with articles stays; an empty one goes (after the confirmation).
        $article = $this->article();
        $empty = ArticleCategory::query()->create(['name' => ['ro' => 'Goală'], 'tone' => 'crm']);
        $table = Livewire::test(ResourceTable::class, ['resource' => 'article-categories'])
            ->call('runRowAction', 'delete', (string) $article->article_category_id, true)
            ->call('runRowAction', 'delete', (string) $empty->id)
            ->assertDispatched('dashboard:confirm');
        $this->assertNotNull($empty->fresh());
        $table->call('runRowAction', 'delete', (string) $empty->id, true);
        $this->assertNull($empty->fresh());
        $this->assertNotNull($article->category->fresh());

        Livewire::test(ResourceEditor::class, ['resource' => 'services', 'record' => $services[0]->id])
            ->call('delete', true)
            ->assertRedirect(route('resources.index', ['resource' => 'services']));
        $this->assertSame(1, Service::query()->count());
    }

    public function test_a_page_keeps_its_texts_lists_and_switches_and_cannot_be_deleted(): void
    {
        $this->asAdministrator();
        $page = $this->page('home', 'home', ['ro' => 'Acasă']);

        Livewire::test(ResourceEditor::class, ['resource' => 'pages', 'record' => $page->id])
            ->set('state.c__hero__title.ro', 'Construim *sisteme*')
            ->set('state.c__system__visible', true)
            ->call('addRow', 'c__rules__items')
            ->set('state.c__rules__items.0.icon', 'coins')
            ->set('state.c__rules__items.0.title.ro', 'Buget separat')
            ->call('save')
            ->assertHasNoErrors()
            ->call('delete', true);

        $page->refresh();
        $this->assertSame('Construim *sisteme*', $page->text('hero.title', 'ro'));
        $this->assertTrue($page->value('system.visible'));
        $this->assertEquals([['icon' => 'coins', 'title' => 'Buget separat']], $page->rows('rules.items', 'ro'));
    }

    public function test_redirects_and_articles_follow_their_own_rules(): void
    {
        $user = $this->asAdministrator();

        Livewire::test(ResourceEditor::class, ['resource' => 'redirects'])
            ->set('state.from_path', 'vechi')->set('state.to_path', '/ro/nou')->set('state.status_code', '301')
            ->call('save')->assertHasErrors(['state.from_path'])
            ->set('state.from_path', '/ro/vechi/')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('redirects', ['from_path' => '/ro/vechi', 'to_path' => '/ro/nou', 'status_code' => 301, 'is_automatic' => false]);
        $this->assertSame(1, Redirect::query()->count());

        Livewire::test(ResourceEditor::class, ['resource' => 'articles'])
            ->set('state.title.ro', 'Cât buget îți trebuie')
            ->set('state.published_at', '2026-03-25')
            ->set('state.is_published', true)
            ->call('save')->assertHasNoErrors();

        $article = Article::query()->sole();
        $this->assertSame(['cat-buget-iti-trebuie', null, $user->id], [$article->slug_ro, $article->slug_en, $article->author_id]);
    }

    public function test_the_media_library_changes_texts_and_deletes_only_what_is_unused(): void
    {
        $this->asAdministrator();
        $library = app(MediaLibrary::class);
        $used = $library->store(UploadedFile::fake()->image('a.png', 200, 200), ['ro' => 'Folosită']);
        $unused = $library->store(UploadedFile::fake()->image('b.png', 210, 200), ['ro' => 'Nefolosită']);
        CaseStudy::factory()->create(['card_image_id' => $used->id]);

        Livewire::test(ResourceEditor::class, ['resource' => 'media', 'record' => $used->id])
            ->set('state.alt.ro', '')->call('save')->assertHasErrors(['state.alt.ro'])
            ->set('state.alt.ro', 'Site-ul')->call('save')->assertHasNoErrors();

        Livewire::test(ResourceTable::class, ['resource' => 'media'])
            ->call('runBulkAction', 'delete', [(string) $used->id, (string) $unused->id], false, true);

        $this->assertNotNull($used->fresh());
        $this->assertNull($unused->fresh());
    }

    public function test_every_section_and_field_of_every_template_has_a_name_in_every_admin_language(): void
    {
        foreach (['ro', 'en', 'ru'] as $locale) {
            foreach (config('pages.templates') as $template => $sections) {
                foreach ($sections as $section => $fields) {
                    $this->assertTrue(trans()->has("admin.page_sections.$section", $locale, false), "$locale: $template.$section");

                    foreach ($fields as $field => $type) {
                        $names = [$field, ...array_keys(is_array($type) ? $type['fields'] ?? [] : [])];
                        foreach ($names as $name) {
                            $this->assertTrue(trans()->has("admin.page_fields.$name", $locale, false), "$locale: $template.$section.$name");
                        }
                    }
                }
            }
        }
    }
}
