<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\Page;
use App\Support\ContentCache;
use App\Support\Locales;
use App\Support\Settings;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * llms.txt și llms-full.txt: prezentarea firmei și a paginilor ei pentru
 * motoarele AI, în Markdown — aceleași date ca pe site.
 */
final class Llms
{
    public static function index(): string
    {
        return ContentCache::remember('llms.index', static function (): string {
            $name = (string) Settings::get('company.name', config('app.name'));
            $lines = ['# '.$name, ''];

            foreach (Locales::all() as $locale) {
                Documents::in($locale, static function () use (&$lines, $locale): void {
                    $home = Page::query()->where('key', Page::HOME)->where('is_published', true)->first();

                    if ($home === null || ! $home->isTranslatedIn($locale)) {
                        return;
                    }

                    if ($locale === Locales::default()) {
                        if (filled($summary = $home->seoDescription($locale))) {
                            array_push($lines, '> '.$summary, '');
                        }

                        $lines = [...$lines, ...self::facts($locale), ''];
                    }

                    array_push($lines, '## '.Locales::name($locale), '');

                    foreach (Documents::all() as [, $model]) {
                        if ($model->isTranslatedIn($locale) && ($url = SiteUrl::to($model)) !== null) {
                            $lines[] = self::item(Documents::label($model, $locale), $url, $model->seoDescription($locale));
                        }
                    }

                    $lines[] = '';
                });
            }

            array_push($lines, '## Optional', '', '- ['.$name.' — llms-full.txt]('.url('/llms-full.txt').')');

            return implode("\n", $lines)."\n";
        });
    }

    /** Conținutul paginilor, ca Markdown, în toate limbile site-ului. */
    public static function full(): string
    {
        return ContentCache::remember('llms.full', static function (): string {
            $parts = [];

            foreach (Locales::all() as $locale) {
                Documents::in($locale, static function () use (&$parts, $locale): void {
                    foreach (Documents::all() as [, $model]) {
                        if (! $model->isTranslatedIn($locale) || ($url = SiteUrl::to($model)) === null) {
                            continue;
                        }

                        try {
                            $markdown = Markdown::fromPage(Documents::render($model), $url);
                        } catch (HttpException|ModelNotFoundException) {
                            // Pagina nu există în această limbă.
                            continue;
                        } catch (Throwable $e) {
                            report($e);

                            continue;
                        }

                        $parts[] = '<!-- '.$url.' -->'."\n\n".$markdown;
                    }
                });
            }

            return implode("\n---\n\n", $parts);
        });
    }

    /**
     * Faptele de bază despre firmă, din setări: aceleași date ca în subsol și în datele structurate.
     *
     * @return list<string>
     */
    private static function facts(string $locale): array
    {
        return array_values(array_filter([
            filled($legal = Settings::get('company.legal_name')) ? '- '.$legal : null,
            filled($founded = Settings::get('company.founded')) ? '- '.__('front.llms.founded', ['year' => $founded]) : null,
            filled($address = Settings::text('contact.address', $locale)) ? '- '.__('front.contact.address').': '.$address : null,
            filled($phone = Settings::get('contact.phone')) ? '- '.__('front.contact.phone').': '.$phone : null,
            filled($email = Settings::get('contact.email')) ? '- '.__('front.contact.email').': '.$email : null,
        ]));
    }

    private static function item(?string $title, string $url, ?string $summary): string
    {
        return '- ['.$title.']('.$url.'.md)'.(filled($summary) ? ': '.preg_replace('/\s+/', ' ', $summary) : '');
    }
}
