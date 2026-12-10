{{--
    Valoarea unui câmp, doar de citit (contul cu rolul „Doar vizualizare”): etichetă și text, fără niciun control.
    Variabile: $field (App\Admin\Fields\Field), $value (valoarea din starea formularului).
    Textul formatat se arată ca text simplu: nimic din el nu ajunge ca HTML în pagină.
--}}
@php
    use App\Admin\Fields\Field;
    use App\Dashboard\Forms\Translatable;

    $none = __('admin.readonly.empty');
    $options = in_array($field->type, ['select', 'multiple'], true) ? $field->resolvedOptions() : [];

    // Textele pe limbi: limba → text (gol unde nu e completat); doar textul formatat trece prin plainText.
    $rich = $field->control === 'rich';
    $texts = static fn (mixed $value): array => collect(Translatable::locales())
        ->map(static function (string $name, string $locale) use ($value, $rich): string {
            $text = (string) (((array) $value)[$locale] ?? '');

            return $rich ? Field::plainText($text) : trim($text);
        })->all();
@endphp

@switch ($field->type)
    @case('search-preview')
    @case('review')
        @break

    @case('translatable')
        <x-data-display.description-item :term="$field->displayLabel()">
            @include('admin.fields.readonly-texts', ['texts' => $texts($value)])
        </x-data-display.description-item>
        @break

    @case('image')
        <x-data-display.description-item :term="$field->displayLabel()">
            @if ($value['url'] ?? null)
                <img src="{{ $value['url'] }}" alt="" class="max-h-48 max-w-full rounded-md border bg-subtle object-contain" loading="lazy">
                <div class="mt-2">@include('admin.fields.readonly-texts', ['texts' => $texts($value['alt'] ?? [])])</div>
            @else
                <span class="text-muted-foreground">{{ $none }}</span>
            @endif
        </x-data-display.description-item>
        @break

    @case('toggle')
        <x-data-display.description-item :term="$field->displayLabel()">{{ $value ? __('dashboard.tables.yes') : __('dashboard.tables.no') }}</x-data-display.description-item>
        @break

    @case('select')
        <x-data-display.description-item :term="$field->displayLabel()">
            @if (filled($value)) {{ $options[$value] ?? $value }} @else <span class="text-muted-foreground">{{ $none }}</span> @endif
        </x-data-display.description-item>
        @break

    @case('pick')
        <x-data-display.description-item :term="$field->displayLabel()">
            @if (filled($value))
                <span class="flex items-center gap-2.5">
                    @include('admin.fields.swatch', ['swatch' => $field->swatchFor((string) $value), 'size' => 'sm'])
                    {{ $field->resolvedOptions()[$value] ?? $value }}
                </span>
            @else
                <span class="text-muted-foreground">{{ $none }}</span>
            @endif
        </x-data-display.description-item>
        @break

    @case('multiple')
        <x-data-display.description-item :term="$field->displayLabel()">
            @forelse ((array) $value as $item)
                <span class="block">{{ $options[$item] ?? $item }}</span>
            @empty
                <span class="text-muted-foreground">{{ $none }}</span>
            @endforelse
        </x-data-display.description-item>
        @break

    @case('lines')
        <x-data-display.description-item :term="$field->displayLabel()">
            @forelse ((array) $value as $row)
                <div class="mb-2 last:mb-0">@include('admin.fields.readonly-texts', ['texts' => $texts($row)])</div>
            @empty
                <span class="text-muted-foreground">{{ $none }}</span>
            @endforelse
        </x-data-display.description-item>
        @break

    @case('faqs')
        <x-data-display.description-item :term="$field->displayLabel()">
            @forelse ((array) $value as $row)
                <div class="mb-4 space-y-2 last:mb-0">
                    <p class="text-xs text-muted-foreground">{{ __('admin.faq.item', ['number' => $loop->iteration]) }}</p>
                    @include('admin.fields.readonly-texts', ['texts' => $texts($row['question'] ?? [])])
                    @include('admin.fields.readonly-texts', ['texts' => $texts($row['answer'] ?? [])])
                </div>
            @empty
                <span class="text-muted-foreground">{{ $none }}</span>
            @endforelse
        </x-data-display.description-item>
        @break

    @case('list')
        <x-data-display.description-item :term="$field->displayLabel()">
            @forelse ((array) $value as $row)
                <x-data-display.description-list layout="stacked" class="mb-3 rounded-lg border bg-subtle p-4 last:mb-0">
                    @foreach ($field->fields as $sub)
                        @include('admin.fields.readonly', ['field' => $sub, 'value' => $row[$sub->name] ?? null])
                    @endforeach
                </x-data-display.description-list>
            @empty
                <span class="text-muted-foreground">{{ $none }}</span>
            @endforelse
        </x-data-display.description-item>
        @break

    @default
        <x-data-display.description-item :term="$field->displayLabel()">
            @if (filled($value)) <span class="whitespace-pre-line">{{ $value }}</span> @else <span class="text-muted-foreground">{{ $none }}</span> @endif
        </x-data-display.description-item>
@endswitch
