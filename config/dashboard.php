<?php

use App\Admin\Navigation\UnreadMessagesBadge;
use App\Admin\Search\AccountSearch;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\PreventIndexing;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\Authorize;

/*
|--------------------------------------------------------------------------
| Dashboard framework configuration
|--------------------------------------------------------------------------
|
| Everything a project changes to make the dashboard its own lives here:
| branding, theme defaults, feature switches, navigation and status
| vocabulary. Command palette actions (step 5.7) are added when the
| palette exists.
|
*/

// Panoul pe subdomeniul lui (ADMIN_DOMAIN, de ex. admin.booster.md): adresele încep de la rădăcină.
// Altfel stă sub prefixul ADMIN_PATH de pe domeniul site-ului (App\Dashboard\Support\AdminArea).
$domain = trim((string) env('ADMIN_DOMAIN', '')) ?: null;
$admin = $domain !== null ? '' : (trim((string) env('ADMIN_PATH', 'admin'), '/') ?: 'admin');
$at = static fn (string $path): string => '/'.ltrim(($admin === '' ? '' : "$admin/").$path, '/');

// Un tip de conținut din admin (app/Admin/Resources): lista lui, curentă și pe paginile de adăugare / editare.
$resource = static fn (string $key, string $label, string $icon, string $can): array => [
    'label' => $label, 'route' => ['resources.index', ['resource' => $key]], 'icon' => $icon,
    'description' => "admin.resources.$key.description", 'can' => $can, 'key' => "resources.$key",
    'active' => [$at("content/$key"), $at("content/$key/*")],
];

