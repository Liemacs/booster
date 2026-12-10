<?php

declare(strict_types=1);

use App\Http\Controllers\Site\FilesController;
use App\Site\Sitemap;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Fișierele pentru motoarele de căutare și cele AI
|--------------------------------------------------------------------------
|
| robots.txt, sitemap-urile, manifestul, llms.txt și cheia IndexNow. Sunt
| citite de roboți, deci nu trec prin grupul „web”: fără sesiune, fără
| cookie-uri, fără limită de cereri.
|
*/

Route::get('robots.txt', [FilesController::class, 'robots'])->name('robots');
Route::get('sitemap.xml', [FilesController::class, 'sitemapIndex'])->name('sitemap');
Route::get('sitemap-{type}.xml', [FilesController::class, 'sitemap'])->whereIn('type', Sitemap::TYPES)->name('sitemap.type');
Route::get('site.webmanifest', [FilesController::class, 'manifest'])->name('manifest');
Route::get('llms.txt', [FilesController::class, 'llms'])->name('llms');
Route::get('llms-full.txt', [FilesController::class, 'llmsFull'])->name('llms.full');

// IndexNow își verifică cheia la /{cheie}.txt.
Route::get('{key}.txt', [FilesController::class, 'indexNowKey'])->where('key', '[A-Za-z0-9-]{8,128}')->name('indexnow.key');
