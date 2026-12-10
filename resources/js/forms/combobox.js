/**
 * Combobox — `x-data="combobox"` (<x-forms.combobox>): one value, picked by
 * typing. The input shows the chosen option's label; what is typed only
 * filters, so leaving the field without picking restores the label.
 * Bound with wire:model / x-model (x-modelable="value").
 *
 * With server search (data-search) the chosen option may not be among the
 * current results: its label is remembered, and data-display gives it on
 * the first render.
 */
import { listbox } from './listbox';

export default () =>
    listbox({
        value: null,
        display: '',

        setup() {
            const { value, display } = this.$el.dataset;
            if (value !== undefined && this.value === null) this.value = value;
            this.display = display ?? '';

            this.$nextTick(() => this.syncLabel());
            this.$watch('value', () => this.syncLabel());
        },

        isSelected(value) {
            return this.value !== null && this.value !== '' && String(this.value) === String(value);
        },

        /** The label of the current value, shown in the input when not typing. */
        syncLabel() {
            const option = this.options().find((item) => this.isSelected(item.dataset.value));
            if (option) this.display = option.dataset.label;
            else if (this.value === null || this.value === '') this.display = '';

            if (document.activeElement !== this.$refs.input || !this.open) this.query = '';
            this.$refs.input.value = this.display;
        },

        choose(value) {
            const option = this.options().find((item) => item.dataset.value === String(value));
            this.display = option?.dataset.label ?? String(value);
            this.value = value;
            this.query = '';
            this.$refs.input.value = this.display;
            this.close();
        },

        clear() {
            this.value = null;
            this.display = '';
            this.query = '';
            this.$refs.input.value = '';
            this.focusInput();
        },

        /** Typed text that was not picked goes away; the chosen label comes back. */
        restore() {
            this.query = '';
            this.$refs.input.value = this.display;
        },

        escape() {
            this.close();
            this.restore();
        },

        onBlur() {
            this.close();
            this.restore();
        },

        get hasValue() {
            return this.value !== null && this.value !== '';
        },

        get hiddenValue() {
            return this.value ?? '';
        },
    });
