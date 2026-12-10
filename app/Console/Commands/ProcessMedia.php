<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\MediaStatus;
use App\Media\MediaLibrary;
use App\Models\Media;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Generează pe loc variantele imaginilor (fără coadă): după seeder, sau
 * după o schimbare a lățimilor / calității din config/media.php.
 *
 *   php artisan media:process          cele neprocesate sau eșuate
 *   php artisan media:process --all    toate, din nou
 */
#[Signature('media:process {--all : Regenerează variantele tuturor imaginilor}')]
#[Description('Generează variantele publice (AVIF, WebP, rezervă) ale imaginilor')]
final class ProcessMedia extends Command
{
    public function handle(MediaLibrary $library): int
    {
        $query = Media::query()->when(! $this->option('all'), fn ($query) => $query->where('status', '!=', MediaStatus::Ready->value));
        $total = $query->count();

        if ($total === 0) {
            $this->components->info('Toate imaginile au variantele generate.');

            return self::SUCCESS;
        }

        $failed = 0;
        $bar = $this->output->createProgressBar($total);

        $query->orderBy('id')->each(function (Media $media) use ($library, $bar, &$failed): void {
            try {
                $library->process($media);
            } catch (Throwable $e) {
                $failed++;
                $this->newLine();
                $this->components->error("Imaginea {$media->getKey()} ({$media->basename}): {$e->getMessage()}");
            }

            $bar->advance();
        });

        $bar->finish();
        $this->newLine(2);
        $this->components->info(($total - $failed)." imagini procesate, $failed eșuate.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
