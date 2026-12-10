<?php

declare(strict_types=1);

namespace App\Enums;

use App\Admin\Fields\HasSwatch;
use App\Admin\Fields\Swatch;
use App\Enums\Concerns\HasOptions;

/** Nuanța etichetei unei categorii de articole (clasa „post--…"). */
enum ArticleTone: string implements HasSwatch
{
    use HasOptions;

    case Ads = 'ads';
    case Meta = 'meta';
    case Crm = 'crm';
    case Seo = 'seo';
    case Report = 'raport';
    case Web = 'web';

    /** Fondul cardului de articol, ca în resources/css/site/blog.css. */
    public function swatch(): Swatch
    {
        return Swatch::color(match ($this) {
            self::Ads => '#fbe3d0',
            self::Meta => 'linear-gradient(146deg, #fce6e2 8%, #f2b5ab 118%)',
            self::Crm => 'linear-gradient(148.417deg, #ede4f7 2.076%, #d3bdec 99.636%)',
            self::Seo => 'linear-gradient(144.758deg, #e1e9f7 3.842%, #a9bfe5 117.9%)',
            self::Report => 'linear-gradient(149.393deg, #fbf0ce 6.754%, #f1d788 122.42%)',
            self::Web => 'linear-gradient(146.882deg, #e6eedc 10.615%, #c0daa0 106%)',
        });
    }
}
