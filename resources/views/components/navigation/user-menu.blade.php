{{--
    Account menu — who is signed in, their pages (Profile, Settings from the
    navigation registry), the theme, the language and Log out. The theme
    applies at once and the menu stays open, so the change can be seen;
    a language reloads the page in it.

    <x-navigation.user-menu />                      a row: avatar, name, email (the sidebar)
    <x-navigation.user-menu variant="avatar" />      only the avatar (headers)

    Props: variant (row | avatar), position (top | bottom), align (start | end).
    Log out posts to route('logout') when it exists (disabled otherwise).
--}}
@props([
    'variant' => 'row',
    'position' => 'top',
    'align' => 'start',
])

@php
    $user = $currentUser ?? null;
    $theme ??= app(\App\Dashboard\Theme\ThemeState::class);
    $navigation = app(\App\Dashboard\Navigation\NavigationRegistry::class);
    $profile = $navigation->find('profile');
    $settings = $navigation->find('settings');
    $modes = ['light' => 'sun', 'dark' => 'moon', 'system' => 'monitor'];
    $locales = \App\Dashboard\I18n\Localization::available();
@endphp

@if ($user)
    <x-overlays.dropdown :$position :$align width="w-64" :attributes="$attributes->class(['flex! w-full' => $variant === 'row'])">
        <x-slot:trigger>
            @if ($variant === 'avatar')
                <button type="button" aria-label="{{ __('dashboard.navigation.account', ['name' => $user->name]) }}" x-tooltip="{{ $user->name }}"
                        class="grid size-11 place-items-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring md:size-9">
                    <x-ui.avatar :name="$user->name" :src="$user->avatarUrl" size="sm" decorative />
                </button>
            @else
                <button type="button" aria-label="{{ __('dashboard.navigation.account', ['name' => $user->name]) }}"
                        data-tooltip="{{ $user->name }}" data-tooltip-side="right"
                        class="sidebar-row h-12! gap-2.5! ps-1.5! hover:bg-subtle rail:ps-0!">
                    <x-ui.avatar :name="$user->name" :src="$user->avatarUrl" size="sm" decorative />
                    <span class="min-w-0 flex-1 text-start leading-tight rail:hidden">
                        <span class="block truncate text-sm font-medium text-foreground">{{ $user->name }}</span>
                        @if ($user->email)
                            <span class="block truncate text-xs text-muted-foreground">{{ $user->email }}</span>
                        @endif
                    </span>
                    <x-ui.icon name="chevron-up-down" size="sm" class="shrink-0 text-muted-foreground rail:hidden" />
                </button>
            @endif
        </x-slot:trigger>

        <div class="flex items-center gap-2.5 px-2 pt-1.5 pb-2">
            <x-ui.avatar :name="$user->name" :src="$user->avatarUrl" size="md" decorative />
            <div class="min-w-0 flex-1 leading-tight">
                <p class="flex items-center gap-1.5 text-sm font-medium">
                    <span class="truncate">{{ $user->name }}</span>
                    @if ($user->isDemo)
                        <x-ui.badge size="sm">{{ __('dashboard.navigation.demo') }}</x-ui.badge>
                    @endif
                </p>
                @if ($user->email)
                    <p class="truncate text-xs text-muted-foreground">{{ $user->email }}</p>
                @endif
            </div>
        </div>
        <x-overlays.dropdown.separator />

        <x-overlays.dropdown.item icon="user-circle" :href="$profile?->isLink() ? $profile->href : null" :disabled="! $profile?->isLink()">
            {{ __('dashboard.navigation.profile') }}
        </x-overlays.dropdown.item>
        <x-overlays.dropdown.item icon="settings" :href="$settings?->isLink() ? $settings->href : null" :disabled="! $settings?->isLink()">
            {{ __('dashboard.navigation.settings') }}
        </x-overlays.dropdown.item>
        <x-overlays.dropdown.separator />

        {{-- The theme: three choices in a row, still menu items (↑ ↓ and ← → move between them). --}}
        <p id="user-menu-theme-{{ $variant }}" class="px-2 pt-1 pb-1.5 text-xs font-medium text-muted-foreground">{{ __('dashboard.theme.label') }}</p>
        <div role="group" aria-labelledby="user-menu-theme-{{ $variant }}" data-menu-row x-data="themeSwitcher" class="grid grid-cols-3 gap-1 px-1 pb-1">
            @foreach ($modes as $mode => $icon)
                <button type="button" role="menuitemradio" tabindex="-1" data-keep-open data-mode="{{ $mode }}" x-bind="themeOption"
                        aria-checked="{{ $theme->mode === $mode ? 'true' : 'false' }}"
                        class="flex flex-col items-center gap-1 rounded-md border border-transparent py-2 text-xs text-muted-foreground outline-none transition-colors duration-fast hover:text-foreground focus:bg-subtle aria-checked:border-border aria-checked:bg-card aria-checked:text-foreground aria-checked:shadow-xs">
                    <x-ui.icon :name="$icon" />
                    {{ __("dashboard.theme.$mode") }}
                </button>
            @endforeach
        </div>
        <x-overlays.dropdown.separator />

        {{-- The language: each in its own language; choosing one reloads the page in it. --}}
        @if (count($locales) > 1)
            <p id="user-menu-language-{{ $variant }}" class="px-2 pt-1 pb-1 text-xs font-medium text-muted-foreground">{{ __('dashboard.navigation.language') }}</p>
            <div role="group" aria-labelledby="user-menu-language-{{ $variant }}" x-data="languageSwitcher">
                @foreach ($locales as $code => $name)
                    <button type="button" role="menuitemradio" tabindex="-1" data-locale="{{ $code }}" lang="{{ $code }}" x-bind="localeOption"
                            aria-checked="{{ app()->getLocale() === $code ? 'true' : 'false' }}"
                            class="group/locale flex w-full cursor-default select-none items-center gap-2 rounded-md px-2 py-1.5 text-start outline-none transition-colors duration-instant focus:bg-subtle">
                        <span class="grid size-4 shrink-0 place-items-center text-primary-ink">
                            <x-ui.icon name="check" size="sm" class="invisible group-aria-checked/locale:visible" />
                        </span>
                        <span class="min-w-0 flex-1 truncate">{{ $name }}</span>
                        <span class="text-xs uppercase text-muted-foreground">{{ $code }}</span>
                    </button>
                @endforeach
            </div>
            <x-overlays.dropdown.separator />
        @endif

        @if (Route::has('logout'))
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-overlays.dropdown.item type="submit" icon="logout">{{ __('dashboard.navigation.log_out') }}</x-overlays.dropdown.item>
            </form>
        @else
            <x-overlays.dropdown.item icon="logout" disabled>{{ __('dashboard.navigation.log_out') }}</x-overlays.dropdown.item>
        @endif
    </x-overlays.dropdown>
@endif
