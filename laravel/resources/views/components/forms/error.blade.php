{{--
    Validation message under a control; referenced by its aria-describedby,
    so it is read together with the field. Fades in when it appears.
--}}
<p {{ $attributes->class('flex items-start gap-1 text-xs font-medium text-danger-ink motion-safe:animate-fade-in') }}>
    <x-ui.icon name="alert-circle" size="xs" class="mt-px" />
    <span>{{ $slot }}</span>
</p>
