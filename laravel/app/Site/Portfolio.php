<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\Service;
use App\Support\RequestMemo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Serviciile, studiile de caz și clienții publicați, în limba paginii. Se
 * citesc o singură dată pe cerere (meniul, subsolul și pagina le folosesc
 * pe aceleași) și doar cu coloanele cardurilor.
 */
final class Portfolio
{
    private const array SERVICE_COLUMNS = [
        'id', 'name', 'slug_ro', 'slug_en', 'tint', 'icon', 'tag', 'menu_label', 'headline', 'lead', 'card_title', 'card_text',
        'card_items', 'formats', 'problems', 'case_study_id', 'position', 'is_published', 'robots_index', 'updated_at',
    ];

    private const array CASE_COLUMNS = [
        'case_studies.id', 'client', 'badge', 'summary', 'slug_ro', 'slug_en', 'industry', 'market', 'group_name', 'group_position', 'channels', 'card_meta',
        'feature_label', 'feature_stats', 'tilt', 'memoji', 'card_image_id', 'hero_image_id', 'photo_image_id', 'is_featured',
        'case_studies.position', 'is_published', 'robots_index', 'updated_at',
    ];

    /** @return Collection<int, Service> */
    public static function services(): Collection
    {
        return self::once('services', static fn (): Collection => self::visible(Service::query()->select(self::SERVICE_COLUMNS)->ordered())
            ->with(['highlightedCase:id,client,summary,slug_ro,slug_en'])
            ->get());
    }

    /** @return Collection<int, CaseStudy> */
    public static function cases(): Collection
    {
        return self::once('cases', static fn (): Collection => self::visible(CaseStudy::query()->select(self::CASE_COLUMNS)->ordered(), 'summary')
            ->with(['cardImage', 'heroImage', 'photoImage'])
            ->get());
    }

    /** @return Collection<int, Client> */
    public static function clients(): Collection
    {
        return self::once('clients', static fn (): Collection => Client::query()
            ->published()
            ->ordered()
            ->with('logoImage')
            ->get(['id', 'name', 'logo', 'logo_image_id', 'scale', 'position']));
    }

    /** Cardurile de caz ale unei relații (serviciul), cu coloanele și imaginea lor. */
    public static function caseCards(BelongsToMany $cases): void
    {
        self::visible($cases->getQuery(), 'summary');
        $cases->select(self::CASE_COLUMNS)->with('cardImage');
    }

    /**
     * Doar ce este publicat și tradus în limba paginii.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    private static function visible(Builder $query, string $attribute = 'name'): Builder
    {
        $column = $query->qualifyColumn($attribute).'->'.app()->getLocale();

        return $query->where($query->qualifyColumn('is_published'), true)->whereNotNull($column)->where($column, '!=', '');
    }

    private static function once(string $key, callable $load): Collection
    {
        return app(RequestMemo::class)->remember('portfolio.'.$key.'.'.app()->getLocale(), $load(...));
    }
}
