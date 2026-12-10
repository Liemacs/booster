{{--
    The frame of every error page (errors/403, 404, 419, 500, 503): the
    blank layout, the brand, the code, what happened and ways forward.

    Error pages can be drawn before the web middleware has run (a 404 is
    found while routing, a 503 before anything) or while something is
    broken, so this page asks little of the app: the language and the
    theme come straight from their cookies.

    @include('errors.page', ['code' => 404, 'kind' => 'not_found', 'icon' => 'search', 'actions' => ['home', 'back']])

    Vars: code, kind (a key of dashboard.errors: title and description),
    icon, tone (neutral | warning | danger), actions (home, back, reload,
    retry), message (optional: said instead of the description).
--}}
@php
    app()->setLocale(\App\Dashboard\I18n\Localization::fromRequest(request())->locale);

    [$title, $description] = __("dashboard.errors.$kind");
    $tone ??= 'neutral';
    $message ??= null;
    $home = Route::has('dashboard') ? route('dashboard') : url('/');
    $previous = rescue(fn () => url()->previous(), null, false);
    $back = $previous && $previous !== url()->current() ? $previous : null;
    $tones = [
        'neutral' => 'bg-subtle text-muted-foreground',
        'warning' => 'bg-warning-soft text-warning-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
    ];
@endphp

<x-layouts::blank :title="$title">
    <div class="flex min-h-dvh flex-col px-6 py-8 sm:px-10">
        <header>
            <x-ui.brand :href="$home" />
        </header>

        <div class="flex flex-1 items-center justify-center py-12">
            <div class="w-full max-w-md text-center">
                <span aria-hidden="true" @class(['mx-auto grid size-14 place-items-center rounded-full', $tones[$tone] ?? $tones['neutral']])>
                    <x-ui.icon :name="$icon" size="lg" />
                </span>
                <p class="mt-6 text-sm font-medium tabular-nums text-muted-foreground">{{ __('dashboard.errors.code', ['code' => $code]) }}</p>
                <h1 class="mt-2 text-balance text-2xl font-semibold tracking-tight">{{ $title }}</h1>
                <p class="mt-3 text-pretty text-muted-foreground">{{ $message ?? $description }}</p>

                <div class="mt-8 flex flex-wrap items-center justify-center gap-2">
                    @foreach ($actions as $action)
                        @switch($action)
                            @case('home')
                                <x-ui.button :href="$home" icon="dashboard">{{ __('dashboard.errors.home') }}</x-ui.button>
                                @break
                            @case('back')
                                @if ($back)
                                    <x-ui.button variant="outline" :href="$back" icon="arrow-left">{{ __('dashboard.errors.back') }}</x-ui.button>
                                @endif
                                @break
                            @case('reload')
                                <x-ui.button :href="$back ?? url()->current()" icon="refresh">{{ __('dashboard.errors.reload') }}</x-ui.button>
                                @break
                            @case('retry')
                                <x-ui.button variant="outline" :href="url()->full()" icon="refresh">{{ __('dashboard.errors.retry') }}</x-ui.button>
                                @break
                        @endswitch
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-layouts::blank>
