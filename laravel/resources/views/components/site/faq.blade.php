{{--
    Întrebările frecvente, pe una sau două coloane; apar doar cele traduse în limba paginii.
        <x-site.faq :faqs="$page->faqs" class="faq" id="faq-title" :eyebrow="…" :title="…" :columns="2" />
--}}
@props(['faqs', 'anchor' => null, 'id' => 'faq-title', 'eyebrow' => null, 'title' => null, 'columns' => 1, 'listClass' => 'sp-faq__list'])

@php
    $items = collect($faqs)->filter(fn ($faq) => filled($faq->tr('question')) && filled($faq->tr('answer')))->values();
@endphp

@if ($items->isNotEmpty())
    <section {{ $attributes->class('container') }} @if ($anchor) id="{{ $anchor }}" @endif aria-labelledby="{{ $id }}">
        <x-site.section-head :$id :$eyebrow :$title />
        @if ($columns > 1)
            <div class="faq__columns">
                @foreach ($items->split($columns) as $column)
                    <div class="faq__column">
                        @foreach ($column as $faq)
                            <x-site.faq-item :$faq :open="$loop->first && $loop->parent->first" />
                        @endforeach
                    </div>
                @endforeach
            </div>
        @else
            <div class="{{ $listClass }}">
                @foreach ($items as $faq)
                    <x-site.faq-item :$faq :open="$loop->first" />
                @endforeach
            </div>
        @endif
    </section>
@endif
