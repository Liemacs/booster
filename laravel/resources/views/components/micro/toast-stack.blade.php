{{--
    Toast stack — where toasts appear: bottom right (bottom centre on
    phones). Rendered once by the layouts; it also shows the toasts
    flashed to the session for this page (Toast::flash()).
    See resources/js/micro/toasts.js for the ways to raise one.
--}}
@php
    $icons = ['success' => 'check-circle', 'info' => 'info', 'warning' => 'alert-triangle', 'danger' => 'x-circle', 'neutral' => 'bell'];
    $inks = ['success' => 'text-success-ink', 'info' => 'text-info-ink', 'warning' => 'text-warning-ink', 'danger' => 'text-danger-ink', 'neutral' => 'text-muted-foreground'];
@endphp

<section x-data="toastStack" data-initial="{{ json_encode(\App\Dashboard\Support\Toast::pullFlashed()) }}"
         aria-label="{{ __('dashboard.toasts.region') }}"
         class="pointer-events-none fixed inset-x-4 bottom-4 z-(--z-toast) flex flex-col items-center sm:inset-x-auto sm:end-4 sm:items-end">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div x-data="toastItem" class="toast-slot pointer-events-auto mt-2 w-full sm:w-96">
            <div x-ref="card" x-bind:data-tone="toast.tone"
                 class="toast relative flex touch-none select-none items-start gap-3 overflow-hidden rounded-xl border bg-popover py-3.5 ps-4 pe-10 text-sm text-popover-foreground shadow-lg">
                @foreach ($icons as $tone => $icon)
                    <span data-tone="{{ $tone }}" x-show="hasTone($el.dataset.tone)" class="mt-px shrink-0 {{ $inks[$tone] }}">
                        <x-ui.icon :name="$icon" />
                    </span>
                @endforeach

                <div class="min-w-0 flex-1">
                    <p class="font-medium" x-text="toast.title"></p>
                    <p x-show="toast.message" class="mt-0.5 text-muted-foreground" x-text="toast.message"></p>
                    <button type="button" x-show="toast.action" x-text="actionLabel" x-on:click="runAction"
                            class="mt-2 rounded-xs font-medium text-primary-ink underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-ring"></button>
                </div>

                <button type="button" x-on:click="close" aria-label="{{ __('dashboard.toasts.dismiss') }}"
                        class="absolute end-2 top-2 grid size-7 place-items-center rounded-md text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring">
                    <x-ui.icon name="x" size="sm" />
                </button>

                <span x-ref="fuse" x-show="timed" aria-hidden="true" class="toast-fuse absolute inset-x-0 bottom-0 h-0.5 origin-left rtl:origin-right"></span>
            </div>
        </div>
    </template>
</section>
