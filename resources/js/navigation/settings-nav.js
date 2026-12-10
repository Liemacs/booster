/**
 * Settings nav — `x-data="settingsNav"` (<x-navigation.settings-nav>). On
 * narrow screens the pages are a row that scrolls sideways: the current
 * one is brought into view instead of being left past the edge.
 */
export default () => ({
    init() {
        const current = this.$el.querySelector('[data-current]');
        if (!current || this.$el.scrollWidth <= this.$el.clientWidth) return;

        const row = this.$el.getBoundingClientRect();
        const item = current.getBoundingClientRect();
        this.$el.scrollLeft += item.left - row.left - (row.width - item.width) / 2;
    },
});
