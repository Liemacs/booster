/**
 * Header — `x-data="appHeader"` (<x-navigation.header>).
 *
 * Marks itself scrolled (data-scrolled: the hairline under it) once the
 * page moves under it. Its search button asks for the command palette
 * with the `dashboard:command-palette` window event; the palette itself
 * listens for ⌘K / Ctrl K and "/" (on every page, with or without a header).
 */
export default () => ({
    scrolled: false,
    onScroll: null,

    init() {
        this.onScroll = () => {
            const scrolled = window.scrollY > 0;
            if (scrolled !== this.scrolled) this.scrolled = scrolled;
        };
        this.onScroll();
        window.addEventListener('scroll', this.onScroll, { passive: true });
    },

    destroy() {
        window.removeEventListener('scroll', this.onScroll);
    },

    get scrolledAttr() {
        return this.scrolled ? '' : null;
    },

    /** Phones: the menu button opens the sidebar drawer. */
    openMenu() {
        this.$store.shell.openDrawer();
    },

    get menuExpanded() {
        return String(this.$store.shell.drawer);
    },

    openPalette() {
        window.dispatchEvent(new CustomEvent('dashboard:command-palette', { detail: { trigger: this.$el } }));
    },
});
