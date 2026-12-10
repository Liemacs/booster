<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\Permission;
use App\Models\Article;
use App\Models\CaseStudy;
use App\Models\Page;
use App\Models\Service;
use App\Models\User;
use App\Site\Chrome;
use App\Site\IndexNow;
use App\Site\VisualEdit;
use App\Support\RequestMemo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Ce se calculează o dată pe cerere (setări, versiunea cache-ului) nu trece la cererea următoare.
        $this->app->scoped(RequestMemo::class);
        $this->app->scoped(VisualEdit::class);
    }

    public function boot(): void
    {
        $this->configureModels();
        $this->configureAuthorization();
        $this->configurePasswords();

        // La publicarea sau modificarea unei pagini publicate, adresa ei se anunță prin IndexNow (prin coadă).
        foreach ([Page::class, Service::class, CaseStudy::class, Article::class] as $model) {
            $model::saved(static function (Model $record): void {
                $visible = $record->is_published && $record->robots_index;
                $changed = $record->wasRecentlyCreated || $record->wasChanged();

                // Și la retragerea de pe site: motoarele află că adresa nu mai există.
                if (($visible && $changed) || (! $record->wasRecentlyCreated && $record->wasChanged('is_published'))) {
                    app(IndexNow::class)->announce($record);
                }
            });
        }

        // Formularul de contact: o limită largă pe orice trimitere (și pe cele greșite), pe lângă cea din controler.
        RateLimiter::for('contact', static fn (Request $request): Limit => Limit::perMinute(20)->by((string) $request->ip()));

        // Meniul, subsolul și comutatorul de limbă ale paginilor publice (`$chrome` în orice vizualizare a site-ului).
        // Modul de editare pe pagină: textele primesc semne doar cât se desenează paginile (nu și în controlere).
        View::composer('site.*', static fn () => app(VisualEdit::class)->begin());
        View::composer('site.*', Chrome::class);

        // În producție toate adresele generate sunt https (pe lângă redirectul de pe server).
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }

    /** În dezvoltare și în teste: fără lazy loading (N+1) și fără atribute pierdute în tăcere. */
    private function configureModels(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
    }

    /**
     * Fiecare permisiune este un Gate cu numele ei („content.manage”),
     * acordat după rolul contului — doar cât contul este activ.
     * Regulile pe modele stau în app/Policies.
     */
    private function configureAuthorization(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, static fn (User $user): bool => $user->allows($permission));
        }
    }

    /** Regula de parolă a conturilor din admin, folosită oriunde se alege una. */
    private function configurePasswords(): void
    {
        Password::defaults(static fn (): Password => Password::min(12)->letters()->numbers());
    }
}
