{{--
    User cell — avatar, name, email; "(you)" for the signed-in user.

    <x-tables.cells.user name="Ana Popescu" email="ana@example.com" />
    <x-tables.cells.user :name="$user->name" :email="$user->email" :avatar="$user->avatar_url" current />
    <x-tables.cells.user … :open="['href' => route('users.show', $user)]" />   the name as a link (or a button without href)

    Props: name, email, avatar (URL), current, open (attributes of the name's link or button).
--}}
@props([
    'name' => '',
    'email' => null,
    'avatar' => null,
    'current' => false,
    'open' => null,
])

<div {{ $attributes->class('flex min-w-0 items-center gap-3') }}>
    <x-ui.avatar :name="$name" :src="$avatar" size="sm" decorative />
    <div class="min-w-0 text-start">
        <div class="flex min-w-0 items-baseline gap-1.5">
            @if ($open)
                @php
                    $link = isset($open['href']);
                    $openAttributes = new \Illuminate\View\ComponentAttributeBag($link ? $open : ['type' => 'button'] + $open);
                @endphp
                <{{ $link ? 'a' : 'button' }} {{ $openAttributes->class('truncate rounded-xs text-start font-medium text-foreground underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring') }}>{{ $name }}</{{ $link ? 'a' : 'button' }}>
            @else
                <span class="truncate font-medium text-foreground">{{ $name }}</span>
            @endif
            @if ($current)
                <span class="shrink-0 text-xs text-muted-foreground">{{ __('dashboard.data.you') }}</span>
            @endif
        </div>
        @if ($email)
            <div class="truncate text-xs text-muted-foreground">{{ $email }}</div>
        @endif
    </div>
</div>
