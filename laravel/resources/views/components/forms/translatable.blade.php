{{--
    Translatable — one text in several languages (config('dashboard.content_locales')):
    one control per language, bound to model.{locale}.

    <x-forms.translatable label="Name" wire:model="name" required />                                  inputs side by side
    <x-forms.translatable label="Summary" type="textarea" layout="tabs" wire:model="summary" rows="3" counter maxlength="160" />
    <x-forms.translatable label="Description" type="rich-editor" layout="stacked" wire:model="description" />

    In the component: public array $name = [] (Translatable::blank() / fill()), and
    $this->validate(Translatable::rules('name', rules: ['max:80']), attributes: Translatable::attributes('name', 'Name')).

    Props
      label, hint, optional, error-free wiring: each language shows its own error (name.ro …)
      required   the main language only (the first one) — Translatable::rules() does the same
      type       input (default) | textarea | rich-editor
      layout     side (default; stacked in narrow containers) | stacked | tabs
      locales    locale => name (default: config), or a list of locales
      copy       "Copy from English" in an empty language while the main one has text (default true)
    Every other attribute (placeholder, maxlength, rows, counter, schema…) goes to each control;
    with `name` (classic forms) each language is posted as name[locale].

    Each language shows whether it has text (live); in tabs, a language with an
    error is marked and shown after validation. Hidden tabs stay in the page,
    so switching never loses text.
--}}
@props([
    'label' => null,
    'hint' => null,
    'required' => false,
    'optional' => false,
    'type' => 'input',
    'layout' => 'side',
    'locales' => null,
    'copy' => true,
])

@php
    $locales = collect($locales ?? \App\Dashboard\Forms\Translatable::locales())
        ->mapWithKeys(fn ($name, $key) => is_int($key) ? [$name => config("dashboard.content_locales.$name", $name)] : [$key => $name])
        ->all();
    $primary = array_key_first($locales);

    $modelKey = collect(array_keys($attributes->getAttributes()))->first(fn ($key) => str_starts_with($key, 'wire:model'));
    $model = $modelKey ? $attributes->get($modelKey) : null;
    $name = $attributes->get('name');
    $base = $model ?? ($name ? str_replace(['[', ']'], ['.', ''], $name) : null);
    $groupId = 'translatable-'.\Illuminate\Support\Str::slug(str_replace('.', '-', $base ?? \Illuminate\Support\Str::random(8)));

    $errorLocales = array_values(array_filter(array_keys($locales), fn ($locale) => $base && \App\Dashboard\Forms\Field::errorFor("$base.$locale")));
    $shown = $errorLocales[0] ?? $primary;
    $passed = $attributes->except(array_filter(['class', 'id', 'name', $modelKey]));

    $controlAttributes = fn (string $locale) => $passed->merge(array_filter([
        $modelKey => $model ? "$model.$locale" : null,
        'name' => $name ? "{$name}[{$locale}]" : null,
        'lang' => $locale,
        'data-locale-control' => $locale,
        'aria-label' => $label ? "$label ({$locales[$locale]})" : $locales[$locale],
    ]));

    $columns = [2 => '@md/translatable:grid-cols-2', 3 => '@xl/translatable:grid-cols-3', 4 => '@3xl/translatable:grid-cols-4'];
    $dot = 'size-1.5 shrink-0 rounded-full data-[state=filled]:bg-success data-[state=needed]:bg-warning data-[state=empty]:ring-1 data-[state=empty]:ring-muted-foreground/60 data-[state=empty]:ring-inset';
    $copyText = __('dashboard.forms.translatable.copy_from', ['language' => $locales[$primary]]);
    $needed = $required ? $primary : '';
@endphp

<fieldset x-data="translatable" data-primary="{{ $primary }}" data-needed="{{ $needed }}" data-errors="{{ implode(' ', $errorLocales) }}"
          data-text-filled="{{ __('dashboard.forms.translatable.filled') }}" data-text-empty="{{ __('dashboard.forms.translatable.empty') }}"
          x-on:input="refresh" x-on:change="refresh"
          @if ($hint) aria-describedby="{{ $groupId }}-hint" @endif
          {{ $attributes->only('class')->class('@container/translatable min-w-0 space-y-1.5') }}>
    @if ($label)
        <legend class="mb-1.5 inline-flex items-baseline gap-1 text-sm font-medium text-foreground">
            {{ $label }}
            @if ($required)
                <span aria-hidden="true" class="text-danger-ink">*</span>
            @elseif ($optional)
                <span class="font-normal text-muted-foreground">({{ __('dashboard.forms.optional') }})</span>
            @endif
        </legend>
    @endif

    @if ($layout === 'tabs')
        @php
            $tabs = collect($locales)->mapWithKeys(fn ($localeName, $locale) => [$locale => [
                'label' => new \Illuminate\Support\HtmlString(
                    '<span data-locale="'.e($locale).'" x-bind:data-state="stateOf($el.dataset.locale)" data-state="empty" class="'.$dot.'" aria-hidden="true"></span>'
                    .'<span>'.e($localeName).'</span>'
                    .'<span class="sr-only" data-locale="'.e($locale).'" x-text="statusText($el.dataset.locale)"></span>'
                ),
                'dot' => in_array($locale, $errorLocales, true) ? 'danger' : null,
                'dot-label' => __('dashboard.forms.translatable.error'),
            ]])->all();
        @endphp
        <x-navigation.tabs variant="pills" :label="__('dashboard.forms.translatable.languages')" :selected="$shown" :tabs="$tabs" x-model="shownLocale">
            @foreach ($locales as $locale => $localeName)
                <x-navigation.tab-panel :name="$locale" class="space-y-1.5">
                    @include('partials.forms.translatable-control', ['tag' => false])
                </x-navigation.tab-panel>
            @endforeach
        </x-navigation.tabs>
    @else
        <div @class(['grid gap-3', $columns[count($locales)] ?? '' => $layout === 'side'])>
            @foreach ($locales as $locale => $localeName)
                <div class="min-w-0 space-y-1.5">
                    @include('partials.forms.translatable-control', ['tag' => true])
                </div>
            @endforeach
        </div>
    @endif

    @if ($hint)
        <x-forms.hint :id="$groupId.'-hint'">{{ $hint }}</x-forms.hint>
    @endif
</fieldset>
