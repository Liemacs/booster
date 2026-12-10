<?php

namespace Tests\Feature;

use App\Dashboard\Support\PageWindow;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade, $data));
    }

    public function test_the_page_window_keeps_its_length_as_the_page_moves(): void
    {
        $this->assertSame([1, null, 4, 5, 6, null, 20], PageWindow::make(5, 20));
        $this->assertSame([1, 2, 3, 4, 5, null, 20], PageWindow::make(1, 20));
        $this->assertSame([1, null, 16, 17, 18, 19, 20], PageWindow::make(20, 20));
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], PageWindow::make(4, 7));
        $this->assertSame([1], PageWindow::make(9, 0));

        foreach (range(1, 30) as $page) {
            $this->assertCount(7, PageWindow::make($page, 30));
        }
    }

    public function test_tabs_render_the_selected_tab_before_alpine_starts(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-navigation.tabs label="Project" selected="tasks" :tabs="[
                'overview' => 'Overview',
                'tasks' => ['label' => 'Tasks', 'badge' => 12],
                'settings' => ['label' => 'Settings', 'dot' => 'warning', 'dot-label' => 'Needs attention'],
                'archive' => ['label' => 'Archive', 'disabled' => true],
            ]">
                <x-navigation.tab-panel name="overview">One</x-navigation.tab-panel>
                <x-navigation.tab-panel name="tasks">Two</x-navigation.tab-panel>
            </x-navigation.tabs>
        BLADE);

        $this->assertStringContainsString('x-data="tabs" x-modelable="selected" x-id="[\'tabs\']" data-selected="tasks"', $html);
        $this->assertStringContainsString('role="tablist" aria-label="Project"', $html);
        $this->assertMatchesRegularExpression('/<button data-tab="tasks"(?=[^>]*role="tab")(?=[^>]*x-bind="tab")(?=[^>]*aria-selected="true")(?=[^>]*tabindex="0")/', $html);
        $this->assertMatchesRegularExpression('/<button data-tab="overview"(?=[^>]*aria-selected="false")(?=[^>]*tabindex="-1")/', $html);
        $this->assertMatchesRegularExpression('/<button data-tab="archive"[^>]*disabled/', $html);
        $this->assertStringContainsString('12</span>', $html);
        $this->assertStringContainsString('<span class="sr-only">(Needs attention)</span>', $html);
        $this->assertMatchesRegularExpression('/role="tabpanel" data-panel="overview" x-bind="panel" tabindex="0" x-cloak/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-panel="tasks"[^>]*x-cloak/', $html);
    }

    public function test_link_tabs_are_a_navigation_with_the_current_page(): void
    {
        $html = $this->render('<x-navigation.tabs label="People" selected="roles" :tabs="[\'users\' => [\'label\' => \'Users\', \'href\' => \'/users\'], \'roles\' => [\'label\' => \'Roles\', \'href\' => \'/roles\']]" />');

        $this->assertStringContainsString('<nav aria-label="People"', $html);
        $this->assertStringContainsString('data-links', $html);
        preg_match('/<a data-tab="roles"[^>]*>/', $html, $roles);
        $this->assertStringContainsString('href="/roles"', $roles[0]);
        $this->assertStringContainsString('aria-current="page"', $roles[0]);
        $this->assertStringNotContainsString('role="tablist"', $html);
        $this->assertStringNotContainsString('role="tab"', $html);
    }

    public function test_breadcrumbs_fold_a_long_path_and_mark_the_current_page(): void
    {
        $html = $this->render('<x-navigation.breadcrumbs :items="$items" />', ['items' => [
            ['label' => 'Home', 'href' => '/'],
            ['label' => 'Projects', 'href' => '/projects'],
            ['label' => 'Northwind', 'href' => '/projects/1'],
            ['label' => 'Releases', 'href' => '/projects/1/releases'],
            ['label' => '2.4', 'href' => '/projects/1/releases/24'],
            ['label' => 'Notes'],
        ]]);

        $this->assertStringContainsString('<nav aria-label="Breadcrumb"', $html);
        $this->assertStringContainsString('<span aria-current="page" class="truncate font-medium text-foreground">Notes</span>', $html);
        $this->assertStringContainsString('aria-label="Show the whole path"', $html);
        $this->assertStringContainsString('href="/projects/1"', $html);
        $this->assertStringContainsString('Back to 2.4', $html);
        $this->assertSame('', trim($this->render('<x-navigation.breadcrumbs :items="[]" />')));
    }

    public function test_classic_pagination_links_keep_the_query_string(): void
    {
        $this->get('/admin/components?status=paid&page=5');
        $this->app['request']->query->replace(['status' => 'paid', 'page' => 5]);

        $html = $this->render('<x-navigation.pagination :paginator="$paginator" />', [
            'paginator' => new LengthAwarePaginator(range(1, 25), 250, 25, 5, ['path' => '/invoices']),
        ]);

        $this->assertStringContainsString('101–125 of 250', $html);
        $this->assertStringContainsString('<span aria-current="page"', $html);
        $this->assertStringContainsString('href="/invoices?status=paid&amp;page=6"', $html);
        $this->assertStringContainsString('rel="prev"', $html);
        $this->assertStringContainsString('Page 5 of 10', $html);
        $this->assertStringNotContainsString('wire:click', $html);

        $simple = $this->render('<x-navigation.pagination :paginator="$paginator" />', [
            'paginator' => new Paginator(range(1, 10), 10, 2, ['path' => '/feed']),
        ]);
        $this->assertStringContainsString('Page 2', $simple);
        $this->assertStringNotContainsString(' of ', $simple);
    }
}