return [

    /*
    | Prefixul sub care răspunde panoul de administrare (ADMIN_PATH în .env):
    | „admin” → /admin/login, /admin/dashboard. Fără bare la capete.
    */
    'path' => $admin,

    /*
    | Subdomeniul panoului (ADMIN_DOMAIN în .env), de ex. „admin.booster.md”: panoul răspunde acolo
    | de la rădăcină; pe site, /admin/… dă 404. Gol = panoul sub prefixul de mai sus.
    */
    'domain' => $domain,

    /*
    | Brand shown in the sidebar, the auth screens and the browser tab.
    | Images are paths relative to public/ or full URLs (null = the monogram).
    */
    // Logoul site-ului, portocaliu pe ambele teme; în locurile strâmte (meniul strâns), pictograma site-ului.
    'brand' => [
        'name' => env('DASHBOARD_NAME', env('APP_NAME', 'Dashboard')),
        'logo' => env('DASHBOARD_LOGO', 'images/logo.svg'),
        'logo_dark' => env('DASHBOARD_LOGO_DARK', 'images/logo.svg'),
        'favicon' => env('DASHBOARD_FAVICON', 'favicon.ico'),
        // A square mark for tight spots (the collapsed sidebar); null = the monogram.
        'mark' => env('DASHBOARD_MARK', 'favicon.svg'),
    ],

    /*
    | Theme defaults. Users can override them live from Settings › Appearance.
    | The primary colour is derived from a single OKLCH hue (0–360).
    */
    'theme' => [
        'mode' => env('DASHBOARD_THEME_MODE', 'system'), // system | light | dark
        'brand_hue' => (int) env('DASHBOARD_BRAND_HUE', 262),
        'radius' => (int) env('DASHBOARD_RADIUS', 8), // px — base of the radius scale
        'density' => env('DASHBOARD_DENSITY', 'comfortable'), // comfortable | compact
        'motion' => env('DASHBOARD_MOTION', 'system'), // system (follow the OS) | reduce
        'font_size' => env('DASHBOARD_FONT_SIZE', 'md'), // sm | md (the browser's) | lg

        // Accent presets offered in the appearance settings (name → hue).
        'presets' => [
            'blue' => 262,
            'violet' => 295,
            'pink' => 350,
            'red' => 25,
            'orange' => 50,
            'amber' => 80,
            'green' => 150,
            'teal' => 195,
        ],
    ],

    /*
    | Optional parts of the shell. Navigation items can also depend on these
    | flags through their `feature` key.
    */
    'features' => [
        'command_palette' => true,
        'notifications' => true,
        'spa_navigation' => (bool) env('DASHBOARD_SPA_NAVIGATION', true), // wire:navigate between pages
    ],

    /*
    | Navigation — the one list the sidebar, breadcrumbs, page header and
    | command palette read (App\Dashboard\Navigation\NavigationRegistry).
    | Labels, descriptions and keywords may be translation keys
    | (lang/{locale}/menu.php). Groups take label, key, can, feature, items.
    |
    | Item keys:
    |   label        text or translation key (required)
    |   route | url  'users.index' · ['reports.show', ['report' => 'sales']] · '/help' · 'https://…'
    |   icon         a name from resources/svg/icons
    |   description  for the page header and the command palette
    |   active       route / URL patterns that make it current
    |                (default: users.index → users.*, settings → settings.*)
    |   children     nested items
    |   badge        3 · ['value' => 'New', 'tone' => 'primary', 'label' => …] · an invokable
    |                class returning either (no closures: the config must stay cacheable)
    |   can          'ability' or ['ability', Model::class] — checked with the Gate
    |   feature      a key of 'features' above that must be on
    |   hidden       not in menus; still in breadcrumbs and the command palette
    |   soon         shown but not linked — automatic while the route does not exist
    |   disabled · external (opens a new tab) · home (the first breadcrumb) · keywords · key
    */
    'navigation' => [
        [
            'items' => [
                ['label' => 'menu.dashboard', 'route' => 'dashboard', 'icon' => 'dashboard', 'home' => true, 'description' => 'menu.dashboard_description'],
            ],
        ],
        [
            'label' => 'admin.menu.groups.catalogue',
            'items' => [
                $resource('services', 'admin.menu.services', 'layers', 'content.view'),
                $resource('cases', 'admin.menu.cases', 'star', 'content.view'),
                $resource('clients', 'admin.menu.clients', 'users', 'content.view'),
            ],
        ],
        [
            'label' => 'admin.menu.groups.editorial',
            'items' => [
                $resource('articles', 'admin.menu.articles', 'file-text', 'content.view'),
                $resource('article-categories', 'admin.menu.article_categories', 'tag', 'content.view'),
                $resource('pages', 'admin.menu.pages', 'layout', 'content.view'),
                $resource('media', 'admin.menu.media', 'image', 'media.view'),
                ['label' => 'admin.menu.inbox', 'route' => 'messages', 'icon' => 'inbox', 'description' => 'admin.inbox.description',
                    'can' => 'messages.view', 'badge' => UnreadMessagesBadge::class],
            ],
        ],
        [
            'label' => 'menu.groups.manage',
            'items' => [
                [
                    'label' => 'menu.users', 'route' => 'users.index', 'icon' => 'users', 'description' => 'menu.users_description',
                    'can' => ['viewAny', User::class], 'keywords' => ['menu.users_keywords'],
                    'children' => [
                        ['label' => 'menu.invite_user', 'route' => 'users.create', 'icon' => 'user-plus', 'hidden' => true],
                    ],
                ],
                $resource('redirects', 'admin.menu.redirects', 'link', 'seo.view'),
                ['label' => 'admin.menu.seo_audit', 'route' => 'seo.audit', 'icon' => 'search', 'can' => 'seo.view'],
                ['label' => 'admin.menu.bot_visits', 'route' => 'seo.bots', 'icon' => 'trending-up', 'can' => 'seo.view'],
                ['label' => 'admin.menu.seo_settings', 'route' => 'seo.settings', 'icon' => 'globe', 'can' => 'seo.view', 'description' => 'admin.seo.settings.description'],
            ],
        ],
        [
            'label' => 'menu.groups.workspace',
            'items' => [
                [
                    'label' => 'menu.settings', 'route' => 'settings', 'icon' => 'settings', 'description' => 'menu.settings_description',
                    'children' => [
                        ['label' => 'admin.menu.site_settings', 'route' => 'settings.site', 'icon' => 'globe', 'can' => 'settings.manage', 'description' => 'admin.settings.description'],
                        ['label' => 'menu.settings_appearance', 'route' => 'settings.appearance', 'icon' => 'sun', 'description' => 'menu.settings_appearance_description'],
                    ],
                ],
                ['label' => 'menu.profile', 'route' => 'profile', 'icon' => 'user-circle', 'hidden' => true],
            ],
        ],
    ],

    /*
    | Command palette (⌘K / Ctrl K, "/", the header's search). Pages come
    | from the navigation above; these add actions and server search.
    |
    | actions  label, icon, keywords, shortcut (keys shown: "["), can, feature, and what it does:
    |            route · url     go there (a route that does not exist yet hides it)
    |            run             theme:toggle · theme:light · theme:dark · theme:system ·
    |                            sidebar:toggle — or any name: a `dashboard:command` window
    |                            event carries it ({ command }) for your own script
    | search   SearchProvider classes (App\Dashboard\Search), one group each
    | recent   how many recently opened entries to offer (kept in the browser; 0 = none)
    */
    'command_palette' => [
        'actions' => [
            ['label' => 'admin.resources.services.create', 'icon' => 'plus', 'route' => ['resources.create', ['resource' => 'services']], 'can' => 'content.manage'],
            ['label' => 'admin.resources.cases.create', 'icon' => 'plus', 'route' => ['resources.create', ['resource' => 'cases']], 'can' => 'content.manage'],
            ['label' => 'admin.resources.articles.create', 'icon' => 'plus', 'route' => ['resources.create', ['resource' => 'articles']], 'can' => 'content.manage'],
            ['label' => 'menu.invite_user', 'icon' => 'user-plus', 'route' => 'users.create', 'keywords' => ['menu.users_keywords'], 'can' => ['create', User::class]],
            ['label' => 'dashboard.palette.toggle_theme', 'icon' => 'moon', 'run' => 'theme:toggle', 'keywords' => ['dashboard.palette.theme_keywords']],
            ['label' => 'dashboard.palette.toggle_sidebar', 'icon' => 'sidebar', 'run' => 'sidebar:toggle', 'shortcut' => '['],
        ],
        // Căutarea din paletă: conturile, pentru cine le poate administra.
        'search' => [AccountSearch::class],
        'recent' => 5,
    ],

    /*
    | Icon aliases: semantic names components can rely on, mapped to files in
    | resources/svg/icons (see SOURCE.md). Swap a mapping to restyle every use.
    |
    | icon_sprite: draw every <x-ui.icon> as a <use> into one cached sprite
    | file instead of repeating its SVG — much lighter HTML on pages with many
    | icons, for one extra request (cached) before the first icon paints.
    | Routes can opt in alone with the UseIconSprite middleware (/components).
    */
    'icon_sprite' => (bool) env('DASHBOARD_ICON_SPRITE', false),

    'icons' => [
        'close' => 'x',
        'add' => 'plus',
        'delete' => 'trash',
        'success' => 'check-circle',
        'warning' => 'alert-triangle',
        'danger' => 'alert-circle',
        'notifications' => 'bell',
        'logout' => 'log-out',
    ],

    /*
    | Status vocabulary shared by badges, table cells and status rings.
    | Labels come from lang/{locale}/dashboard.php → statuses.{key}.
    | Tones: neutral | primary | success | warning | danger | info.
    | ring: the state of the status ring (pending | running | done | failed |
    | cancelled) when the tone alone does not say it.
    */
    'statuses' => [
        'active' => ['tone' => 'success'],
        'inactive' => ['tone' => 'neutral'],
        'pending' => ['tone' => 'warning'],
        'invited' => ['tone' => 'info'],
        'suspended' => ['tone' => 'danger'],
        'queued' => ['tone' => 'neutral', 'ring' => 'pending'],
        'running' => ['tone' => 'info', 'ring' => 'running'],
        'completed' => ['tone' => 'success', 'ring' => 'done'],
        'failed' => ['tone' => 'danger', 'ring' => 'failed'],
        'cancelled' => ['tone' => 'neutral', 'ring' => 'cancelled'],
        'success' => ['tone' => 'success'],
        'warning' => ['tone' => 'warning'],
        'danger' => ['tone' => 'danger'],
        'draft' => ['tone' => 'neutral'],
        'scheduled' => ['tone' => 'info', 'ring' => 'pending'],
        'published' => ['tone' => 'primary'],
        'archived' => ['tone' => 'neutral'],
    ],

    /*
    | Languages of the interface (code → name in its own language), offered
    | by the language switcher; lang/{code}/*.php holds the texts. The first
    | one is used when config('app.locale') is not among them.
    | Times are shown in the browser's time zone (sent in a cookie), or in
    | display_timezone until the browser has said; they stay stored in
    | config('app.timezone').
    */
    'locales' => [
        'en' => 'English',
        'ro' => 'Română',
        'ru' => 'Русский',
    ],

    'display_timezone' => env('DASHBOARD_TIMEZONE', 'Europe/Chisinau'),

    /*
    | Languages of the content people write (names, descriptions, articles)
    | in <x-forms.translatable> — separate from the languages of the
    | interface. The first one is the main language: the one required and
    | copied from. Names are written in their own language.
    */
    'content_locales' => [
        'ro' => 'Română',
        'en' => 'English',
    ],

    /*
    | Demo mode: the dashboard works without authentication, as the user
    | below, and every permission check passes. Turn it off once real
    | authentication is wired in.
    */
    'demo' => [
        // Oprit: adminul cere autentificare reală (App\Livewire\Auth) și drepturi pe roluri.
        'enabled' => (bool) env('DASHBOARD_DEMO', false),
        'user' => [
            'name' => 'Alex Morgan',
            'email' => 'alex@example.com',
            'role' => 'Administrator',
            'avatar' => null,
        ],
    ],

    /*
    | Middleware applied to every dashboard route, and middleware Livewire
    | re-applies on each component update (e.g. \Illuminate\Auth\Middleware\
    | Authenticate::class) so actions cannot bypass route protection.
    */
    'middleware' => ['web'],
    'livewire_persistent_middleware' => [
        Authenticate::class,
        Authorize::class,
        EnsureAccountIsActive::class,
        PreventIndexing::class,
    ],

];
