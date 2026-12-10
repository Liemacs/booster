<div class="space-y-6">
    <div class="space-y-1.5">
        <x-ui.heading level="1" size="xl">{{ __('demo.auth.sign_in') }}</x-ui.heading>
        <p class="text-muted-foreground">{{ __('demo.auth.sign_in_description', ['app' => config('dashboard.brand.name')]) }}</p>
    </div>

    <form wire:submit="login" novalidate class="space-y-4">
        <x-forms.input type="email" :label="__('auth.fields.email')" wire:model="email" autocomplete="username" required autofocus />
        <div class="space-y-1.5">
            <x-forms.password :label="__('auth.fields.password')" wire:model="password" autocomplete="current-password" required />
            <div class="flex justify-end">
                <a href="{{ route('password.request') }}" {{ \App\Dashboard\Support\Navigate::attributes(route('password.request')) }}
                   class="inline-block py-0.5 text-sm text-primary-ink underline-offset-4 hover:underline">{{ __('demo.auth.forgot') }}</a>
            </div>
        </div>
        <x-ui.button type="submit" full loading="login">{{ __('demo.auth.sign_in') }}</x-ui.button>
    </form>

    <p class="text-center text-sm text-muted-foreground">{{ __('auth.code.next_step') }}</p>
</div>
