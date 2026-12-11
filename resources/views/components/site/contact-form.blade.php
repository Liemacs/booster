{{--
    Formularul de contact. Cu `service`, este cel scurt de pe paginile de serviciu; cu `quick`, cel din fereastra
    deschisă de butonul din colțul din dreapta jos (nume, telefon, mesaj). Aceste două pleacă doar pe email; după
    trimitere, cel de serviciu arată confirmarea în locul câmpurilor (cel din fereastră, confirmarea ferestrei).
    Formularul mare (pagina de contact) continuă în WhatsApp
    (resources/js/site/contact.js), iar mesajul se păstrează și în admin; fără JavaScript, serverul îl salvează
    și duce vizitatorul în WhatsApp.
--}}
@props(['service' => null, 'quick' => false, 'needs' => [], 'budgets' => []])

@php
    use Illuminate\Support\ViewErrorBag;

    // Auditul SEO redă pagina în afara unei cereri obișnuite: fără sesiune, deci fără erori.
    $errors ??= new ViewErrorBag;
    $locale = app()->getLocale();
    $emailOnly = $quick || $service !== null;
    $labels = match (true) {
        $service !== null => ['service', 'name', 'phone', 'business'],
        $quick => ['name', 'phone', 'message'],
        default => ['name', 'phone', 'email', 'website', 'needs', 'message', 'budget'],
    };
    $texts = [
        'greeting' => __('front.contact.whatsapp.greeting'),
        'labels' => collect($labels)->mapWithKeys(fn (string $key): array => [$key => __('front.contact.whatsapp.'.$key)])->all(),
        'consent' => __('front.contact.errors.consent'),
        'sent' => __($emailOnly ? 'front.contact.dialog.sent' : 'front.contact.sent'),
        'failed' => __($emailOnly ? 'front.contact.dialog.failed' : 'front.contact.failed'),
        'sending' => __('front.contact.dialog.sending'),
    ];
@endphp

<form class="contact-form" action="{{ route("site.$locale.contact.send") }}" method="post" data-contact-form @unless ($quick) data-reveal @endunless
      @if ($emailOnly) data-channel="email" @else data-whatsapp="{{ \App\Site\SiteUrl::whatsapp() }}" @endif data-texts="{{ json_encode($texts, JSON_UNESCAPED_UNICODE) }}">
    @csrf
    <input type="hidden" name="started" value="{{ \App\Http\Requests\Site\ContactRequest::startedToken() }}">
    <div class="contact-form__trap" aria-hidden="true">
        <label>{{ __('front.contact.trap') }} <input type="text" name="company_url" tabindex="-1" autocomplete="off"></label>
    </div>
    @if ($service)
        <input type="hidden" name="service" value="{{ $service->tr('name') }}">
    @endif
    @if ($emailOnly)
        <input type="hidden" name="channel" value="email">
    @endif

    @if ($needs)
        <fieldset class="contact-form__group">
            <legend>{{ __('front.contact.needs') }} <span class="contact-form__optional">{{ __('front.contact.optional') }}</span></legend>
            <div class="contact-form__options">
                @foreach ($needs as $need)
                    <x-site.chip type="checkbox" name="needs[]" :value="$need" :checked="in_array($need, (array) old('needs'), true)" />
                @endforeach
            </div>
        </fieldset>
    @endif

    <div class="contact-form__grid">
        <x-site.field name="name" :label="__('front.contact.name')" :placeholder="__('front.contact.name_placeholder')" autocomplete="name" maxlength="120" />
        <x-site.field name="phone" type="tel" :label="__('front.contact.phone')" placeholder="+373 …" autocomplete="tel" inputmode="tel" maxlength="20"
                      pattern="\+?[\d\s\(\)\-]{6,20}" :title="__('front.contact.phone_hint')" />
        @unless ($service || $quick)
            <x-site.field name="email" type="email" :label="__('front.contact.email')" optional placeholder="nume@firma.md" autocomplete="email" maxlength="160" />
            <x-site.field name="website" :label="__('front.contact.website')" optional placeholder="https://" inputmode="url" autocomplete="url" maxlength="160" />
        @endunless
    </div>

    @if ($service)
        <x-site.field name="business" :label="__('front.contact.business')" :placeholder="$service->tr('field_placeholder')" maxlength="160" />
    @else
        <x-site.field name="message" multiline :rows="$quick ? 3 : 4" :label="__('front.contact.message')" :placeholder="__('front.contact.message_placeholder')" maxlength="5000" />
    @endif

    @if ($budgets)
        <fieldset class="contact-form__group">
            <legend>{{ __('front.contact.budget') }} <span class="contact-form__optional">{{ __('front.contact.optional') }}</span></legend>
            <div class="contact-form__options">
                @foreach ($budgets as $budget)
                    <x-site.chip name="budget" :value="$budget" :checked="old('budget') === $budget" />
                @endforeach
            </div>
        </fieldset>
    @endif

    <label class="contact-consent">
        <input type="checkbox" name="consent" value="1" required>
        <span>{{ __('front.contact.consent') }}</span>
    </label>

    {{-- Verificarea Cloudflare: scriptul ei îl cere contact.js, când formularul se apropie de ecran. --}}
    @if ($sitekey = app(\App\Site\Turnstile::class)->siteKey())
        <div class="cf-turnstile" data-sitekey="{{ $sitekey }}" data-language="{{ $locale }}" data-script="{{ config('services.turnstile.script_url') }}"></div>
    @endif

    <div class="contact-form__send">
        <x-site.button>{{ __($emailOnly ? 'front.contact.dialog.submit' : 'front.contact.submit') }}</x-site.button>
        <p class="contact-form__status" role="status" aria-live="polite" data-form-status @if ($errors->any()) data-state="error" @endif>{{ $errors->first('form') }}</p>
    </div>

    @if ($emailOnly && ! $quick)
        {{-- După trimitere: confirmarea mare, în locul câmpurilor (contact.js); „Trimite alt mesaj” readuce formularul. --}}
        <div class="contact-form__done" data-form-done aria-live="polite"
             data-title="{{ __('front.contact.dialog.done_title') }}" data-title-plain="{{ __('front.contact.dialog.done_title_plain') }}">
            <span class="form-dialog__done-icon" aria-hidden="true"><x-site.icon name="check" :size="40" /></span>
            <h3 class="form-dialog__done-title" tabindex="-1" data-form-done-title>{{ __('front.contact.dialog.done_title_plain') }}</h3>
            <p class="form-dialog__done-text">{{ __('front.contact.dialog.done_text') }}</p>
            <x-site.button type="button" variant="ghost" class="form-dialog__done-button" data-form-again>{{ __('front.contact.dialog.again') }}</x-site.button>
        </div>
    @endif
</form>
