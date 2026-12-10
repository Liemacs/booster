<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Requests\Site\ContactRequest;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Site\SiteUrl;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Primește formularele site-ului: le păstrează ca mesaje (se citesc în admin)
 * și anunță prin email destinatarul din setări — emailul pleacă prin coadă.
 * Vizitatorul continuă în WhatsApp: cu JavaScript, fereastra se deschide pe
 * loc și aici vine doar salvarea (JSON); fără el, răspunsul duce acolo.
 * Formularul din fereastra butonului plutitor pleacă doar pe email.
 * Trimiterile sunt limitate pe adresă IP.
 */
final class ContactController extends SiteController
{
    /** Cel mult atâtea mesaje de la aceeași adresă IP… */
    public const int MAX_MESSAGES = 5;

    /** …în atâtea secunde. */
    public const int WINDOW = 600;

    public function __invoke(ContactRequest $request): JsonResponse|RedirectResponse
    {
        $key = 'contact:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_MESSAGES)) {
            $error = __('front.contact.errors.throttle', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]);

            return $request->expectsJson()
                ? response()->json(['message' => $error], 429)
                : back()->withInput($request->safe()->except(['company_url', 'started']))->withErrors(['form' => $error]);
        }

        RateLimiter::hit($key, self::WINDOW);

        // Un robot care a completat capcana primește același răspuns ca un om, dar nu se păstrează nimic.
        if (! $request->isTrapped()) {
            $this->store($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __($request->isEmailOnly() ? 'front.contact.dialog.sent' : 'front.contact.sent')], 201);
        }

        return $request->isEmailOnly()
            ? back()->with('contact_sent', __('front.contact.dialog.sent'))
            : redirect()->away(SiteUrl::whatsapp($request->whatsappText()));
    }

    private function store(ContactRequest $request): void
    {
        $message = ContactMessage::query()->create([
            'reason' => $request->validated('service') ?? Str::limit(implode(', ', $request->validated('needs') ?? []), 120, '') ?: null,
            'name' => $request->validated('name'),
            'phone' => $request->validated('phone'),
            'email' => ($email = $request->validated('email')) ? Str::lower($email) : null,
            'message' => $request->validated('message'),
            'details' => $request->details() ?: null,
            'locale' => app()->getLocale(),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ]);

        if (filled($recipient = $this->recipient())) {
            Mail::to($recipient)->queue(new ContactMessageReceived($message));
        }
    }

    /** Destinatarul din setările formularului; dacă lipsește, adresa de contact a firmei. */
    private function recipient(): ?string
    {
        $address = Settings::get('contact_form.recipient') ?: Settings::get('contact.email');

        return is_string($address) && filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null;
    }
}
