/**
 * Calendar base for <x-forms.date-picker> and <x-forms.date-range-picker>:
 * a button that opens a floating panel with one or two month grids.
 *
 * Grid keyboard (roving focus on the day buttons): ← → one day, ↑ ↓ one
 * week, Home / End start and end of the week, PageUp / PageDown one month
 * (with Shift: one year), Enter / Space choose, Escape closes and returns
 * to the button. Days outside data-min / data-max are disabled. Names and
 * the first day of the week follow the page's language.
 */
import * as dates from '../core/dates';
import { extend, floating } from '../core/floating';
import { afterPaint } from '../core/focus';

const WIDE = '(min-width: 640px)';

export function calendar(component) {
    const base = {
        // Not "month": the grid's x-for variable of that name would shadow it inside the template.
        firstMonth: null,
        focusDate: null,
        panelEl: null,
        buttonEl: null,
        monthsShown: 1,
        wantedMonths: 1,
        min: null,
        max: null,
        firstDay: 1,
        weekdayNames: [],

        init() {
            const { min, max, months } = this.$el.dataset;
            this.min = dates.parse(min);
            this.max = dates.parse(max);
            this.wantedMonths = Number(months) || 1;
            this.firstDay = dates.firstDayOfWeek();
            this.weekdayNames = dates.weekdays(this.firstDay);
            // Kept here: methods called from a day re-render that day, and $refs follow the element that called.
            this.panelEl = this.$el.querySelector('[x-ref="panel"]');
            this.buttonEl = this.$el.querySelector('[x-ref="button"]');
            this.initFloating();
            this.setup?.();
        },

        destroy() {
            this.destroyFloating();
        },

        get anchor() {
            return this.buttonEl;
        },

        /** The months on screen, each with its 6 weeks of day cells. */
        get months() {
            if (!this.firstMonth) return [];

            return Array.from({ length: this.monthsShown }, (_, index) => {
                const month = dates.addMonths(this.firstMonth, index);
                const label = dates.format(month, { month: 'long', year: 'numeric' });

                return {
                    // Keyed by position: the month blocks (and their arrow buttons) stay, only the days change.
                    key: index,
                    first: index === 0,
                    last: index === this.monthsShown - 1,
                    labelId: `${this.$id('calendar')}-${index}`,
                    label: label.charAt(0).toUpperCase() + label.slice(1),
                    weeks: dates.monthGrid(month, this.firstDay).map((week) => ({
                        key: dates.iso(week[0]),
                        days: week.map((day) => this.cell(day, month)),
                    })),
                };
            });
        },

        cell(day, month) {
            const inMonth = dates.sameMonth(day, month);
            // With two months side by side, the neighbours' days would appear twice.
            const hidden = !inMonth && this.monthsShown > 1;
            const disabled = !this.selectable(day);
            const state = this.dayState(day);

            return {
                iso: dates.iso(day),
                number: day.getUTCDate(),
                label: dates.format(day, { dateStyle: 'full' }),
                hidden,
                disabled,
                tabindex: dates.sameDay(day, this.focusDate) && inMonth ? '0' : '-1',
                outside: inMonth ? null : '',
                today: dates.sameDay(day, dates.today()) ? 'date' : null,
                selected: state.selected ? '' : null,
                ariaSelected: state.selected ? 'true' : 'false',
                inRange: state.inRange ? '' : null,
                rangeStart: state.rangeStart ? '' : null,
                rangeEnd: state.rangeEnd ? '' : null,
            };
        },

        selectable(day) {
            return !(this.min && day < this.min) && !(this.max && day > this.max);
        },

        /** Opens on the chosen day (or today), clamped to min / max. */
        openAt(date) {
            this.monthsShown = this.wantedMonths > 1 && matchMedia(WIDE).matches ? this.wantedMonths : 1;
            this.focusDate = dates.clamp(date ?? dates.today(), this.min, this.max);
            this.firstMonth = dates.startOfMonth(this.focusDate);
            this.open = true;
            afterPaint(() => this.focusDay());
        },

        toggle() {
            if (this.open) this.close();
            else this.openAt(this.initialDate());
        },

        close({ returnFocus = true } = {}) {
            if (!this.open) return;
            this.open = false;
            this.onClose?.();
            if (returnFocus) this.buttonEl.focus();
        },

        /** Escape closes the calendar only — not the modal it may sit in. */
        escape(event) {
            if (!this.open) return;
            event.preventDefault();
            event.stopPropagation();
            this.close();
        },

        /** Tabbing out of the button + calendar pair closes it. */
        focusOut(event) {
            const next = event.relatedTarget;
            if (this.open && next && !this.$root.contains(next)) this.close({ returnFocus: false });
        },

        focusDay() {
            if (!this.open) return;
            this.panelEl.querySelector(`[data-date="${dates.iso(this.focusDate)}"]`)?.focus();
        },

        moveFocus(date) {
            const next = dates.clamp(date, this.min, this.max);
            const last = dates.addMonths(this.firstMonth, this.monthsShown - 1);

            if (next < this.firstMonth) this.firstMonth = dates.startOfMonth(next);
            else if (next > dates.endOfMonth(last))
                this.firstMonth = dates.addMonths(dates.startOfMonth(next), -(this.monthsShown - 1));

            this.focusDate = next;
            this.onFocusMove?.(next);
            this.$nextTick(() => this.focusDay());
        },

        showMonth(step) {
            this.firstMonth = dates.addMonths(this.firstMonth, step);
            this.focusDate = dates.clamp(dates.addMonths(this.focusDate, step), this.min, this.max);
        },

        previousMonth() {
            this.showMonth(-1);
        },

        nextMonth() {
            this.showMonth(1);
        },

        onGridKeydown(event) {
            const focus = this.focusDate;
            const moves = {
                ArrowLeft: () => dates.addDays(focus, -1),
                ArrowRight: () => dates.addDays(focus, 1),
                ArrowUp: () => dates.addDays(focus, -7),
                ArrowDown: () => dates.addDays(focus, 7),
                Home: () => dates.startOfWeek(focus, this.firstDay),
                End: () => dates.addDays(dates.startOfWeek(focus, this.firstDay), 6),
                PageUp: () => dates.addMonths(focus, event.shiftKey ? -12 : -1),
                PageDown: () => dates.addMonths(focus, event.shiftKey ? 12 : 1),
            };

            const move = moves[event.key];
            if (!move) return;

            event.preventDefault();
            this.moveFocus(move());
        },

        /** Clicked or Enter/Space on a day. */
        pickDay(event) {
            const day = dates.parse(event.currentTarget.dataset.date);
            if (!day || !this.selectable(day)) return;

            this.focusDate = day;
            this.choose(day);
        },

        hoverDay(event) {
            this.onHover?.(dates.parse(event.currentTarget.dataset.date));
        },
    };

    return extend(floating(), base, component);
}
