{{--
    The month grids of a calendar (date picker, date range picker), drawn
    by Alpine (forms/calendar.js) — wire:ignore keeps Livewire off them.
--}}
<div class="flex flex-col gap-5 sm:flex-row" wire:ignore>
    <template x-for="month in months" :key="month.key">
        <div class="w-63">
            <div class="mb-1 flex h-8 items-center gap-1">
                <button type="button" x-show="month.first" x-on:click="previousMonth" aria-label="{{ __('dashboard.forms.previous_month') }}"
                        class="grid size-8 place-items-center rounded-md text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground">
                    <x-ui.icon name="chevron-left" size="sm" />
                </button>
                <span class="flex-1 text-center text-sm font-medium" aria-live="polite" x-bind:id="month.labelId" x-text="month.label"></span>
                <button type="button" x-show="month.last" x-on:click="nextMonth" aria-label="{{ __('dashboard.forms.next_month') }}"
                        class="grid size-8 place-items-center rounded-md text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground">
                    <x-ui.icon name="chevron-right" size="sm" />
                </button>
            </div>

            <table role="grid" class="w-full border-collapse" x-bind:aria-labelledby="month.labelId">
                <thead>
                    <tr>
                        <template x-for="weekday in weekdayNames" :key="weekday.long">
                            <th scope="col" class="h-8 text-xs font-normal text-muted-foreground" x-bind:abbr="weekday.long" x-text="weekday.short"></th>
                        </template>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="week in month.weeks" :key="week.key">
                        <tr>
                            <template x-for="day in week.days" :key="day.iso">
                                <td x-bind:aria-selected="day.ariaSelected" x-bind:data-in-range="day.inRange"
                                    x-bind:data-range-start="day.rangeStart" x-bind:data-range-end="day.rangeEnd"
                                    class="p-0 text-center data-in-range:bg-primary-soft data-range-start:rounded-s-md data-range-end:rounded-e-md">
                                    <button type="button" x-show="! day.hidden" x-text="day.number"
                                            x-bind:data-date="day.iso" x-bind:tabindex="day.tabindex" x-bind:aria-label="day.label"
                                            x-bind:aria-current="day.today" x-bind:disabled="day.disabled"
                                            x-bind:data-outside="day.outside" x-bind:data-selected="day.selected"
                                            x-on:click="pickDay($event)" x-on:keydown="onGridKeydown($event)" x-on:pointerenter="hoverDay($event)"
                                            class="mx-auto grid size-9 place-items-center rounded-md text-sm tabular-nums transition-colors duration-instant hover:bg-subtle data-outside:text-muted-foreground aria-[current=date]:font-semibold aria-[current=date]:text-primary-ink data-selected:bg-primary data-selected:text-primary-foreground data-selected:hover:bg-primary-hover disabled:pointer-events-none disabled:opacity-35"></button>
                                </td>
                            </template>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </template>
</div>
