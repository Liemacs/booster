<?php

declare(strict_types=1);

use App\Admin\Resources\Registry;
use App\Enums\Permission;
use App\Http\Controllers\Admin\VisualEditController;
use App\Http\Controllers\Auth\LogoutController;
use App\Livewire\Admin\BotVisits;
use App\Livewire\Admin\ContactMessages;
use App\Livewire\Admin\ResourceEditor;
use App\Livewire\Admin\ResourceTable;
use App\Livewire\Admin\SeoAudit;
use App\Livewire\Admin\SeoSettings;
use App\Livewire\Admin\SiteSettings;
use App\Livewire\Auth;
use App\Livewire\Dashboard\Overview;
use App\Livewire\Settings;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Panoul de administrare
|--------------------------------------------------------------------------
|
| Încărcat din bootstrap/app.php sub prefixul din ADMIN_PATH
| (config('dashboard.path')), în grupul `web`, cu antetul noindex.
| Numele rutelor sunt cele ale templatului: navigația din
| config/dashboard.php și componentele lui le folosesc ca atare.
|
*/

// Paginile de dinaintea autentificării. Nu există înregistrare publică.
Route::middleware('guest')->group(function (): void {
    Route::get('/login', Auth\Login::class)->name('login');
    Route::get('/two-factor-challenge', Auth\TwoFactorChallenge::class)->name('two-factor.login');
    Route::get('/forgot-password', Auth\ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token?}', Auth\ResetPassword::class)->name('password.reset');
});

Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::redirect('/', '/'.config('dashboard.path').'/dashboard')->name('admin.home');
    Route::get('/dashboard', Overview::class)->name('dashboard');
    require __DIR__.'/admin/accounts.php';

    /*
    | Conținutul site-ului: servicii, studii de caz, clienți, articole, pagini,
    | imagini, redirecturi. O singură listă și o singură pagină de editare,
    | descrise de resurse (app/Admin/Resources); fiecare își verifică dreptul.
    */
    Route::prefix('content/{resource}')->whereIn('resource', Registry::keys())->name('resources.')->group(function (): void {
        Route::get('/', ResourceTable::class)->name('index');
        Route::get('/create', ResourceEditor::class)->name('create');
        Route::get('/{record}/edit', ResourceEditor::class)->whereNumber('record')->name('edit');
    });

    // Un text schimbat direct pe pagina site-ului (modul de editare, App\Site\VisualEdit).
    Route::prefix('visual-edit')->name('visual-edit.')->middleware('can:'.Permission::ManageContent->value)->group(function (): void {
        Route::post('/', [VisualEditController::class, 'text'])->name('save');
        Route::post('/pick', [VisualEditController::class, 'pick'])->name('pick');
        Route::post('/image', [VisualEditController::class, 'image'])->name('image');
        Route::get('/media', [VisualEditController::class, 'media'])->name('media');
    });

    Route::get('/messages', ContactMessages::class)->middleware('can:'.Permission::ViewMessages->value)->name('messages');

    // SEO: auditul paginilor, vizitele roboților, setările (verificări, analytics, robots.txt).
    Route::prefix('seo')->name('seo.')->middleware('can:'.Permission::ViewSeo->value)->group(function (): void {
        Route::get('/audit', SeoAudit::class)->name('audit');
        Route::get('/bots', BotVisits::class)->name('bots');
        Route::get('/settings', SeoSettings::class)->name('settings');
    });

    // Aspectul interfeței este al fiecărui cont; setările site-ului cer dreptul lor.
    Route::redirect('/settings', '/'.config('dashboard.path').'/settings/appearance')->name('settings');
    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/appearance', Settings\Appearance::class)->name('appearance');
        Route::get('/site', SiteSettings::class)->middleware('can:'.Permission::ManageSettings->value)->name('site');
    });

});
