<?php

declare(strict_types=1);

namespace App\Http\Requests\Site;

use App\Site\Turnstile;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Validator;

/**
 * Formularul de contact și cel scurt de pe paginile de serviciu. Pe lângă
 * câmpurile vizibile, verifică momentul în care a fost afișat formularul
 * (un om nu îl completează într-o secundă) și, dacă sunt configurate cheile,
 * răspunsul Turnstile. Capcana pentru roboți se tratează în controler.
 */
final class ContactRequest extends FormRequest
{
    /** Cât trebuie să treacă, cel puțin, între afișarea formularului și trimiterea lui (secunde). */
    public const int MIN_SECONDS = 3;

    /** După atâta timp formularul afișat nu mai este primit (ore). */
    public const int MAX_HOURS = 12;

    /** Răspunsurile care nu sunt date de contact: câmp → cheia din mesajul păstrat. */
    private const array DETAILS = ['service', 'business', 'website', 'needs', 'budget', 'channel'];

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ()\-]{6,20}$/'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:160'],
            'website' => ['nullable', 'string', 'max:160'],
            'business' => ['nullable', 'required_with:service', 'string', 'max:160'],
            'service' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'required_without:service', 'string', 'max:5000'],
            'needs' => ['nullable', 'array', 'max:8'],
            'needs.*' => ['string', 'max:80'],
            'budget' => ['nullable', 'string', 'max:40'],
            // Formularul din fereastra butonului plutitor pleacă doar pe email.
            'channel' => ['nullable', 'string', 'in:email'],
            'consent' => ['accepted'],
            'company_url' => ['nullable', 'string', 'max:255'],
            'started' => ['required', 'string', 'max:1024'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return array_map(mb_strtolower(...), [
            'name' => __('front.contact.name'),
            'phone' => __('front.contact.phone'),
            'email' => __('front.contact.email'),
            'website' => __('front.contact.website'),
            'business' => __('front.contact.business'),
            'message' => __('front.contact.message'),
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => __('front.contact.errors.phone'),
            'consent.accepted' => __('front.contact.errors.consent'),
            'started.required' => __('front.contact.errors.expired'),
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $seconds = $this->secondsSinceShown();

                if ($seconds === null || $seconds > self::MAX_HOURS * 3600) {
                    $validator->errors()->add('form', __('front.contact.errors.expired'));
                } elseif ($seconds < self::MIN_SECONDS) {
                    $validator->errors()->add('form', __('front.contact.errors.too_fast'));
                } elseif (! app(Turnstile::class)->passes($this->input('cf-turnstile-response'), $this->ip())) {
                    $validator->errors()->add('form', __('front.contact.errors.turnstile'));
                }
            },
        ];
    }

    /** Formularul din fereastra butonului plutitor: pleacă doar pe email, fără WhatsApp. */
    public function isEmailOnly(): bool
    {
        return $this->input('channel') === 'email';
    }

    /** Capcana a fost completată: doar un robot scrie într-un câmp pe care oamenii nu îl văd. */
    public function isTrapped(): bool
    {
        return filled($this->input('company_url'));
    }

    /** @return array<string, mixed> răspunsurile completate, în afara celor de contact */
    public function details(): array
    {
        return array_filter(
            array_intersect_key($this->validated(), array_flip(self::DETAILS)),
            static fn (mixed $value): bool => filled($value),
        );
    }

    /** Textul conversației WhatsApp, pentru cine trimite formularul fără JavaScript. */
    public function whatsappText(): string
    {
        $data = $this->validated();
        $lines = [__('front.contact.whatsapp.greeting')];

        foreach (['service', 'name', 'phone', 'email', 'website', 'needs', 'business', 'message', 'budget'] as $field) {
            $value = $data[$field] ?? null;
            $value = is_array($value) ? implode(', ', $value) : $value;

            if (filled($value)) {
                $lines[] = __('front.contact.whatsapp.'.$field).': '.$value;
            }
        }

        return implode("\n", $lines);
    }

    /** Valoarea câmpului ascuns „started”: momentul afișării, criptat (nu poate fi scris de mână). */
    public static function startedToken(): string
    {
        return Crypt::encryptString((string) now()->getTimestamp());
    }

    private function secondsSinceShown(): ?int
    {
        try {
            $shown = (int) Crypt::decryptString((string) $this->input('started'));
        } catch (DecryptException) {
            return null;
        }

        return $shown > 0 ? now()->getTimestamp() - $shown : null;
    }
}
