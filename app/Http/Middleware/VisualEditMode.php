<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Site\VisualEdit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Modul de editare pe pagină (App\Site\VisualEdit): o pagină publică deschisă cu „?editare” de cineva din
 * echipă care are voie să schimbe conținutul. Pentru oricine altcineva parametrul nu schimbă nimic.
 * Pagina de editare nu se ține în nicio memorie a browserului sau a unui proxy și nu se indexează.
 */
final class VisualEditMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        app(VisualEdit::class)->reset();

        if (! $request->isMethod('GET') || ! $request->query->has(VisualEdit::QUERY)
            || $user === null || ! $user->isActive() || ! $user->can(Permission::ManageContent->value)) {
            return $next($request);
        }

        app(VisualEdit::class)->request();

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
