<x-ui.page :title="$account->name" :description="$account->email">
    <x-slot:leading>
        <x-ui.avatar :name="$account->name" :src="$account->avatar_url" size="xl" />
    </x-slot:leading>

    <x-slot:meta>
        <x-ui.badge tone="primary">{{ $account->roleLabel() }}</x-ui.badge>
    </x-slot:meta>

    <x-slot:aside>
        <x-ui.card :title="__('demo.users.sections.account')">
            <x-data-display.description-list layout="stacked">
                <x-data-display.description-item :term="__('demo.users.fields.role')">{{ $account->roleLabel() }}</x-data-display.description-item>
                <x-data-display.description-item :term="__('accounts.fields.last_login')">
                    @if ($account->last_login_at)
                        {{ \App\Dashboard\Support\Format::relative($account->last_login_at) }}
                        @if ($account->last_login_ip)
                            · <span class="tabular-nums">{{ $account->last_login_ip }}</span>
                        @endif
                    @else
                        —
                    @endif
                </x-data-display.description-item>
                <x-data-display.description-item :term="__('accounts.fields.created')">
                    {{ $account->created_at ? \App\Dashboard\Support\Format::date($account->created_at) : '—' }}
                </x-data-display.description-item>
            </x-data-display.description-list>
        </x-ui.card>

        {{-- Preferințele acestui dispozitiv: se aplică pe loc, ca din meniul contului. --}}
        <x-ui.card :title="__('demo.account.preferences')">
            <div class="space-y-4">
                <div class="space-y-1.5">
                    <p class="text-sm font-medium">{{ __('demo.settings.theme') }}</p>
                    <x-navigation.theme-switcher size="sm" full />
                </div>
                <a href="{{ route('settings.appearance') }}" {{ \App\Dashboard\Support\Navigate::attributes(route('settings.appearance')) }}
                   class="inline-block py-0.5 text-sm text-primary-ink underline-offset-4 hover:underline">{{ __('menu.settings_appearance') }}</a>
            </div>
        </x-ui.card>
    </x-slot:aside>

    {{-- Cine doar vede nu-și schimbă nici propriul cont. --}}
    @cannot('update', $account)
        <x-feedback.alert tone="neutral" icon="eye" :title="__('admin.readonly.title')">{{ __('admin.readonly.message') }}</x-feedback.alert>
    @else
    <div class="space-y-6">
        <x-ui.card :title="__('demo.users.fields.photo')">
            <x-forms.image-upload :label="__('demo.users.fields.photo')" wire:model="photo" :src="$account->avatar_url" remove="removePhoto"
                                  :max-size="1024" accept="image/jpeg,image/png,image/webp" :hint="__('demo.account.photo_hint')" />
        </x-ui.card>

        <x-ui.card :title="__('demo.account.details')">
            <form wire:submit="save" novalidate class="space-y-4">
                <div class="grid gap-4 @lg/main:grid-cols-2">
                    <x-forms.input :label="__('demo.users.fields.name')" wire:model="name" required autocomplete="name" />
                    <x-forms.input type="tel" :label="__('demo.users.fields.phone')" wire:model="phone" optional autocomplete="tel" placeholder="+373 69 123 456" />
                    <x-forms.select :label="__('accounts.fields.locale')" wire:model="locale" optional :hint="__('accounts.locale_hint')"
                                    :options="['' => __('accounts.locale_default')] + \App\Dashboard\I18n\Localization::available()" />
                </div>
                <div class="flex justify-end">
                    <x-ui.button type="submit" loading="save">{{ __('demo.users.save') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        @livewire(\App\Livewire\Profile\EmailAddress::class, [], key('email'))

        <section aria-labelledby="security-title" class="space-y-4 pt-2">
            <x-ui.heading level="2" size="lg" id="security-title">{{ __('demo.account.security') }}</x-ui.heading>
            @livewire(\App\Livewire\Profile\ChangePassword::class, [], key('password'))

            {{-- Verificarea în doi pași: mereu pornită, pentru orice cont — nu are comutator. --}}
            <x-ui.card :title="__('demo.account.two_factor')" :description="__('demo.account.two_factor_body')">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <p class="min-w-0 flex-1 text-sm text-muted-foreground">{{ __('accounts.profile.two_factor_always') }}</p>
                    <x-ui.badge tone="success" dot>{{ __('demo.profile.on') }}</x-ui.badge>
                </div>
            </x-ui.card>

            @livewire(\App\Livewire\Profile\Sessions::class, [], key('sessions'))
        </section>
    </div>
    @endcannot
</x-ui.page>
