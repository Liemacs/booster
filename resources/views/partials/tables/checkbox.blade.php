{{--
    The selection checkbox of a row, or of the page. The box is 16 px; the
    input around it takes 36 px, so a finger finds it. Vars: $bind
    (rowCheckbox | pageCheckbox), $label, $key (rows).
--}}
<span class="group/check relative grid size-4 place-items-center">
    <input type="checkbox" x-bind="{{ $bind }}" aria-label="{{ $label }}" @isset($key) data-key="{{ $key }}" @endisset
           class="peer absolute -inset-2.5 z-1 cursor-pointer appearance-none rounded-md focus-visible:outline-none">
    <span aria-hidden="true"
          class="pointer-events-none size-4 rounded-xs border border-control bg-card shadow-xs transition-[background-color,border-color] duration-fast peer-checked:border-primary peer-checked:bg-primary peer-indeterminate:border-primary peer-indeterminate:bg-primary peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ring"></span>
    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true" class="pointer-events-none absolute size-3 text-primary-foreground opacity-0 group-has-checked/check:opacity-100">
        <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true" class="pointer-events-none absolute size-3 text-primary-foreground opacity-0 group-has-indeterminate/check:opacity-100">
        <path d="M4 8h8" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
    </svg>
</span>
