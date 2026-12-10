/**
 * Date range picker — `x-data="dateRangePicker"` (<x-forms.date-range-picker>).
 *
 * The value is { start, end } ("YYYY-MM-DD" strings), bound with
 * wire:model / x-model to an array property ['start' => …, 'end' => …].
 * The first day picked starts the range, the second ends it (in either
 * order) and applies it; while choosing, the days up to the pointer are
 * highlighted. Presets (Today, Last 7 days…) apply at once.
 */
import * as dates from '../core/dates';
import { calendar } from './calendar';

const PRESETS = {
    today: (today) => [today, today],
    yesterday: (today) => [dates.addDays(today, -1), dates.addDays(today, -1)],
    last_7_days: (today) => [dates.addDays(today, -6), today],
    last_30_days: (today) => [dates.addDays(today, -29), today],
    this_month: (today) => [dates.startOfMonth(today), today],
    last_month: (today) => {
        const previous = dates.addMonths(dates.startOfMonth(today), -1);
        return [previous, dates.endOfMonth(previous)];
    },
    this_year: (today) => [new Date(Date.UTC(today.getUTCFullYear(), 0, 1)), today],
};

export default () =>
    calendar({
        range: { start: null, end: null },
        pending: null,
        hover: null,

        setup() {
            const { start, end } = this.$el.dataset;
            if (start && end && !this.start) this.range = { start, end };
        },

        get start() {
            return dates.parse(this.range?.start);
        },

        get end() {
            return dates.parse(this.range?.end);
        },

        initialDate() {
            return this.start;
        },

        dayState(day) {
            // While choosing: from the first pick to the day under the pointer.
            const [from, to] = this.pending
                ? [this.pending, this.hover ?? this.pending].sort((a, b) => a - b)
                : [this.start, this.end];

            if (!from || !to) return {};

            return {
                selected: dates.sameDay(day, from) || dates.sameDay(day, to),
                inRange: day >= from && day <= to,
                rangeStart: dates.sameDay(day, from),
                rangeEnd: dates.sameDay(day, to),
            };
        },

        choose(day) {
            if (!this.pending) {
                this.pending = day;
                this.hover = day;
                return;
            }

            this.apply(...[this.pending, day].sort((a, b) => a - b));
        },

        onHover(day) {
            if (this.pending && day) this.hover = day;
        },

        /** Arrow keys preview the range like the pointer does. */
        onFocusMove(day) {
            if (this.pending) this.hover = day;
        },

        apply(from, to) {
            this.range = { start: dates.iso(from), end: dates.iso(to) };
            this.pending = null;
            this.hover = null;
            this.close();
        },

        preset(event) {
            const [from, to] = PRESETS[event.currentTarget.dataset.preset](dates.today());
            this.apply(dates.clamp(from, this.min, this.max), dates.clamp(to, this.min, this.max));
        },

        onClose() {
            this.pending = null;
            this.hover = null;
        },

        clear() {
            this.range = { start: null, end: null };
            this.close();
        },

        get display() {
            if (!this.start || !this.end) return '';

            const formatter = new Intl.DateTimeFormat(dates.locale(), { dateStyle: 'medium', timeZone: 'UTC' });
            return formatter.formatRange(this.start, this.end);
        },

        get hasValue() {
            return !!(this.start && this.end);
        },

        get choosingEnd() {
            return !!this.pending;
        },

        get hiddenStart() {
            return this.range?.start ?? '';
        },

        get hiddenEnd() {
            return this.range?.end ?? '';
        },
    });
