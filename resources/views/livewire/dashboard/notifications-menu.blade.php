@php
    $tones = [
        'neutral' => 'bg-muted text-muted-foreground',
        'primary' => 'bg-primary-soft text-primary-ink',
        'success' => 'bg-success-soft text-success-ink',
        'warning' => 'bg-warning-soft text-warning-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
        'info' => 'bg-info-soft text-info-ink',
    ];
    $badge = $unread > 9 ? '9+' : (string) $unread;
@endphp

<div x-data="notificationsMenu" data-unread="{{ $unread }}" data-total="{{ $total }}" wire:poll.60s="refresh"
     data-label="{{ __('dashboard.notifications.label') }}" data-label-unread="{{ __('dashboard.notifications.label_unread') }}"
     data-removed="{{ __('dashboard.notifications.removed') }}" data-cleared="{{ __('dashboard.notifications.cleared') }}"
     data-undo="{{ __('dashboard.notifications.undo') }}" data-all-read="{{ __('dashboard.notifications.all_read') }}"
     class="inline-flex">
    <x-overlays.popover align="end" width="w-[min(24rem,calc(100vw-1rem))]" :padded="false">
        <x-slot:trigger>
            <button type="button" x-bind:aria-label="bellLabel" x-tooltip="{{ __('dashboard.notifications.label') }}"
                    aria-label="{{ $unread ? trans_choice('dashboard.notifications.label_unread', $unread) : __('dashboard.notifications.label') }}"
                    class="relative grid size-11 place-items-center rounded-md text-muted-foreground transition-colors duration-fast hover:bg-subtle md:size-9 hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring">
                <x-ui.icon name="notifications" size="lg" />
                <span aria-hidden="true" x-show="unread > 0" x-text="badge" @unless ($unread) style="display: none" @endunless
                      class="absolute end-1 top-1 grid h-4 min-w-4 place-items-center rounded-full bg-danger px-1 text-3xs leading-none font-semibold text-danger-foreground tabular-nums ring-2 ring-background">{{ $badge }}</span>
            </button>
        </x-slot:trigger>

        <div class="flex items-center gap-2 border-b px-4 py-3">
            <h2 class="text-sm font-semibold">{{ __('dashboard.notifications.label') }}</h2>
            <span x-show="unread > 0" x-text="unreadText" @unless ($unread) style="display: none" @endunless
                  class="text-xs text-muted-foreground" data-template="{{ __('dashboard.notifications.unread') }}">{{ trans_choice('dashboard.notifications.unread', $unread) }}</span>
            <button type="button" x-show="unread > 0" x-on:click="markAll" @unless ($unread) style="display: none" @endunless
                    class="ms-auto rounded-xs text-xs font-medium text-primary-ink hover:underline focus-visible:outline-2 focus-visible:outline-ring">
                {{ __('dashboard.notifications.mark_all') }}
            </button>
        </div>

        <div x-show="! empty" @if (! $total) style="display: none" @endif class="max-h-[min(28rem,65dvh)] overflow-y-auto overscroll-contain">
            @foreach ($groups as $day => $notifications)
                <section wire:key="day-{{ $day }}" data-ids="{{ $notifications->pluck('id')->implode(',') }}" x-show="hasVisible($el.dataset.ids)">
                    <h3 class="sticky top-0 z-10 bg-popover/95 px-4 pt-3 pb-1 text-xs font-medium text-muted-foreground backdrop-blur-sm">{{ __("dashboard.notifications.$day") }}</h3>
                    <ul role="list">
                        @foreach ($notifications as $notification)
                            <li wire:key="notification-{{ $notification->id }}" x-data="notificationItem" data-id="{{ $notification->id }}"
                                @unless ($notification->isRead()) data-unread @endunless x-show="! gone" x-collapse>
                                <div class="group/notification relative flex gap-3 px-4 py-3 transition-colors duration-fast hover:bg-subtle">
                                    @if ($notification->actorName)
                                        <x-ui.avatar :name="$notification->actorName" :src="$notification->actorAvatar" size="md" decorative class="mt-0.5" />
                                    @else
                                        <span aria-hidden="true" @class(['mt-0.5 grid size-8 shrink-0 place-items-center rounded-full', $tones[$notification->tone]])>
                                            <x-ui.icon :name="$notification->icon ?? 'notifications'" />
                                        </span>
                                    @endif

                                    <div class="min-w-0 flex-1">
                                        <p class="pe-12 text-sm leading-snug" x-bind:class="read ? 'text-foreground/80' : 'font-medium text-foreground'">
                                            @if ($notification->url)
                                                <a href="{{ $notification->url }}" x-on:click="follow($event)" class="outline-none after:absolute after:inset-0 focus-visible:underline">{{ $notification->title }}</a>
                                            @else
                                                {{ $notification->title }}
                                            @endif
                                        </p>
                                        @if ($notification->body)
                                            <p class="mt-0.5 line-clamp-2 text-sm text-muted-foreground">{{ $notification->body }}</p>
                                        @endif
                                        <time datetime="{{ $notification->createdAt->toIso8601String() }}" x-tooltip="{{ \App\Dashboard\Support\Format::dateTime($notification->createdAt) }}"
                                              class="relative mt-1 inline-block text-xs text-muted-foreground">{{ \App\Dashboard\Support\Format::relative($notification->createdAt) }}</time>
                                    </div>

                                    <span aria-hidden="true" x-show="! read" @if ($notification->isRead()) style="display: none" @endif
                                          class="absolute end-4 top-4 size-2 rounded-full bg-primary transition-opacity group-hover/notification:opacity-0 group-focus-within/notification:opacity-0"></span>

                                    <div class="absolute end-2 top-2 z-10 flex gap-0.5 opacity-0 transition-opacity duration-fast group-hover/notification:opacity-100 group-focus-within/notification:opacity-100 pointer-coarse:opacity-100">
                                        <button type="button" x-on:click="toggleRead" x-bind:aria-label="readLabel" x-bind:data-tooltip="readLabel"
                                                data-mark-read="{{ __('dashboard.notifications.mark_read') }}" data-mark-unread="{{ __('dashboard.notifications.mark_unread') }}"
                                                class="grid size-7 place-items-center rounded-md bg-popover text-muted-foreground shadow-xs ring-1 ring-border transition-colors hover:text-foreground">
                                            <x-ui.icon name="check" size="sm" x-show="! read" />
                                            <x-ui.icon name="eye-off" size="sm" x-show="read" x-cloak />
                                        </button>
                                        <button type="button" x-on:click="remove" aria-label="{{ __('dashboard.notifications.remove') }}: {{ $notification->title }}"
                                                data-tooltip="{{ __('dashboard.notifications.remove') }}"
                                                class="grid size-7 place-items-center rounded-md bg-popover text-muted-foreground shadow-xs ring-1 ring-border transition-colors hover:text-danger-ink">
                                            <x-ui.icon name="x" size="sm" />
                                        </button>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        <div x-show="empty" @if ($total) style="display: none" @endif class="px-6 py-10 text-center">
            <span class="mx-auto grid size-10 place-items-center rounded-full bg-muted text-muted-foreground"><x-ui.icon name="bell-off" size="lg" /></span>
            <p class="mt-3 text-sm font-medium">{{ __('dashboard.notifications.empty_title') }}</p>
            <p class="mt-1 text-sm text-muted-foreground">{{ __('dashboard.notifications.empty_body') }}</p>
        </div>

        <div x-show="! empty" @if (! $total) style="display: none" @endif class="flex items-center border-t px-2 py-1.5">
            <x-ui.button size="sm" variant="ghost" icon="trash" :loading="false" x-on:click="clearAll">{{ __('dashboard.notifications.clear_all') }}</x-ui.button>
        </div>
    </x-overlays.popover>
</div>
