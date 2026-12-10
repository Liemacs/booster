<?php

declare(strict_types=1);

namespace App\Site;

use App\Http\Controllers\Site\ArticlesController;
use App\Http\Controllers\Site\CasesController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\ServicesController;
use App\Models\Article;
use App\Models\CaseStudy;
use App\Models\Page;
use App\Models\Service;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;

/**
 * Paginile publice care se indexează și felul în care se redă fiecare — de
 * același controler care le servește vizitatorilor. Le folosesc auditul SEO
 * și llms-full.txt.
 */
final class Documents
{
    /** @return list<array{0: string, 1: Model}> resursa din admin și modelul */
    public static function all(): array
    {
        $documents = [];

        foreach (Page::query()->where('is_published', true)->where('robots_index', true)->orderBy('id')->get() as $page) {
            $documents[] = ['pages', $page];
        }

        foreach (Service::query()->published()->ordered()->where('robots_index', true)->get() as $service) {
            $documents[] = ['services', $service];
        }

        foreach (CaseStudy::query()->published()->ordered()->where('robots_index', true)->get() as $case) {
            $documents[] = ['cases', $case];
        }

        foreach (Article::query()->published()->where('robots_index', true)->orderByDesc('published_at')->get() as $article) {
            if ($article->hasPage(Locales::default())) {
                $documents[] = ['articles', $article];
            }
        }

        return $documents;
    }

    /** HTML-ul unei pagini, în limba curentă a aplicației. */
    public static function render(Model $model): string
    {
        $slug = (string) $model->slug(app()->getLocale());

        $view = match (true) {
            $model instanceof Page => match ($model->key) {
                Page::HOME => app(HomeController::class)(),
                'services' => app(ServicesController::class)->index(),
                'cases' => app(CasesController::class)->index(),
                'articles' => app(ArticlesController::class)->index(),
                default => app(PageController::class)($slug),
            },
            $model instanceof Service => app(ServicesController::class)->show($slug),
            $model instanceof CaseStudy => app(CasesController::class)->show($slug),
            $model instanceof Article => app(ArticlesController::class)->show($slug),
        };

        return $view->render();
    }

    /** Numele unei pagini, într-o limbă. */
    public static function label(Model $model, string $locale): string
    {
        return match (true) {
            $model instanceof CaseStudy => $model->client,
            $model instanceof Service => (string) $model->tr('name', $locale),
            default => (string) $model->tr('title', $locale),
        };
    }

    /** Rulează ceva într-o limbă a site-ului și revine la cea dinainte. */
    public static function in(string $locale, callable $callback): mixed
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            return $callback();
        } finally {
            app()->setLocale($previous);
        }
    }
}
