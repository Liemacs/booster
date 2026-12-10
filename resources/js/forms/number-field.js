/**
 * Number field — `x-data="numberField"` around <x-forms.number>: − / +
 * steppers that respect min, max and step, and no accidental changes from
 * the mouse wheel while the input is focused.
 */
export default () => ({
    value: null,

    init() {
        const input = this.$refs.number;
        const sync = () => (this.value = input.value === '' ? null : Number(input.value));

        sync();
        input.addEventListener('input', sync);
        input.addEventListener('change', sync);
        input.addEventListener(
            'wheel',
            (event) => {
                if (document.activeElement === input) event.preventDefault();
            },
            { passive: false },
        );
    },

    increment() {
        this.step('stepUp');
    },

    decrement() {
        this.step('stepDown');
    },

    step(direction) {
        const input = this.$refs.number;

        if (input.value === '') input.value = input.min !== '' ? input.min : '0';
        else input[direction]();

        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    },

    get atMin() {
        const min = this.$refs.number.min;
        return min !== '' && this.value !== null && this.value <= Number(min);
    },

    get atMax() {
        const max = this.$refs.number.max;
        return max !== '' && this.value !== null && this.value >= Number(max);
    },
});
