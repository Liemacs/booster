<?php

declare(strict_types=1);

namespace App\Enums;

use App\Admin\Fields\HasSwatch;
use App\Admin\Fields\Swatch;
use App\Enums\Concerns\HasOptions;
use Illuminate\Support\Facades\Vite;

/** Iconițele 3D ale serviciilor (resources/images/icons). */
enum ServiceIcon: string implements HasSwatch
{
    use HasOptions;

    case Megaphone = 'megaphone';
    case Chart = 'chart';
    case Clock = 'clock';
    case Zoom = 'zoom';
    case Calendar = 'calendar';

    public function swatch(): Swatch
    {
        return Swatch::image(Vite::asset('resources/images/icons/'.$this->value.'-96.webp'));
    }
}
