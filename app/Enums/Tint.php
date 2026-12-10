<?php

declare(strict_types=1);

namespace App\Enums;

use App\Admin\Fields\HasSwatch;
use App\Admin\Fields\Swatch;
use App\Enums\Concerns\HasOptions;

/** Culoarea unui serviciu: fondul cardurilor, eticheta și înclinarea iconiței (clasa „service-tint--…"). */
enum Tint: string implements HasSwatch
{
    use HasOptions;

    case Peach = 'peach';
    case Green = 'green';
    case Purple = 'purple';
    case Blue = 'blue';
    case Yellow = 'yellow';

    /** Fondul cardurilor serviciului, ca în resources/css/site/services.css. */
    public function swatch(): Swatch
    {
        return Swatch::color(match ($this) {
            self::Peach => '#fbe3d0',
            self::Green => 'linear-gradient(146.882deg, #e6eedc 10.615%, #c0daa0 106%)',
            self::Purple => 'linear-gradient(148.417deg, #ede4f7 2.076%, #d3bdec 99.636%)',
            self::Blue => 'linear-gradient(144.758deg, #e1e9f7 3.842%, #a9bfe5 117.9%)',
            self::Yellow => 'linear-gradient(149.393deg, #fbf0ce 6.754%, #f1d788 122.42%)',
        });
    }
}
