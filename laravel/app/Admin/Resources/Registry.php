<?php

declare(strict_types=1);

namespace App\Admin\Resources;

/** Tipurile de conținut administrate cu lista și formularul comune. */
final class Registry
{
    /** @var list<class-string<\App\Admin\Resources\Resource>> */
    private const array RESOURCES = [
        ServiceResource::class,
        CaseStudyResource::class,
        ClientResource::class,
        ArticleCategoryResource::class,
        ArticleResource::class,
        PageResource::class,
        MediaResource::class,
        RedirectResource::class,
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_map(static fn (string $resource): string => $resource::key(), self::RESOURCES);
    }

    /** @return class-string<\App\Admin\Resources\Resource>|null */
    public static function find(string $key): ?string
    {
        foreach (self::RESOURCES as $resource) {
            if ($resource::key() === $key) {
                return $resource;
            }
        }

        return null;
    }

    /**
     * Resursa care administrează un model (editarea pe pagină caută aici câmpurile lui).
     *
     * @return class-string<\App\Admin\Resources\Resource>|null
     */
    public static function forModel(string $model): ?string
    {
        foreach (self::RESOURCES as $resource) {
            if ($resource::model() === $model) {
                return $resource;
            }
        }

        return null;
    }

    /** @return class-string<\App\Admin\Resources\Resource> */
    public static function get(string $key): string
    {
        return self::find($key) ?? abort(404);
    }
}
