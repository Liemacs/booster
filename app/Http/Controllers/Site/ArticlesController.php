<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Page;
use App\Site\Meta;
use App\Site\Schema;
use App\Site\SiteUrl;
use App\Site\Toc;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/** Blogul: lista (cu filtrele pe categorii, în browser) și pagina unui articol. */
final class ArticlesController extends SiteController
{
    /** Câte articole are „Mai multe din blog". */
    private const int MORE = 3;

    public function index(): View
    {
        $locale = app()->getLocale();
        $page = $this->page('articles');

        $articles = $this->cards($locale)
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(config('site.articles_per_page'));

        abort_if($articles->currentPage() > 1 && $articles->isEmpty(), 404);

        return view('site.articles.index', [
            'section' => 'articles',
            'page' => $page,
            'articles' => $articles,
            'categories' => ArticleCategory::query()->orderBy('position')->orderBy('id')->get(['id', 'name', 'tone'])
                ->filter(static fn (ArticleCategory $category): bool => $category->isTranslatedIn($locale))
                ->values(),
            'meta' => $this->listMeta($page, $articles),
        ]);
    }

    public function show(string $article): View
    {
        $locale = app()->getLocale();

        $current = $this->visible($locale)
            ->whereSlug($locale, $article)
            ->with(['category', 'coverImage', 'ogImage', 'caseStudy' => static fn ($case) => $case->select(['id', 'client', 'summary', 'feature_label', 'market', 'industry', 'slug_ro', 'slug_en', 'is_published'])])
            ->firstOrFail();

        // Un articol fără text apare doar în listă.
        abort_unless($current->hasPage($locale), 404);

        return view('site.articles.show', [
            'section' => 'articles',
            'page' => $this->page('articles'),
            'article' => $current,
            'body' => Toc::of($current->tr('body')),
            'more' => $this->more($current, $locale),
            'meta' => Meta::of(
                $current,
                $this->breadcrumbs([
                    SiteUrl::pageTitle('articles') ?? '' => SiteUrl::page('articles'),
                    $current->tr('title') => null,
                ]),
                $current->coverImage,
                'article',
                nodes: [Schema::article($current, (string) SiteUrl::to($current))],
                publishedAt: $current->published_at,
            ),
        ]);
    }

    /**
     * Paginile următoare ale listei au adresa lor canonică.
     *
     * @param  LengthAwarePaginator<int, Article>  $articles
     */
    private function listMeta(Page $page, LengthAwarePaginator $articles): Meta
    {
        $url = (string) SiteUrl::page('articles');

        $meta = Meta::of(
            $page,
            $this->breadcrumbs([$page->tr('title') => null]),
            $articles->first()?->coverImage,
            pageType: 'CollectionPage',
            nodes: [Schema::itemList($url, collect($articles->items())->map(static fn (Article $article): array => [
                'name' => (string) $article->tr('title'),
                'url' => $article->hasPage() ? SiteUrl::to($article) : null,
            ]), $page->tr('title'))],
        );

        return $articles->currentPage() > 1 ? $meta->with(canonical: $url.'?page='.$articles->currentPage()) : $meta;
    }

    /**
     * Articolele pe care le vede un vizitator: publicate, cu data ajunsă, traduse în limba paginii.
     *
     * @return Builder<Article>
     */
    private function visible(string $locale): Builder
    {
        return Article::query()
            ->published()
            ->whereNotNull('title->'.$locale)
            ->where('title->'.$locale, '!=', '');
    }

    /**
     * Aceleași, doar cu coloanele cardurilor.
     *
     * @return Builder<Article>
     */
    private function cards(string $locale): Builder
    {
        return $this->visible($locale)
            ->select(['id', 'article_category_id', 'title', 'excerpt', 'body', 'closing', 'slug_ro', 'slug_en', 'cover_image_id', 'minutes', 'is_featured', 'published_at'])
            ->with(['category:id,name,tone', 'coverImage']);
    }

    /**
     * „Mai multe din blog": cele alese în admin (Asemănătoare), completate cu cele mai noi.
     *
     * @return EloquentCollection<int, Article>
     */
    private function more(Article $article, string $locale): EloquentCollection
    {
        $chosen = $article->related()->pluck('articles.id');
        $latest = $this->visible($locale)->whereKeyNot($article->getKey())->orderByDesc('published_at')->orderByDesc('id')
            ->limit(self::MORE + $chosen->count())->pluck('id');
        $picked = $chosen->concat($latest)->unique()->take(self::MORE)->values();

        return $this->cards($locale)->whereKey($picked)->get()
            ->sortBy(static fn (Article $item): int => (int) $picked->search($item->getKey()))
            ->values();
    }
}
