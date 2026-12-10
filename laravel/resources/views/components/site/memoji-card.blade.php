{{-- Cardul „postare" cu memoji pe portocaliu, ramă albă și o etichetă. --}}
@props(['name', 'label', 'size' => 326])

<span {{ $attributes->class('post-card') }} aria-hidden="true">
    <span class="post-card__media"><x-site.img name="creators/{{ $name }}" :width="$size" /></span>
    <span class="post-card__label">{{ $label }}</span>
</span>
