{{-- Emailul către destinatarul din setări: un mesaj nou din formularul de contact. Tot ce a scris vizitatorul iese cu escape. --}}
<x-mail::message>
# {{ __('front.contact.mail.heading') }}

@if ($contactMessage->reason)
**{{ __('front.contact.reason') }}:** {{ $contactMessage->reason }}
@endif

**{{ __('front.contact.name') }}:** {{ $contactMessage->name }}

@if ($contactMessage->email)
**{{ __('front.contact.email') }}:** {{ $contactMessage->email }}

@endif
@if ($contactMessage->phone)
**{{ __('front.contact.phone') }}:** {{ $contactMessage->phone }}
@endif

@foreach ($contactMessage->answers() as $label => $value)
**{{ $label }}:** {{ $value }}

@endforeach
@if ($contactMessage->message)
**{{ __('front.contact.message') }}:**

<x-mail::panel>
{{ $contactMessage->message }}
</x-mail::panel>
@endif

<x-mail::button :url="$url">
{{ __('front.contact.mail.open') }}
</x-mail::button>

{{ __('front.contact.mail.reply_hint') }}
</x-mail::message>
