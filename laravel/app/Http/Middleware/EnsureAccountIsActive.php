<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Dashboard\Support\Toast;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un cont suspendat între timp nu mai rămâne în admin: la următoarea
 * cerere (și la fiecare actualizare Livewire) este scos din sesiune.
 */
final class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(403, __('auth.suspended'));
            }

            Toast::flash('warning', __('auth.suspended'));

            return redirect()->route('login');
        }

        return $next($request);
    }
}
