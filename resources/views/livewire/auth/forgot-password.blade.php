<div class="space-y-6">
    <div class="space-y-1.5">
        <x-ui.heading level="1" size="xl">{{ __('demo.auth.forgot_title') }}</x-ui.heading>
        <p class="text-muted-foreground">{{ __('demo.auth.forgot_description') }}</p>
    </div>

    @if ($sentTo)
        {{-- Același răspuns fie că adresa are cont, fie că nu. --}}
        <x-feedback.alert tone="success" role="status" :title="__('demo.auth.check_email')">
            {{ __('demo.auth.link_sent', ['email' => $sentTo]) }}
        </x-feedback.alert>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button variant="ghost" wire:click="again">{{ __('demo.auth.other_address') }}</x-ui.button>
        </div>
    @else
        <form wire:submit="send" novalidate class="space-y-4">
            <x-forms.input type="email" :label="__('auth.fields.email')" wire:model="email" autocomplete="email" required autofocus />
            <x-ui.button type="submit" full loading="send">{{ __('demo.auth.send_link') }}</x-ui.button>
        </form>
    @endif

    <p class="text-center text-sm">
        <a href="{{ route('login') }}" {{ \App\Dashboard\Support\Navigate::attributes(route('login')) }}
           class="text-primary-ink underline-offset-4 hover:underline">{{ __('demo.auth.back_to_sign_in') }}</a>
    </p>
</div>
