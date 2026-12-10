<div class="space-y-6">
    <div class="space-y-1.5">
        <x-ui.heading level="1" size="xl">{{ __('demo.auth.reset_title') }}</x-ui.heading>
        <p class="text-muted-foreground">{{ __('demo.auth.reset_description') }}</p>
    </div>

    @if ($token === '')
        {{-- A link without its token: ask for a new one. --}}
        <x-feedback.alert tone="warning" :title="__('demo.auth.no_token_title')">{{ __('demo.auth.no_token') }}</x-feedback.alert>
        <x-ui.button :href="route('password.request')" full>{{ __('demo.auth.ask_again') }}</x-ui.button>
    @else
        <form wire:submit="resetPassword" novalidate class="space-y-4">
            <x-forms.input type="email" :label="__('auth.fields.email')" wire:model="email" autocomplete="username" required />
            <x-forms.password :label="__('demo.account.new_password')" wire:model="password" autocomplete="new-password" required strength autofocus
                              :hint="__('auth.password_rules')" />
            <x-forms.password :label="__('demo.account.confirm_password')" wire:model="password_confirmation" autocomplete="new-password" required />
            <x-ui.button type="submit" full loading="resetPassword">{{ __('demo.auth.save_password') }}</x-ui.button>
        </form>
        @error('email')
            <a href="{{ route('password.request') }}" {{ \App\Dashboard\Support\Navigate::attributes(route('password.request')) }}
               class="block text-center text-sm text-primary-ink underline-offset-4 hover:underline">{{ __('demo.auth.ask_again') }}</a>
        @enderror
    @endif

    <p class="text-center text-sm">
        <a href="{{ route('login') }}" {{ \App\Dashboard\Support\Navigate::attributes(route('login')) }}
           class="text-primary-ink underline-offset-4 hover:underline">{{ __('demo.auth.back_to_sign_in') }}</a>
    </p>
</div>
