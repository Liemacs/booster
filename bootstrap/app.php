<?php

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
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Panoul de administrare, sub prefixul din ADMIN_PATH, niciodată indexat.
            Route::middleware(['web', PreventIndexing::class])
                ->prefix(config('dashboard.path'))
                ->group(base_path('routes/admin.php'));

            // robots.txt, sitemap-urile, llms.txt: citite de roboți, fără sesiune și fără cookie-uri.
            Route::group([], base_path('routes/files.php'));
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
