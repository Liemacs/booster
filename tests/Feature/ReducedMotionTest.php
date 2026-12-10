<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ReducedMotionTest extends TestCase
{
    /** The rules for the OS setting and for the user's preference, which must say the same thing. */
    private function reduceBlocks(): array
    {
        $css = File::get(resource_path('css/motion.css'));
        $media = substr($css, strpos($css, '@media (prefers-reduced-motion: reduce) {'));
        $user = substr($css, strpos($css, ":root[data-motion='reduce'] {"));

        return [$media, $user];
    }

    public function test_only_opacity_and_colours_keep_their_transitions(): void
    {
        foreach ($this->reduceBlocks() as $block) {
            preg_match('/transition-property: ([^;]+) !important;/', $block, $match);
            $properties = array_map('trim', explode(',', $match[1]));

            $this->assertContains('opacity', $properties);
            $this->assertContains('background-color', $properties);
            foreach (['transform', 'translate', 'scale', 'rotate', 'filter', 'all', 'width', 'height'] as $moving) {
                $this->assertNotContains($moving, $properties);
            }
            // The old rule stopped fades too.
            $this->assertStringNotContainsString('transition-duration: 0.01ms', $block);
        }
    }

    public function test_keyframe_entrances_become_fades_and_loops_a_pulse(): void
    {
        foreach ($this->reduceBlocks() as $block) {
            $this->assertStringContainsString('--animate-pop-in: fade-in', $block);
            $this->assertStringContainsString('--animate-rise-in: fade-in', $block);
            $this->assertStringContainsString('--animate-shake: none', $block);
            $this->assertStringContainsString('--animate-shimmer: pulse-soft', $block);
            $this->assertStringContainsString('--animate-indeterminate: pulse-soft', $block);
        }

        $micro = File::get(resource_path('css/components/micro.css'));
        $this->assertSame(2, substr_count($micro, 'animation-name: process-fade-pulse;'));
        $this->assertSame(2, substr_count($micro, 'animation-name: process-fade-in;'));
    }

    public function test_sliding_panels_fade_in_place(): void
    {
        $drawer = Blade::render('<x-overlays.drawer name="probe" title="Probe">Body</x-overlays.drawer>');

        $this->assertStringContainsString('x-transition:enter-start="translate-x-[calc(100%+1rem)] motion-reduce:opacity-0"', $drawer);
        $this->assertStringContainsString(":root[data-motion='reduce'] .app-sidebar:not([data-drawer-open])", File::get(resource_path('css/components/shell.css')));
    }

    public function test_scripts_do_not_scroll_smoothly_under_reduced_motion(): void
    {
        $smooth = 0;
        foreach (File::allFiles(resource_path('js')) as $file) {
            // Every 'smooth' is the reduced-motion choice between the two.
            $all = substr_count($file->getContents(), "'smooth'");
            $chosen = substr_count($file->getContents(), "prefersReducedMotion() ? 'auto' : 'smooth'");
            $this->assertSame($all, $chosen, $file->getRelativePathname());
            $smooth += $all;
        }

        $this->assertGreaterThanOrEqual(2, $smooth, 'The scroll spy and the pagination scroll smoothly otherwise.');
    }
}
