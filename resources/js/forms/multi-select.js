/**
 * Multi-select — `x-data="multiSelect"` (<x-forms.multi-select>).
 *
 * The chosen values are chips inside the field; the list stays open while
 * picking. Bound with wire:model / x-model to an array (x-modelable).
 * Backspace in the empty search removes the last chip. Values are kept as
 * strings, the way they come from the options.
 */
import { listbox } from './listbox';

export default () =>
    listbox({
        selected: [],
        max: Infinity,

        setup() {
            this.max = Number(this.$el.dataset.max) || Infinity;
            // An initial value without a model (data-selected='["a","b"]'); a model overrides it.
            if (this.$el.dataset.selected) this.selected = JSON.parse(this.$el.dataset.selected).map(String);
        },

        /** The selection as strings (a model may hand over null or numbers). */
        get values() {
            return (this.selected ?? []).map(String);
        },

        isSelected(value) {
            return this.values.includes(String(value));
        },

        get full() {
            return this.values.length >= this.max;
        },

        choose(value) {
            if (this.isSelected(value)) this.remove(value);
            else if (!this.full) this.selected = [...this.values, String(value)];

            this.query = '';
            this.$refs.input.value = '';
        },

        remove(value) {
            this.selected = this.values.filter((item) => item !== String(value));
        },

        removeLabel(value) {
            return this.$root.dataset.removeLabel.replace(':label', this.labelFor(value));
        },

        clear() {
            this.selected = [];
            this.focusInput();
        },

        onOtherKey(event) {
            if (event.key === 'Backspace' && this.query === '' && this.values.length) {
                this.remove(this.values.at(-1));
            }
        },

        get placeholder() {
            return this.values.length ? '' : this.$root.dataset.placeholder;
        },
    });
