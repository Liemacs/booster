<?php

declare(strict_types=1);

namespace Tests\Feature\Site\Concerns;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\CaseStudy;
use App\Models\Media;
use App\Models\Page;
use App\Models\Service;
use App\Support\Settings;
use Illuminate\Support\Str;

/** What the tests of the public site build their pages from. */
trait BuildsSite
{
    /** @param array<string, mixed> $content */
    protected function page(string $key, string $template, array $title, array $content = [], bool $published = true): Page
    {
        $page = new Page(['title' => $title, 'content' => $content, 'is_published' => $published]);
        $page->forceFill(['key' => $key, 'template' => $template])->save();

        return $page;
    }

    /** A processed image: the rows the pipeline would have left, without the files. */
    protected function media(string $name, bool $alpha = false): Media
    {
        $variants = [];

        foreach ([320, 960] as $width) {
            foreach (['avif', 'webp', $alpha ? 'png' : 'jpeg'] as $format) {
                $variants[] = ['format' => $format, 'width' => $width, 'height' => (int) ($width * 0.6), 'path' => "media/x/$name-$width.".($format === 'jpeg' ? 'jpg' : $format), 'size' => 1000];
            }
        }

        return Media::query()->forceCreate([
            'original_path' => "media/originals/$name", 'basename' => $name, 'mime' => $alpha ? 'image/png' : 'image/jpeg',
            'width' => 960, 'height' => 576, 'size' => 1000, 'has_alpha' => $alpha, 'hash' => sha1($name.Str::random(8)),
            'alt' => ['ro' => "Imagine $name", 'en' => "Image $name"], 'preset' => 'photo', 'status' => 'ready', 'variants' => $variants,
        ]);
    }

    /** The site’s fixed pages, as the seeder would leave them, with the least content. */
    protected function site(): void
    {
        $this->page(Page::HOME, 'home', ['ro' => 'Acasă'], [
            'hero.title' => ['ro' => 'Construim sisteme care aduc *Clienți.*'],
            'hero.lead' => ['ro' => 'Reclame, website și CRM într-un singur sistem.'],
            'planner.title' => ['ro' => "Nu trebuie să scrii singur\n*un brief.*"],
            'cta.title' => ['ro' => 'Ce vrei să obții?'],
            'cta.button' => ['ro' => 'Discutăm'],
        ]);
        $this->page('services', 'services', ['ro' => 'Servicii'], ['hero.title' => ['ro' => 'Alege ce vrei *să rezolvi.*'], 'why.title' => ['ro' => 'E simplu'], 'why.items' => [['icon' => 'key', 'title' => ['ro' => 'Conturile sunt ale tale']]]]);
        $this->page('cases', 'cases', ['ro' => 'Studii de caz'], ['hero.title' => ['ro' => '*Rezultate*, nu promisiuni.']]);
        $this->page('articles', 'articles', ['ro' => 'Blog'], ['hero.title' => ['ro' => 'Idei practice']]);
        $this->page('contact', 'contact', ['ro' => 'Contacte'], [
            'hero.title' => ['ro' => 'Spune-ne obiectivul.'],
            'form.needs' => [['text' => ['ro' => 'Landing page']]],
            'form.budgets' => [['text' => ['ro' => 'Sub €500']]],
        ])->update(['slug_ro' => 'contact']);

        Settings::put(['company.name' => 'Booster.md', 'contact.phone' => '+373 68 383 902', 'contact.email' => 'salut@booster.test', 'contact.address' => ['ro' => 'Chișinău, Moldova']]);
    }

    /** @param array<string, mixed> $attributes */
    protected function service(string $name = 'Publicitate plătită', array $attributes = []): Service
    {
        return Service::factory()->create([
            'name' => ['ro' => $name],
            'headline' => ['ro' => 'Reclame care aduc cereri, *nu doar click-uri*'],
            'steps_title' => ['ro' => 'Cum lucrează *reclamele tale*'],
            'steps' => [['title' => ['ro' => 'Audit cont'], 'text' => ['ro' => 'Vedem unde se pierd banii.']]],
            'formats' => [['icon' => 'search', 'name' => ['ro' => 'Google Search'], 'text' => ['ro' => 'Căutare.']]],
            'problems' => [['problem' => ['ro' => 'Telefonul nu sună.'], 'title' => ['ro' => 'Reclame legate de cereri'], 'text' => ['ro' => 'Obiectiv clar.']]],
            'stages' => [['title' => ['ro' => 'Lansare'], 'time' => ['ro' => '7 zile'], 'points' => ['ro' => "Structura\nTextele"]]],
            'facts' => [['ro' => 'Tracking din prima zi']],
            ...$attributes,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    protected function caseStudy(string $client = 'Dent Wolf', array $attributes = []): CaseStudy
    {
        return CaseStudy::factory()->create([
            'client' => $client,
            'badge' => 'DW',
            'slug_ro' => Str::slug($client),
            'summary' => ['ro' => 'Google Ads, Meta și CRM'],
            'headline' => ['ro' => "$client: *campanie de la zero*"],
            'lead' => ['ro' => 'Reclamele și CRM-ul lucrează împreună.'],
            'website' => 'https://www.dentwolf.test/',
            'figures' => [['value' => ['ro' => '25'], 'label' => ['ro' => 'cereri de programare']]],
            'work_title' => ['ro' => 'Ce am făcut'],
            'work' => [['title' => ['ro' => 'Tracking complet'], 'text' => ['ro' => 'Din prima zi.']]],
            'numbers_title' => ['ro' => 'Cifrele'],
            'numbers_columns' => [['ro' => 'Iulie 2026']],
            'numbers' => [['label' => ['ro' => 'Click-uri'], 'first' => ['ro' => '425']]],
            'card_image_id' => $this->media('card')->id,
            'hero_image_id' => $this->media('hero')->id,
            'photo_image_id' => $this->media('photo')->id,
            ...$attributes,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    protected function article(string $title = 'De ce reclamele aduc click-uri', array $attributes = []): Article
    {
        return Article::factory()->create([
            'title' => ['ro' => $title],
            'article_category_id' => ArticleCategory::query()->firstOrCreate(['slug_ro' => 'google-ads'], ['name' => ['ro' => 'Google Ads'], 'tone' => 'ads'])->getKey(),
            'body' => ['ro' => '<p>Introducere.</p><h2>1. Intenția</h2><p>Text.</p><h2>2. Pagina</h2><p>Text.</p>'],
            'cover_image_id' => $this->media('cover')->id,
            ...$attributes,
        ]);
    }
}
