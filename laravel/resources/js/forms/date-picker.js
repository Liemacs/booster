/**
 * Date picker — `x-data="datePicker"` (<x-forms.date-picker>). The value
 * is a "YYYY-MM-DD" string (or null), bound with wire:model / x-model
 * (x-modelable="value"); the button shows it in the page's language.
 */
import * as dates from '../core/dates';
import { calendar } from './calendar';

export default () =>
    calendar({
        value: null,

        setup() {
            if (this.$el.dataset.value && !this.value) this.value = this.$el.dataset.value;
        },

        initialDate() {
            return dates.parse(this.value);
        },

        dayState(day) {
            return { selected: dates.sameDay(day, dates.parse(this.value)) };
        },

        choose(day) {
            this.value = dates.iso(day);
            this.close();
        },

        pickToday() {
            const today = dates.today();
            if (this.selectable(today)) this.choose(today);
        },

        clear() {
            this.value = null;
            this.close();
        },

        get display() {
            return dates.format(dates.parse(this.value), { dateStyle: 'medium' });
        },

        get hasValue() {
            return !!dates.parse(this.value);
        },

        get todaySelectable() {
            return this.selectable(dates.today());
        },

        get hiddenValue() {
            return this.value ?? '';
        },
    });
