<?php

use App\Dashboard\Support\AdminArea;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\LogBotVisits;
use App\Http\Middleware\PreventIndexing;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ServeMarkdown;
use App\Site\NotFound;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            $panel = AdminArea::domain();
            // Cu panoul pe subdomeniu, site-ul răspunde doar pe domeniul lui (cel din APP_URL).
            $site = $panel !== null ? parse_url((string) config('app.url'), PHP_URL_HOST) : null;
            $onSite = static fn () => $site !== null ? Route::domain($site) : Route::middleware([]);

            // Panoul de administrare, niciodată indexat: pe subdomeniul din ADMIN_DOMAIN sau sub prefixul
            // din ADMIN_PATH. Se încarcă primul, ca pe subdomeniu adresele lui („/”) să câștige.
            $admin = Route::middleware(['web', PreventIndexing::class]);
            $panel !== null
                ? $admin->domain($panel)->group(base_path('routes/admin.php'))
                : $admin->prefix(config('dashboard.path'))->group(base_path('routes/admin.php'));

            if ($panel !== null) {
                // Editarea pe pagină salvează pe domeniul paginii editate (aceeași origine, aceeași sesiune).
                $onSite()->middleware(['web', PreventIndexing::class, 'auth', 'account.active'])
                    ->prefix('_admin/visual-edit')
                    ->group(base_path('routes/admin/visual-edit.php'));

                // Vechile adrese /admin/… de pe site nu duc nicăieri (404): adresa panoului nu se ghicește de pe site.
            }

            // Site-ul public.
            $onSite()->middleware('web')->group(base_path('routes/web.php'));

            // robots.txt, sitemap-urile, llms.txt: citite de roboți, fără sesiune și fără cookie-uri.
            $onSite()->group(base_path('routes/files.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'account.active' => EnsureAccountIsActive::class,
        ]);

        // Versiunea Markdown a paginilor publice (…/pagina.md) se hotărăște înainte de potrivirea rutei.
        $middleware->prepend(ServeMarkdown::class);

        // Antetele de securitate (CSP cu nonce, HSTS, nosniff…) pe orice răspuns.
        $middleware->append(SecurityHeaders::class);

        // Vizitele crawlerelor urmărite se notează după ce răspunsul a plecat.
        $middleware->append(LogBotVisits::class);

        // Antetul noindex acoperă și răspunsurile date de verificarea autentificării
        // (redirectul spre login), deci rulează înaintea ei.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: PreventIndexing::class);

        // Cine nu este autentificat ajunge la pagina de login a adminului; cine este, în admin.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // O adresă inexistentă de pe site-ul public primește pagina 404 a site-ului, nu pe cea a adminului.
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => NotFound::response($request));
    })->create();
