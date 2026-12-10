/**
 * Tabs — `x-data="tabs"` (<x-navigation.tabs>).
 *
 * WAI-ARIA tabs with automatic activation: ← → (or ↑ ↓) and Home / End
 * select the neighbouring tab and move focus to it; one tab stop for the
 * whole list. The selection is bindable (x-modelable="selected", so
 * wire:model / x-model work) and, with data-url="key", kept in the query
 * string. A highlight slides under (underline) or behind (pills) the
 * selected tab; the list scrolls sideways on narrow screens and keeps the
 * selected tab in view.
 *
 * Link tabs (data-links: every tab is an <a>) only get the highlight.
 */
export default () => ({
    selected: null,
    urlKey: null,
    links: false,
    panelled: false,
    placed: false,
    indicatorStyle: {},
    resizeObserver: null,

    tab: {
        ':aria-selected'() {
            return String(this.isSelected(this.$el.dataset.tab));
        },
        ':tabindex'() {
            return this.isSelected(this.$el.dataset.tab) ? '0' : '-1';
        },
        '@click'() {
            this.select(this.$el.dataset.tab);
        },
        '@keydown'(event) {
            this.onKeydown(event);
        },
        ':id'() {
            return this.tabId(this.$el.dataset.tab);
        },
        // Tabs used as a filter have no panels: nothing to point at.
        ':aria-controls'() {
            return this.panelled ? this.panelId(this.$el.dataset.tab) : null;
        },
    },

    panel: {
        ':id'() {
            return this.panelId(this.$el.dataset.panel);
        },
        ':aria-labelledby'() {
            return this.tabId(this.$el.dataset.panel);
        },
        'x-show'() {
            return this.isSelected(this.$el.dataset.panel);
        },
    },

    init() {
        const { selected, url, links } = this.$el.dataset;
        this.urlKey = url || null;
        this.links = links !== undefined;
        this.panelled = this.$el.querySelector('[data-panel]') !== null;

        const fromUrl = this.urlKey ? new URL(location.href).searchParams.get(this.urlKey) : null;
        if (fromUrl && this.names().includes(fromUrl)) this.selected = fromUrl;
        else if (this.selected === null || this.selected === '') this.selected = selected;

        this.$watch('selected', (name) => {
            this.syncUrl(name);
            this.$nextTick(() => this.place());
        });

        this.resizeObserver = new ResizeObserver(() => this.place());
        this.resizeObserver.observe(this.$refs.list);
        this.$nextTick(() => this.place());
    },

    destroy() {
        this.resizeObserver?.disconnect();
    },

    names() {
        return this.tabs().map((tab) => tab.dataset.tab);
    },

    tabs() {
        return [...this.$refs.list.querySelectorAll('[data-tab]')];
    },

    isSelected(name) {
        return this.selected !== null && String(this.selected) === String(name);
    },

    select(name) {
        this.selected = name;
    },

    onKeydown(event) {
        const tabs = this.tabs().filter((tab) => !tab.disabled);
        const index = tabs.indexOf(event.currentTarget);
        const moves = {
            ArrowRight: index + 1,
            ArrowDown: index + 1,
            ArrowLeft: index - 1,
            ArrowUp: index - 1,
            Home: 0,
            End: tabs.length - 1,
        };
        if (!(event.key in moves)) return;

        event.preventDefault();
        const next = tabs[(moves[event.key] + tabs.length) % tabs.length];
        this.select(next.dataset.tab);
        next.focus();
    },

    syncUrl(name) {
        if (!this.urlKey) return;
        const url = new URL(location.href);
        url.searchParams.set(this.urlKey, name);
        history.replaceState(history.state, '', url);
    },

    /** The sliding highlight follows the selected tab; the list scrolls it into view. */
    place() {
        const list = this.$refs.list;
        const tab = list.querySelector(`[data-tab="${CSS.escape(this.selected ?? '')}"]`);
        if (!tab) return;

        this.indicatorStyle = { width: `${tab.offsetWidth}px`, transform: `translateX(${tab.offsetLeft}px)` };
        requestAnimationFrame(() => (this.placed = true));

        const left = tab.offsetLeft - list.scrollLeft;
        if (left < 0) list.scrollLeft += left - 8;
        else if (left + tab.offsetWidth > list.clientWidth)
            list.scrollLeft += left + tab.offsetWidth - list.clientWidth + 8;
    },

    tabId(name) {
        return `${this.$id('tabs')}-tab-${name}`;
    },

    panelId(name) {
        return `${this.$id('tabs')}-panel-${name}`;
    },

    /** The first placement jumps; later ones slide. */
    get indicatorAttr() {
        return this.placed ? '' : null;
    },
});
