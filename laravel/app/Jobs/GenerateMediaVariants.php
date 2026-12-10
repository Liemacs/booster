<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Media\MediaLibrary;
use App\Models\Media;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Generează variantele publice (AVIF, WebP, rezervă) ale unei imagini încărcate. */
final class GenerateMediaVariants implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(public readonly int $mediaId) {}

    public function handle(MediaLibrary $library): void
    {
        $media = Media::query()->find($this->mediaId);

        // Ștearsă între timp: nu mai este nimic de făcut.
        if ($media !== null) {
            $library->process($media);
        }
    }
}
