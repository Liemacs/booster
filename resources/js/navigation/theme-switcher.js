/**
 * Theme switcher — `x-data="themeSwitcher"` (<x-navigation.theme-switcher>,
 * the theme row of <x-navigation.user-menu>).
 *
 * `mode` reads and writes $store.theme: set it (x-model="mode" on a
 * segmented control, or the themeOption buttons) and the page changes at
 * once, the cookie keeps it for the next page. Every switcher on the page
 * shows the same choice.
 */
export default () => ({
    get mode() {
        return this.$store.theme.mode;
    },

    set mode(value) {
        if (value && value !== this.$store.theme.mode) this.$store.theme.set({ mode: value });
    },

    /** A button with data-mode="light|dark|system" (role="menuitemradio" in a menu). */
    themeOption: {
        ':aria-checked'() {
            return String(this.$store.theme.mode === this.$el.dataset.mode);
        },
        '@click'() {
            this.mode = this.$el.dataset.mode;
        },
    },
});
