<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use App\Enums\MediaStatus;
use App\Jobs\GenerateMediaVariants;
use App\Media\InvalidImage;
use App\Media\MediaLibrary;
use App\Models\CaseStudy;
use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\SiteTestCase;

/**
 * Uploading images: checked by their real content, the original kept
 * private under a generated name, the public versions (AVIF, WebP and a
 * fallback) made through the queue.
 */
class MediaUploadTest extends SiteTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Queue::fake();
    }

    /** A real image file, optionally with transparency. */
    private function image(string $name, int $width, int $height, bool $alpha = false): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);

        if ($alpha) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        }
        imagefilledellipse($image, intdiv($width, 2), intdiv($height, 2), intdiv($width, 2), intdiv($height, 2), imagecolorallocate($image, 172, 120, 55));

        $path = tempnam(sys_get_temp_dir(), 'img');
        str_ends_with($name, '.png') ? imagepng($image, $path) : imagejpeg($image, $path, 90);

        return new UploadedFile($path, $name, null, null, true);
    }

    private function fake(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'fake');
        file_put_contents($path, $contents);

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_the_original_is_kept_privately_under_a_generated_name_and_the_versions_are_queued(): void
    {
        $media = app(MediaLibrary::class)->store($this->image('IMG_0042 (final).png', 700, 500, alpha: true), ['ro' => 'Site-ul Dent Wolf', 'en' => ''], 'card');

        $this->assertSame(['image/png', 700, 500, true, 'card'], [$media->mime, $media->width, $media->height, $media->has_alpha, $media->preset]);
        $this->assertSame(MediaStatus::Pending, $media->status);
        $this->assertSame(['ro' => 'Site-ul Dent Wolf'], $media->alt);
        // The descriptive public name comes from the alternative text, never from the uploaded file's name.
        $this->assertSame('site-ul-dent-wolf', $media->basename);
        $this->assertMatchesRegularExpression('#^media/originals/[A-Za-z0-9]{40}\.png$#', $media->original_path);
        Storage::disk('local')->assertExists($media->original_path);
        // Nothing public until the versions are made.
        $this->assertSame([], Storage::disk('public')->allFiles());

        Queue::assertPushed(GenerateMediaVariants::class, fn (GenerateMediaVariants $job): bool => $job->mediaId === $media->id);
    }

    public function test_processing_makes_avif_webp_and_a_fallback_at_each_width_up_to_the_original(): void
    {
        $library = app(MediaLibrary::class);
        $media = $library->process($library->store($this->image('bottle.png', 700, 500, alpha: true), ['ro' => 'Sticlă'], 'card'));

        $this->assertTrue($media->isReady());
        // The steps of the ladder below the original, then the original's own width.
        $this->assertSame([160, 320, 480, 640, 700], array_column($media->variantsOf('webp'), 'width'));
        $this->assertSame(['avif', 'png', 'webp'], collect($media->variants)->pluck('format')->unique()->sort()->values()->all());
        $this->assertSame(457, $media->variantsOf('avif')[3]['height']);

        foreach ($media->variants as $variant) {
            Storage::disk('public')->assertExists($variant['path']);
            $this->assertMatchesRegularExpression('#^media/'.$media->id.'/sticla-\d+-[a-f0-9]{8}\.(avif|webp|png)$#', $variant['path']);
        }

        // Transparency survives; the files really are what their names say.
        $png = Storage::disk('public')->path($media->variantsOf('png')[0]['path']);
        $this->assertSame('image/png', mime_content_type($png));
        $this->assertSame(127, (imagecolorat(imagecreatefrompng($png), 0, 0) >> 24) & 0x7F);
        $this->assertSame('image/avif', mime_content_type(Storage::disk('public')->path($media->variantsOf('avif')[0]['path'])));

        $this->assertStringContainsString('-320-', $media->srcset('avif'));
        $this->assertStringEndsWith(' 700w', $media->srcset('webp'));
        $this->assertStringContainsString('-480-', (string) $media->fallbackUrl(400));
    }

    public function test_a_photograph_falls_back_to_jpeg_and_a_preset_limits_its_width(): void
    {
        config(['media.presets.logo.max_width' => 320]);
        $library = app(MediaLibrary::class);

        $media = $library->process($library->store($this->image('medal.jpg', 1000, 1000), ['ro' => 'Logo'], 'logo'));

        $this->assertFalse($media->has_alpha);
        $this->assertSame([160, 320], array_column($media->variantsOf('jpeg'), 'width'));
        $this->assertSame('image/jpeg', mime_content_type(Storage::disk('public')->path($media->variantsOf('jpeg')[0]['path'])));
    }

    public function test_only_real_jpeg_png_or_webp_images_get_in(): void
    {
        $library = app(MediaLibrary::class);

        $refused = [
            'an SVG' => $this->fake('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            'an SVG named .png' => $this->fake('logo.png', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            'a script named .jpg' => $this->fake('photo.jpg', '<?php echo "hello";'),
            'a GIF' => $this->fake('anim.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')),
            'a broken PNG' => $this->fake('broken.png', "\x89PNG\r\n\x1a\n".str_repeat('x', 200)),
        ];

        foreach ($refused as $what => $file) {
            try {
                $library->store($file, ['ro' => 'Ceva']);
                $this->fail("$what was accepted.");
            } catch (InvalidImage) {
                $this->addToAssertionCount(1);
            }
        }

        config(['media.max_upload_kb' => 1]);
        $this->expectException(InvalidImage::class);
        $library->store($this->image('big.jpg', 900, 900), ['ro' => 'Prea mare']);
    }

    public function test_nothing_is_stored_for_a_refused_file(): void
    {
        try {
            app(MediaLibrary::class)->store($this->fake('photo.jpg', '<?php echo "hello";'), ['ro' => 'Ceva']);
        } catch (InvalidImage) {
            // expected
        }

        $this->assertSame(0, Media::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        Queue::assertNothingPushed();
    }

    public function test_an_image_in_use_is_not_deleted_and_an_unused_one_goes_with_its_files(): void
    {
        $library = app(MediaLibrary::class);
        $media = $library->process($library->store($this->image('bottle.png', 400, 300), ['ro' => 'Sticlă']));
        $case = CaseStudy::factory()->create(['client' => 'Dent Wolf', 'card_image_id' => $media->id]);

        $this->assertSame(['the case Dent Wolf'], $library->usages($media));
        $this->assertFalse($library->delete($media));
        $this->assertNotNull($media->fresh());

        $case->update(['card_image_id' => null]);

        $this->assertTrue($library->delete($media));
        $this->assertNull($media->fresh());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
