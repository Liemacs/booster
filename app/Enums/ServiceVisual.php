<?php

declare(strict_types=1);

namespace App\Enums;

use App\Admin\Fields\HasSwatch;
use App\Admin\Fields\Swatch;
use App\Enums\Concerns\HasOptions;
use Illuminate\Support\Facades\Vite;

/** Ilustrația din capul paginii unui serviciu (components/site/service/visuals). */
enum ServiceVisual: string implements HasSwatch
{
    use HasOptions;

    case Ads = 'ads';
    case Website = 'website';
    case Crm = 'crm';
    case Seo = 'seo';
    case Report = 'report';

    /** Miniatura desenului, din pagina serviciului (scripts/admin-visuals.mjs). */
    public function swatch(): Swatch
    {
        return Swatch::image(Vite::asset('resources/images/admin/visuals/'.$this->value.'.webp'));
    }
}
