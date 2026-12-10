<?php

namespace Tests\Feature;

use App\Dashboard\Navigation\NavigationItem;
use App\Dashboard\Navigation\NavigationRegistry;
use App\Models\User;
use Illuminate\Auth\Access\Gate as AccessGate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class NavigationRegistryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/t', fn () => '')->name('nav.home');
        Route::get('/t/users', fn () => '')->name('nav.users.index');
        Route::get('/t/users/create', fn () => '')->name('nav.users.create');
        Route::get('/t/users/{user}', fn () => '')->name('nav.users.show');
        Route::get('/t/reports', fn () => '')->name('nav.reports');
        Route::get('/t/reports/{report}', fn () => '')->name('nav.reports.show');
        Route::get('/t/help/{page?}', fn () => '')->name('nav.help');
        Route::getRoutes()->refreshNameLookups();
    }

    /** The registry as it is on a page of the app. */
    private function at(string $path, ?array $config = null): NavigationRegistry
    {
        $request = Request::create($path);
        try {
            $route = Route::getRoutes()->match($request);
            $request->setRouteResolver(fn () => $route);
        } catch (NotFoundHttpException) {
            // A page outside the app's routes.
        }

        return new NavigationRegistry($config ?? $this->config(), $request);
    }

    private function config(): array
    {
        return [
            ['items' => [
                ['label' => 'Home', 'route' => 'nav.home', 'icon' => 'dashboard', 'home' => true],
            ]],
            ['label' => 'Manage', 'items' => [
                ['label' => 'Users', 'route' => 'nav.users.index', 'icon' => 'users', 'children' => [
                    ['label' => 'Invite', 'route' => 'nav.users.create', 'hidden' => true],
                ]],
                ['label' => 'Reports', 'route' => 'nav.reports', 'children' => [
                    ['label' => 'Sales', 'route' => ['nav.reports.show', ['report' => 'sales']]],
                    ['label' => 'Traffic', 'route' => ['nav.reports.show', ['report' => 'traffic']]],
                ]],
                ['label' => 'Billing', 'route' => 'nav.billing'],
                ['label' => 'Help', 'url' => '/t/help'],
                ['label' => 'Status page', 'url' => 'https://status.example.com', 'external' => true],
            ]],
        ];
    }

    private function keys(array $items): array
    {
        return array_map(fn (NavigationItem $item) => $item->key, $items);
    }

    public function test_the_page_itself_is_current_and_the_items_above_it_open(): void
    {
        $nav = $this->at('/t/users/create');

        $this->assertSame('nav.users.create', $nav->current()->key);
        $this->assertTrue($nav->current()->exact);
        $this->assertSame('page', $nav->current()->ariaCurrent());
        $this->assertSame(['nav.users.index', 'nav.users.create'], $this->keys($nav->trail()));
        $this->assertTrue($nav->find('nav.users.index')->open);
        $this->assertFalse($nav->find('nav.users.index')->current);
        $this->assertTrue($nav->groups()[1]->isOpen());
        $this->assertFalse($nav->groups()[0]->isOpen());

        $this->assertSame([
            ['label' => 'Home', 'href' => url('/t')],
            ['label' => 'Users', 'href' => url('/t/users')],
            ['label' => 'Invite', 'href' => url('/t/users/create')],
        ], $nav->breadcrumbs());
    }

    public function test_a_page_below_an_item_makes_it_current_without_being_it(): void
    {
        $nav = $this->at('/t/users/42');

        $this->assertSame('nav.users.index', $nav->current()->key);
        $this->assertFalse($nav->current()->exact);
        $this->assertSame('true', $nav->current()->ariaCurrent());
        $this->assertSame(
            ['Home', 'Users', 'Ana Popescu', 'Edit'],
            array_column($nav->breadcrumbs(['Ana Popescu', 'Edit' => '/t/users/42/edit']), 'label'),
        );
        $this->assertNull($nav->breadcrumbs(['Ana Popescu'])[2]['href']);
    }

    public function test_the_most_specific_match_wins(): void
    {
        $nav = $this->at('/t/reports/traffic');

        $this->assertSame('nav.reports.show-traffic', $nav->current()->key);
        $this->assertFalse($nav->find('nav.reports.show-sales')->current);
        $this->assertTrue($nav->find('nav.reports')->open);

        // The home page is only current on itself, not on every page.
        $this->assertSame('nav.home', $this->at('/t')->current()->key);
        $this->assertNull($this->at('/t/unknown-page-'.uniqid(), [])->current());
    }

    public function test_url_items_match_below_their_path_and_external_links_never_do(): void
    {
        $nav = $this->at('/t/help/getting-started');

        $this->assertSame('t-help', $nav->current()->key);
        $this->assertFalse($nav->find('status-example-com')->current);
        $this->assertTrue($nav->find('status-example-com')->external);
    }

    public function test_missing_routes_show_as_soon_instead_of_breaking(): void
    {
        $billing = $this->at('/t')->find('nav.billing');

        $this->assertTrue($billing->soon);
        $this->assertNull($billing->href);
        $this->assertFalse($billing->isLink());
        $this->assertNotContains('nav.billing', $this->keys($this->at('/t')->links()));
    }

    public function test_hidden_items_stay_out_of_menus_only(): void
    {
        $nav = $this->at('/t');
        $users = $nav->find('nav.users.index');

        $this->assertSame([], $users->visibleChildren());
        $this->assertTrue($users->hasChildren());
        $this->assertContains('nav.users.create', $this->keys($nav->links()));
        $this->assertSame(['nav.users.index', 'nav.reports', 'nav.billing', 't-help', 'status-example-com'], $this->keys($nav->menu()[1]->items));
    }

    public function test_permissions_and_features_remove_items_and_emptied_parents(): void
    {
        $gate = new AccessGate($this->app, fn () => null);
        $gate->define('see-users', fn (?User $user) => false);
        $gate->define('see-sales', fn (?User $user) => false);
        Gate::swap($gate);
        config(['dashboard.features.billing' => false]);

        $nav = $this->at('/t', [
            ['items' => [
                ['label' => 'Users', 'route' => 'nav.users.index', 'can' => 'see-users'],
                ['label' => 'Billing', 'route' => 'nav.billing', 'feature' => 'billing'],
                ['label' => 'Sales', 'children' => [
                    ['label' => 'Sales report', 'route' => ['nav.reports.show', ['report' => 'sales']], 'can' => 'see-sales'],
                ]],
                ['label' => 'Reports', 'route' => 'nav.reports', 'children' => [
                    ['label' => 'Sales report', 'route' => ['nav.reports.show', ['report' => 'sales']], 'can' => 'see-sales'],
                ]],
            ]],
            ['label' => 'Admin', 'can' => 'see-users', 'items' => [
                ['label' => 'Audit log', 'url' => '/t/audit'],
            ]],
        ]);

        $this->assertSame(['nav.reports'], $this->keys($nav->items()));
        $this->assertCount(1, $nav->groups());
    }

    public function test_labels_descriptions_and_keywords_are_translated(): void
    {
        app()->setLocale('ro');

        $users = $this->at('/', config('dashboard.navigation'))->find('users.index');

        $this->assertSame('Utilizatori', $users->label);
        $this->assertSame('Persoanele cu acces la spațiul de lucru.', $users->description);
        $this->assertSame(['oameni', 'echipă', 'membri', 'conturi'], $users->keywords);
        $this->assertSame('Administrare', $users->group);
    }

    public function test_the_registry_is_shared_for_the_request(): void
    {
        $this->assertSame(app(NavigationRegistry::class), app(NavigationRegistry::class));
    }
}
