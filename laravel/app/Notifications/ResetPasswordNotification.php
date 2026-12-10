<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Linkul de alegere a unei parole, spre pagina din admin (prefixul vine din
 * ADMIN_PATH). Pleacă prin coadă, criptat. Același link servește și ca
 * invitație pentru un cont abia creat ($invitation): diferă doar textul.
 */
final class ResetPasswordNotification extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 30];

    public function __construct(#[\SensitiveParameter] string $token, public readonly bool $invitation = false)
    {
        parent::__construct($token);
    }

    public function toMail($notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');
        $texts = $this->invitation ? 'auth.mail.invitation' : 'auth.mail.reset';

        return (new MailMessage)
            ->subject(__("$texts.subject", ['app' => config('app.name')]))
            ->greeting(filled($notifiable->name ?? null) ? __('auth.mail.greeting', ['name' => $notifiable->name]) : __('auth.mail.greeting_plain'))
            ->line(__("$texts.intro", ['app' => config('app.name')]))
            ->action(__("$texts.action"), $url)
            ->line(__("$texts.expires", ['minutes' => $minutes]))
            ->line(__("$texts.outro"));
    }
}
