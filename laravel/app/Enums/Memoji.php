<?php

declare(strict_types=1);

namespace App\Enums;

use App\Admin\Fields\HasSwatch;
use App\Admin\Fields\Swatch;
use App\Enums\Concerns\HasOptions;
use Illuminate\Support\Facades\Vite;

/** Memoji-urile site-ului (resources/images/creators). */
enum Memoji: string implements HasSwatch
{
    use HasOptions;

    case Beard = 'beard';
    case Fist = 'fist';
    case Johanna = 'johanna';
    case Mathias = 'mathias';
    case PaulParty = 'paul-party';
    case PaulTears = 'paul-tears';
    case Sarah = 'sarah';
    case Wave = 'wave';

    public function swatch(): Swatch
    {
        return Swatch::image(Vite::asset('resources/images/creators/'.$this->value.'-128.webp'));
    }
}
