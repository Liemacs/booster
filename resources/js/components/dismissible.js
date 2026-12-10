/**
 * Dismissible — `x-data="dismissible"`: an element the user can close
 * (pair with x-show="open"; the close button calls dismiss).
 */
export default () => ({
    open: true,

    dismiss() {
        this.open = false;
        this.$dispatch('dismissed');
    },
});
