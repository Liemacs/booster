<?php

declare(strict_types=1);

namespace App\Enums;

/** Starea procesării unei imagini: variantele publice se generează prin coadă. */
enum MediaStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Failed = 'failed';
}
