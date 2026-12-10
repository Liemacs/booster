<?php

namespace App\Dashboard;

use App\Dashboard\Http\Middleware\SetLocale;
use App\Dashboard\I18n\Localization;
use App\Dashboard\Navigation\NavigationRegistry;
use App\Dashboard\Navigation\Sidebar;
use App\Dashboard\Notifications\EmptyNotificationFeed;
use App\Dashboard\Notifications\NotificationFeed;
use App\Dashboard\Notifications\NotificationsMenu;
use App\Dashboard\Search\CommandPalette;
use App\Dashboard\Support\CurrentUser;
use App\Dashboard\Support\IconSprite;
use App\Dashboard\Support\UseIconSprite;
use App\Dashboard\Theme\ThemeState;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class DashboardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Resolved once per request, after the session (and auth) is available.
        $this->app->scoped(CurrentUser::class, fn () => CurrentUser::resolve());
        $this->app->scoped(ThemeState::class, fn ($app) => ThemeState::fromRequest($app['request']));
        $this->app->scoped(Localization::class, fn ($app) => Localization::fromRequest($app['request']));
        $this->app->scoped(NavigationRegistry::class, fn ($app) => NavigationRegistry::fromConfig($app['request']));
        // Nothing to show until the app (or demo mode) binds its own feed.
        $this->app->bindIf(NotificationFeed::class, EmptyNotificationFeed::class);
    }

    public function boot(): void
    {
        // The theme and sidebar cookies are written by JavaScript, so they stay plain text.
        EncryptCookies::except([ThemeState::COOKIE, Sidebar::COOKIE, Localization::LOCALE_COOKIE, Localization::TIMEZONE_COOKIE]);

        // The interface speaks the user's language (Livewire updates run in `web` too).
        $this->app['router']->pushMiddlewareToGroup('web', SetLocale::class);

        // Every icon of a weight in one cached SVG file, for lists of icons (the
        // icon picker) and pages in sprite mode. No middleware group: no session
        // or cookies for a static asset.
        if (! $this->app->routesAreCached()) {
            Route::get('dashboard/icons.svg', IconSprite::class)->name('dashboard.icons');
            Route::get('dashboard/icons-solid.svg', IconSprite::class)->defaults('variant', 'solid')->name('dashboard.icons.solid');
        }

        // The shell (layouts + navigation components) knows who is signed in
        // and which appearance to render.
        // Livewire full-page components render the layout as `layouts::app`.
        View::composer(['layouts.*', 'layouts::*', 'components.navigation.*'], function ($view) {
            $view->with([
                'currentUser' => $this->app->make(CurrentUser::class),
                'theme' => $this->app->make(ThemeState::class),
            ]);
        });

        Livewire::component('dashboard.notifications-menu', NotificationsMenu::class);
        Livewire::component('dashboard.command-palette', CommandPalette::class);

        // Re-apply route protection on every Livewire update request, and the
        // sprite mode of the page a component lives on.
        Livewire::addPersistentMiddleware([
            UseIconSprite::class,
            ...config('dashboard.livewire_persistent_middleware', []),
        ]);
    }
}
