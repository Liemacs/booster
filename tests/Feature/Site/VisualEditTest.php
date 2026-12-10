<?php

declare(strict_types=1);

namespace Tests\Feature\Site;

use App\Models\Page;
use App\Models\Service;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Site\Concerns\BuildsSite;
use Tests\SiteTestCase;

/**
 * Editarea pe pagină (App\Site\VisualEdit): doar echipa vede textele legate de câmpurile lor, salvarea
 * verifică din nou ce și unde se scrie, iar vizitatorii nu primesc nimic din toate acestea.
 */
class VisualEditTest extends SiteTestCase
{
    use BuildsSite;

    private const string SIGNS = "/[\u{2062}\u{2063}\u{200C}\u{200D}\u{2060}\u{2061}]/u";

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->site();
        $this->service = $this->service();
    }

    private function servicePage(string $query = ''): TestResponse
    {
        return $this->get('/ro/servicii/'.$this->service->slug_ro.$query);
    }

    /** @return list<array<string, mixed>> */
    private function entries(TestResponse $response): array
    {
        preg_match('#<script type="application/json" id="visual-edit-data"[^>]*>(.*?)</script>#s', (string) $response->getContent(), $match);

        return json_decode($match[1] ?? '{}', true)['entries'] ?? [];
    }

    /** @param array<string, mixed> $data */
    private function save(array $data): TestResponse
    {
        return $this->postJson(route('visual-edit.save'), $data);
    }

    public function test_visitors_and_viewers_get_the_ordinary_page(): void
    {
        foreach ([null, 'viewer'] as $who) {
            if ($who === 'viewer') {
                $this->asViewer();
            }

            $response = $this->servicePage('?editare')->assertOk();

            $this->assertDoesNotMatchRegularExpression(self::SIGNS, (string) $response->getContent());
            $this->assertStringNotContainsString('visual-edit-data', (string) $response->getContent());
        }
    }

    public function test_an_editor_gets_the_texts_tied_to_their_fields_and_a_page_nobody_keeps(): void
    {
        $this->asEditor();

        $response = $this->servicePage('?editare')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertMatchesRegularExpression(self::SIGNS, (string) $response->getContent());

        $entries = collect($this->entries($response));
        $headline = $entries->firstWhere('path', ['headline']);
        $this->assertSame(['model' => 'service', 'id' => $this->service->getKey(), 'value' => 'Reclame care aduc cereri, *nu doar click-uri*', 'max' => 160],
            array_intersect_key($headline, array_flip(['model', 'id', 'value', 'max'])));
        $this->assertNotNull($entries->firstWhere('path', ['steps', 0, 'title']));
        $this->assertNotNull($entries->firstWhere('path', ['facts', 0]));

        // Textele paginilor fixe se leagă de cheia lor din „content”.
        $this->assertNotNull($entries->first(fn (array $entry): bool => $entry['model'] === 'page' && $entry['path'] === ['content', 'why.items', 0, 'title']));

        // Pagina obișnuită, imediat după, nu poartă semne: cache-ul de conținut nu a păstrat nimic din modul de editare.
        $this->assertDoesNotMatchRegularExpression(self::SIGNS, (string) $this->servicePage()->assertOk()->getContent());
    }

    public function test_a_text_changed_on_the_page_is_saved_where_the_admin_form_keeps_it(): void
    {
        $this->asEditor();

        $this->save(['model' => 'service', 'id' => $this->service->getKey(), 'path' => ['headline'], 'locale' => 'ro', 'value' => "Reclame *mai bune*\u{2062}"])
            ->assertOk()->assertJson(['saved' => true]);
        $this->save(['model' => 'service', 'id' => $this->service->getKey(), 'path' => ['steps', 0, 'title'], 'locale' => 'en', 'value' => 'Account audit'])->assertOk();
        $this->save(['model' => 'service', 'id' => $this->service->getKey(), 'path' => ['facts', 0], 'locale' => 'ro', 'value' => 'Tracking corect'])->assertOk();

        $page = Page::query()->where('key', 'services')->firstOrFail();
        $this->save(['model' => 'page', 'id' => $page->getKey(), 'path' => ['content', 'why.items', 0, 'title'], 'locale' => 'ro', 'value' => 'Totul e al tău'])->assertOk();
        $this->save(['model' => 'page', 'id' => $page->getKey(), 'path' => ['content', 'hero.title'], 'locale' => 'ro', 'value' => 'Alege *ce vrei*'])->assertOk();

        $service = $this->service->fresh();
        $this->assertSame('Reclame *mai bune*', $service->tr('headline', 'ro'));
        // MySQL își ordonează singur cheile din JSON: contează doar perechile.
        $this->assertEquals(['ro' => 'Audit cont', 'en' => 'Account audit'], $service->steps[0]['title']);
        $this->assertSame('Vedem unde se pierd banii.', $service->steps[0]['text']['ro']);
        $this->assertSame(['ro' => 'Tracking corect'], $service->facts[0]);

        $page->refresh();
        $this->assertSame('Totul e al tău', $page->rows('why.items', 'ro')[0]['title']);
        $this->assertSame('key', $page->value('why.items')[0]['icon']);
        $this->assertSame('Alege *ce vrei*', $page->text('hero.title', 'ro'));

        $this->servicePage()->assertOk()->assertSee('mai bune');
    }

    public function test_only_plain_texts_of_editable_content_can_be_written(): void
    {
        $this->asEditor();
        $id = $this->service->getKey();

        // Un câmp care nu există, un rând care nu există, alt model, alt atribut decât textele.
        $this->save(['model' => 'service', 'id' => $id, 'path' => ['slug_ro'], 'locale' => 'ro', 'value' => 'x'])->assertStatus(422);
        $this->save(['model' => 'service', 'id' => $id, 'path' => ['steps', 7, 'title'], 'locale' => 'ro', 'value' => 'x'])->assertStatus(422);
        $this->save(['model' => 'user', 'id' => 1, 'path' => ['name'], 'locale' => 'ro', 'value' => 'x'])->assertNotFound();
        $this->save(['model' => 'service', 'id' => $id, 'path' => ['headline'], 'locale' => 'de', 'value' => 'x'])->assertStatus(422);

        // Lungimea și câmpurile obligatorii, ca în formularul din admin.
        $this->save(['model' => 'service', 'id' => $id, 'path' => ['headline'], 'locale' => 'ro', 'value' => str_repeat('a', 161)])->assertJsonValidationErrors('value');
        $this->save(['model' => 'service', 'id' => $id, 'path' => ['name'], 'locale' => 'ro', 'value' => '  '])->assertJsonValidationErrors('value');

        $this->assertSame('Reclame care aduc cereri, *nu doar click-uri*', $this->service->fresh()->tr('headline', 'ro'));
    }

    public function test_saving_needs_someone_allowed_to_change_the_content(): void
    {
        $data = ['model' => 'service', 'id' => $this->service->getKey(), 'path' => ['headline'], 'locale' => 'ro', 'value' => 'Altceva'];

        $this->save($data)->assertUnauthorized();

        $this->asViewer();
        $this->save($data)->assertForbidden();

        $this->assertSame('Reclame care aduc cereri, *nu doar click-uri*', $this->service->fresh()->tr('headline', 'ro'));
    }

    public function test_icons_and_images_on_the_page_are_tied_to_their_fields(): void
    {
        $this->asEditor();

        $response = $this->servicePage('?editare')->assertOk();
        $entries = collect($this->entries($response));
        $icon = $entries->first(fn (array $entry): bool => ($entry['kind'] ?? null) === 'pick' && $entry['path'] === ['icon']);
        $format = $entries->first(fn (array $entry): bool => $entry['path'] === ['formats', 0, 'icon']);

        $this->assertSame('megaphone', $icon['value']);
        $this->assertSame('search', $format['value']);
        $this->assertStringContainsString('data-ve-slot="', (string) $response->getContent());

        // Opțiunile fiecărei alegeri vin o singură dată, cu imaginile lor.
        preg_match('#id="visual-edit-data"[^>]*>(.*?)</script>#s', (string) $response->getContent(), $match);
        $options = json_decode($match[1], true)['choices'][$format['options']];
        $this->assertContains(['value' => 'star', 'label' => __('site.site_icon.star'), 'swatch' => ['kind' => 'icon', 'value' => 'star', 'dark' => true]], $options);
    }

    public function test_an_icon_is_chosen_only_among_the_options_of_its_field(): void
    {
        $this->asEditor();
        $id = $this->service->getKey();

        $this->postJson(route('visual-edit.pick'), ['model' => 'service', 'id' => $id, 'path' => ['icon'], 'value' => 'calendar'])->assertOk();
        $this->postJson(route('visual-edit.pick'), ['model' => 'service', 'id' => $id, 'path' => ['formats', 0, 'icon'], 'value' => 'star'])->assertOk();
        $this->postJson(route('visual-edit.pick'), ['model' => 'service', 'id' => $id, 'path' => ['memoji'], 'value' => null])->assertOk();

        $this->postJson(route('visual-edit.pick'), ['model' => 'service', 'id' => $id, 'path' => ['icon'], 'value' => 'nope'])->assertJsonValidationErrors('value');
        $this->postJson(route('visual-edit.pick'), ['model' => 'service', 'id' => $id, 'path' => ['icon'], 'value' => null])->assertJsonValidationErrors('value');
        $this->postJson(route('visual-edit.pick'), ['model' => 'service', 'id' => $id, 'path' => ['headline'], 'value' => 'star'])->assertStatus(422);

        $service = $this->service->fresh();
        $this->assertSame('calendar', $service->icon->value);
        $this->assertSame('star', $service->formats[0]['icon']);
        $this->assertSame(['ro' => 'Google Search'], $service->formats[0]['name']);
        $this->assertNull($service->memoji);
    }

    public function test_an_image_comes_from_the_library_or_a_new_upload_and_keeps_its_alternative_text(): void
    {
        $this->asEditor();
        $case = $this->caseStudy();
        $media = $this->media('ecran');
        $target = ['model' => 'case', 'id' => $case->getKey(), 'path' => ['card_image_id']];

        // Fără text alternativ în limba principală nu se salvează nimic.
        $this->post(route('visual-edit.image'), [...$target, 'media' => $media->getKey(), 'alt' => ['ro' => '']], ['Accept' => 'application/json'])->assertJsonValidationErrors('alt.ro');

        $this->post(route('visual-edit.image'), [...$target, 'media' => $media->getKey(), 'alt' => ['ro' => 'Ecranul site-ului', 'en' => 'The website']], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame($media->getKey(), $case->fresh()->card_image_id);
        $this->assertEquals(['ro' => 'Ecranul site-ului', 'en' => 'The website'], $media->fresh()->alt);

        // O imagine nouă intră în bibliotecă gata de afișat.
        $this->post(route('visual-edit.image'), [...$target, 'file' => UploadedFile::fake()->image('nou.jpg', 800, 500), 'alt' => ['ro' => 'Fotografie nouă']], ['Accept' => 'application/json'])->assertOk();
        $uploaded = $case->fresh()->cardImage;
        $this->assertNotSame($media->getKey(), $uploaded->getKey());
        $this->assertTrue($uploaded->isReady());

        // Câmpul nu e obligatoriu: imaginea se poate scoate.
        $this->post(route('visual-edit.image'), [...$target, 'remove' => '1'], ['Accept' => 'application/json'])->assertOk();
        $this->assertNull($case->fresh()->card_image_id);

        // Biblioteca, pentru alegere.
        $this->getJson(route('visual-edit.media'))->assertOk()->assertJsonPath('items.0.id', $uploaded->getKey());
    }

    public function test_choices_and_images_need_someone_allowed_to_change_the_content(): void
    {
        $this->asViewer();

        $this->postJson(route('visual-edit.pick'), ['model' => 'service', 'id' => $this->service->getKey(), 'path' => ['icon'], 'value' => 'calendar'])->assertForbidden();
        $this->getJson(route('visual-edit.media'))->assertForbidden();
        $this->assertSame('megaphone', $this->service->fresh()->icon->value);
    }
}
