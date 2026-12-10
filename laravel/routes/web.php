<?php

declare(strict_types=1);

use App\Http\Controllers\Site\ArticlesController;
use App\Http\Controllers\Site\CasesController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\ServicesController;
use App\Http\Middleware\SetSiteLocale;
use App\Http\Middleware\VisualEditMode;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Site-ul public
|--------------------------------------------------------------------------
|
| Fiecare limbă are prefixul ei (/ro/…, /en/…) și segmentele ei de adresă
| (config/site.php): /ro/servicii/publicitate-platita, /ro/studii-de-caz/dent-wolf.
| Rutele se numesc site.{limbă}.{pagină}. Rădăcina trimite la limba
| implicită. Panoul de administrare are rutele lui: routes/admin.php.
|
*/

Route::redirect('/', '/'.Locales::default(), 301)->name('home');

foreach (Locales::all() as $locale) {
    $segment = config("site.segments.$locale");

    Route::prefix($locale)
        ->name("site.$locale.")
        ->middleware([SetSiteLocale::class.':'.$locale, VisualEditMode::class])
        ->group(function () use ($segment): void {
            Route::get('/', HomeController::class)->name('home');

            Route::get($segment['services'], [ServicesController::class, 'index'])->name('services');
            Route::get($segment['services'].'/{service}', [ServicesController::class, 'show'])->name('service');

            Route::get($segment['cases'], [CasesController::class, 'index'])->name('cases');
            Route::get($segment['cases'].'/{case}', [CasesController::class, 'show'])->name('case');

            Route::get($segment['articles'], [ArticlesController::class, 'index'])->name('articles');
            Route::get($segment['articles'].'/{article}', [ArticlesController::class, 'show'])->name('article');

            // Formularele (contact și cel scurt de pe paginile de serviciu) ajung aici.
            Route::post('mesaj', ContactController::class)->middleware('throttle:contact')->name('contact.send');

            // Contact și paginile de text, după slug-ul lor din admin.
            Route::get('{page}', PageController::class)->name('page');
        });
}
