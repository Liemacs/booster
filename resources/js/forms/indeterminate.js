/**
 * Indeterminate checkbox — `x-data="indeterminate"`: the mixed state is a
 * DOM property only (there is no HTML attribute for it), so it is set here.
 */
export default () => ({
    init() {
        this.$el.indeterminate = true;
    },
});
