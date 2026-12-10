<?php

declare(strict_types=1);

namespace App\Enums;

use App\Admin\Fields\HasSwatch;
use App\Admin\Fields\Swatch;
use App\Enums\Concerns\HasOptions;
use Illuminate\Support\Facades\Vite;

/** Pictogramele de linie ale site-ului (resources/svg/site), pentru formate, reguli și avantaje. */
enum SiteIcon: string implements HasSwatch
{
    use HasOptions;

    case Search = 'search';
    case Zap = 'zap';
    case Users = 'users';
    case Play = 'play';
    case Return = 'return';
    case Layout = 'layout';
    case Monitor = 'monitor';
    case Target = 'target';
    case Gauge = 'gauge';
    case Globe = 'globe';
    case Layers = 'layers';
    case Chat = 'chat';
    case Send = 'send';
    case Bell = 'bell';
    case Bot = 'bot';
    case Code = 'code';
    case Pin = 'pin';
    case Star = 'star';
    case File = 'file';
    case Chart = 'chart';
    case Wallet = 'wallet';
    case Key = 'key';
    case CheckCircle = 'check-circle';
    case Coins = 'coins';
    case Hand = 'hand';
    case Stats = 'stats';

    /** Pictogramele desenate (monede, mână, statistici) sunt imagini; restul vin din sprite. */
    public function swatch(): Swatch
    {
        return match ($this) {
            self::Coins, self::Hand => Swatch::image(Vite::asset('resources/images/icons/'.$this->value.'.svg'), dark: true),
            self::Stats => Swatch::image(Vite::asset('resources/images/icons/chart.svg'), dark: true),
            default => Swatch::icon($this->value),
        };
    }
}
