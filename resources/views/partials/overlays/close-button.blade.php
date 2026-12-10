{{-- Round × button of modals and drawers (inside an `overlay` component). --}}
<button type="button" x-on:click="requestClose" aria-label="{{ __('dashboard.overlays.close') }}" x-tooltip="{{ __('dashboard.overlays.close') }}"
        class="-me-1 grid size-8 shrink-0 place-items-center rounded-full text-muted-foreground transition-colors duration-fast hover:bg-subtle hover:text-foreground">
    <x-ui.icon name="x" size="sm" />
</button>
