<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ContactMessage;
use App\Support\Locales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Anunță destinatarul din setări că a sosit un mesaj prin formularul de
 * contact. Pleacă prin coadă; „Răspunde” duce direct la cel care a scris.
 */
final class ContactMessageReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** De câte ori se reîncearcă trimiterea dacă serverul de email nu răspunde. */
    public int $tries = 3;

    /** @var list<int> pauza dintre încercări, în secunde */
    public array $backoff = [60, 300];

    public function __construct(public readonly ContactMessage $contactMessage)
    {
        $this->locale(Locales::default());
    }

    public function envelope(): Envelope
    {
        // Fără rânduri noi în subiect, orice ar fi scris vizitatorul.
        $who = preg_replace('/\s+/', ' ', $this->contactMessage->name);

        return new Envelope(
            subject: __('front.contact.mail.subject', ['name' => $who]),
            replyTo: $this->contactMessage->email ? [new Address($this->contactMessage->email, $who)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contact-message', with: [
            'contactMessage' => $this->contactMessage,
            'url' => route('messages'),
        ]);
    }
}
