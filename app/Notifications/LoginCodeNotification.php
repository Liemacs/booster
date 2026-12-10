<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Auth\OneTimeCodes;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * Codul de șase cifre pentru al doilea pas al autentificării (sau pentru
 * confirmarea unei adrese noi). Pleacă prin coadă; fiind un secret, jobul
 * este criptat cât stă în tabela `jobs`.
 */
final class LoginCodeNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> secunde între reîncercări */
    public array $backoff = [10, 30];

    public function __construct(
        #[\SensitiveParameter] private readonly string $code,
        private readonly string $purpose = OneTimeCodes::LOGIN,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $key = $this->purpose === OneTimeCodes::EMAIL_CHANGE ? 'auth.mail.email_change' : 'auth.mail.login_code';

        return (new MailMessage)
            ->subject(__("$key.subject", ['app' => config('app.name')]))
            // O adresă încă neconfirmată nu are un cont (și un nume) în spate.
            ->greeting(filled($notifiable->name ?? null) ? __('auth.mail.greeting', ['name' => $notifiable->name]) : __('auth.mail.greeting_plain'))
            ->line(__("$key.intro"))
            // Codul mare, pe piersică (clasa .code din tema emailurilor); sunt doar cifre, dar ies tot cu escape.
            ->line(new HtmlString('<span class="code">'.e($this->code).'</span>'))
            ->line(__('auth.mail.expires', ['minutes' => OneTimeCodes::MINUTES]))
            ->line(__("$key.outro"));
    }
}
