{{--
    Emailul către destinatarul din setări: un mesaj nou din formularul de contact. Ce a scris vizitatorul
    iese cu escape și nu trece prin Markdown (titlul în HTML, x-mail::fields, x-mail::quote).
--}}
<x-mail::message>
<p class="eyebrow">{{ __('front.contact.mail.eyebrow') }}</p>

<h1>{{ __('front.contact.mail.heading', ['name' => $name]) }}</h1>

<p class="lead">{{ __('front.contact.mail.lead', ['date' => $date]) }}</p>

<x-mail::fields :rows="$rows" />

@if (filled($contactMessage->message))
<x-mail::quote :label="__('front.contact.message')" :text="$contactMessage->message" />

@endif
<x-mail::button :url="$url">
{{ __('front.contact.mail.open') }}
</x-mail::button>

<p class="note">{{ __(($contactMessage->details['channel'] ?? null) === 'email' ? 'front.contact.mail.reply_form' : 'front.contact.mail.reply_hint') }}@if ($contactMessage->email) {{ __('front.contact.mail.reply_email', ['email' => $contactMessage->email]) }}@endif</p>
</x-mail::message>
