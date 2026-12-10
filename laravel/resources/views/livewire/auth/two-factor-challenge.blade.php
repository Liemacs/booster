<div class="space-y-6">
    <div class="space-y-1.5">
        <span class="mb-3 grid size-11 place-items-center rounded-full bg-primary-soft text-primary-ink"><x-ui.icon name="mail" /></span>
        <x-ui.heading level="1" size="xl">{{ __('demo.auth.challenge_title') }}</x-ui.heading>
        <p class="text-muted-foreground">{{ __('demo.auth.challenge_description', ['email' => $email, 'minutes' => $minutes]) }}</p>
    </div>

    @if ($email)
        {{-- Scris, lipit sau propus de telefon (one-time-code); se verifică singur când este complet. --}}
        <x-micro.code-input :label="__('demo.account.code')" verify="verify" wire:model="code" autofocus />
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
        <x-ui.button variant="ghost" size="sm" icon="refresh" wire:click="resend">{{ __('demo.auth.new_code') }}</x-ui.button>
        <a href="{{ route('login') }}" {{ \App\Dashboard\Support\Navigate::attributes(route('login')) }}
           class="text-primary-ink underline-offset-4 hover:underline">{{ __('demo.auth.other_account') }}</a>
    </div>
</div>
