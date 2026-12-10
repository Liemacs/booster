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

    /** Ora din email e cea de la Chișinău, oricare ar fi fusul serverului. */
    private const string TIMEZONE = 'Europe/Chisinau';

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
        $message = $this->contactMessage;

        return new Content(markdown: 'mail.contact-message', with: [
            'contactMessage' => $message,
            'name' => preg_replace('/\s+/', ' ', trim($message->name)),
            'date' => $message->created_at?->timezone(self::TIMEZONE)->format('d.m.Y, H:i') ?? '',
            'rows' => $this->rows(),
            'url' => route('messages'),
        ]);
    }

    /**
     * Datele de contact și răspunsurile, pentru tabelul din email. Telefonul și emailul au link,
     * ca destinatarul să poată suna sau scrie dintr-o atingere.
     *
     * @return list<array{label: string, value: string, url: string|null}>
     */
    private function rows(): array
    {
        $message = $this->contactMessage;
        $rows = [['label' => __('front.contact.name'), 'value' => $message->name, 'url' => null]];

        if (filled($message->phone)) {
            $rows[] = ['label' => __('front.contact.phone'), 'value' => $message->phone, 'url' => 'tel:'.preg_replace('/[^\d+]/', '', $message->phone)];
        }

        if (filled($message->email)) {
            $rows[] = ['label' => __('front.contact.email'), 'value' => $message->email, 'url' => 'mailto:'.$message->email];
        }

        foreach ($message->answers() as $label => $value) {
            $rows[] = ['label' => $label, 'value' => $value, 'url' => null];
        }

        return $rows;
    }
}
