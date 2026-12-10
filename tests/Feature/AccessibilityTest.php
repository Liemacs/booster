<?php

namespace Tests\Feature;

use App\Dashboard\I18n\Localization;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AccessibilityTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade, $data));
    }

    public function test_the_confirmation_dialog_role_sits_on_a_wrapper_not_on_the_form(): void
    {
        $this->withoutVite();
        $html = preg_replace('/\s+/', ' ', $this->get('/admin/dashboard')->getContent());

        // A <form> may not be an alertdialog (ARIA in HTML).
        $this->assertMatchesRegularExpression('/<div x-show="\$store.confirm.open" x-trap.inert.noscroll.noreturn="trapped" role="alertdialog" aria-modal="true"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<form[^>]*role="alertdialog"/', $html);
    }

    public function test_a_busy_button_keeps_its_name(): void
    {
        // Transparent, not invisible: visibility: hidden would take the label out of the accessibility tree.
        $html = $this->render('<x-ui.button :loading="true">Save</x-ui.button>');

        $this->assertStringContainsString('aria-busy="true"', $html);
        $this->assertStringContainsString('opacity-0', $html);
        $this->assertStringNotContainsString('invisible', $html);
    }

    public function test_repeated_landmarks_can_be_told_apart(): void
    {
        $paginator = new LengthAwarePaginator(range(1, 10), 30, 10, 1);

        $this->assertStringContainsString('<nav aria-label="Pagination"', $this->render('<x-navigation.pagination :paginator="$p" />', ['p' => $paginator]));
        $this->assertStringContainsString('<nav aria-label="Invoice pages"', $this->render('<x-navigation.pagination :paginator="$p" label="Invoice pages" />', ['p' => $paginator]));
        $this->assertStringContainsString('role="region" aria-label="Unsaved draft"', $this->render('<x-ui.save-bar label="Unsaved draft" />'));
    }

    public function test_language_names_are_read_in_their_own_language(): void
    {
        $this->withoutVite();

        $this->assertSame(['label' => 'Română', 'lang' => 'ro'], Localization::options()['ro']);
        // The sign-in page's switcher.
        auth()->logout(); // the sign-in page is for guests
        $this->assertMatchesRegularExpression('/role="option"[^>]*lang="ru"/', $this->get('/admin/login')->getContent());
    }
}
