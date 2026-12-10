<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Dashboard\Support\Toast;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Ieșirea din admin: sesiunea se închide și tokenul CSRF se schimbă. */
final class LogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Toast::flash('info', __('demo.auth.signed_out'));

        return redirect()->route('login');
    }
}
