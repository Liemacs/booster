/**
 * Sidebar — `x-data="sidebar"` (<x-navigation.sidebar>).
 *
 * Desktop: full width or a rail of icons — the collapse button or "["
 * (outside text fields) switches, and the choice goes to a cookie the
 * server reads, so the next page is drawn at the right width at once.
 * Tablet: a rail; the button (or a section) opens the full sidebar over
 * the page. Phone: a drawer from the side, opened by the header's menu
 * button ($store.shell.drawer). Opened over the page it keeps the focus
 * inside, closes on Escape, on the backdrop, on a swipe back, and when a
 * page is opened; focus returns to the button that opened it.
 *
 * Sections (items with children) open and close; the server opens the
 * one holding the current page. With in-app navigation the sidebar stays
 * on the page (x-persist) and moves its current item from <main data-nav-*>.
 */
import { drag } from '../core/drag';
import { latinKey } from '../core/keys';

const COOKIE = 'dashboard_sidebar';
const ONE_YEAR = 60 * 60 * 24 * 365;
const SWIPE_DISTANCE = 80; // px towards the edge that close the drawer
const SWIPE_SPEED = 500; // px/s

const PHONE = window.matchMedia('(max-width: 47.98rem)');
const TABLET = window.matchMedia('(min-width: 48rem) and (max-width: 63.98rem)');

function editable(target) {
    return (
        target instanceof Element &&
        !!target.closest('input, textarea, select, [contenteditable]:not([contenteditable="false"])')
    );
}

function viewport() {
    return PHONE.matches ? 'phone' : TABLET.matches ? 'tablet' : 'desktop';
}

/** `x-data="sidebarBackdrop"`: the page under the opened sidebar; a press closes it. */
export function sidebarBackdrop() {
    return {
        get open() {
            return this.$store.shell.drawer;
        },

        close() {
            this.$store.shell.closeDrawer();
        },
    };
}

export default () => ({
    collapsed: false,
    sections: {},
    screen: 'desktop',
    root: null,
    onToggle: null,
    onCollapse: null,
    onNavigated: null,
    onNavigating: null,
    onScreen: null,
    stopDrag: null,

    sectionToggle: {
        ':aria-expanded'() {
            return String(this.isOpen(this.$el.dataset.section));
        },
        '@click'() {
            this.toggleSection(this.$el.dataset.section);
        },
    },

    init() {
        this.root = this.$el;
        this.screen = viewport();
        this.collapsed = this.$el.hasAttribute('data-collapsed');
        for (const list of this.$el.querySelectorAll('ul[data-section]')) {
            this.sections[list.dataset.section] = list.hasAttribute('data-open');
        }

        // The command palette's "sidebar:toggle" action.
        this.onToggle = () => this.toggleRail();
        window.addEventListener('dashboard:sidebar-toggle', this.onToggle);
        // Settings › Appearance: { collapsed, persist } — a preview does not persist.
        this.onCollapse = (event) => this.setCollapsed(Boolean(event.detail?.collapsed), event.detail?.persist !== false);
        window.addEventListener('dashboard:sidebar-collapse', this.onCollapse);

        // In-app navigation keeps this sidebar (x-persist): the new page says which item is its own.
        this.onNavigated = () => this.markCurrent();
        this.onNavigating = () => this.closeDrawer();
        document.addEventListener('livewire:navigated', this.onNavigated);
        document.addEventListener('livewire:navigating', this.onNavigating);

        // Resized or turned: a drawer left open on a desktop closes.
        this.onScreen = () => {
            this.screen = viewport();
            if (this.screen === 'desktop') this.closeDrawer();
        };
        PHONE.addEventListener('change', this.onScreen);
        TABLET.addEventListener('change', this.onScreen);

        this.stopDrag = drag(this.$el, {
            axis: 'x',
            accept: () => this.screen === 'phone' && this.drawer,
            onStart: () => this.$el.setAttribute('data-dragging', ''),
            onMove: ({ dx }) => {
                const towardsEdge = document.dir === 'rtl' ? Math.max(0, dx) : Math.min(0, dx);
                this.$el.style.translate = `${towardsEdge}px 0`;
            },
            onEnd: ({ dx, vx, cancelled }) => {
                this.$el.removeAttribute('data-dragging');
                this.$el.style.translate = '';
                const sign = document.dir === 'rtl' ? -1 : 1;
                if (!cancelled && (dx * sign < -SWIPE_DISTANCE || vx * sign < -SWIPE_SPEED)) this.closeDrawer();
            },
        });
    },

    destroy() {
        window.removeEventListener('dashboard:sidebar-toggle', this.onToggle);
        window.removeEventListener('dashboard:sidebar-collapse', this.onCollapse);
        document.removeEventListener('livewire:navigated', this.onNavigated);
        document.removeEventListener('livewire:navigating', this.onNavigating);
        PHONE.removeEventListener('change', this.onScreen);
        TABLET.removeEventListener('change', this.onScreen);
        this.stopDrag?.();
    },

    get drawer() {
        return this.$store.shell.drawer && this.screen !== 'desktop';
    },

    get drawerAttr() {
        return this.drawer ? '' : null;
    },

    get collapsedAttr() {
        return this.collapsed ? '' : null;
    },

    /** Opened over the page it is a dialog: focus stays inside. */
    get dialogRole() {
        return this.drawer ? 'dialog' : null;
    },

    get dialogModal() {
        return this.drawer ? 'true' : null;
    },

    /** Icons only: collapsed on a desktop, or a tablet's rail when not opened. */
    get rail() {
        return this.screen === 'desktop' ? this.collapsed : this.screen === 'tablet' && !this.drawer;
    },

    /** What the collapse button does now (its name and tooltip). */
    get railLabel() {
        const { expandLabel, collapseLabel } = this.root.dataset;
        return this.rail ? expandLabel : collapseLabel;
    },

    closeDrawer() {
        this.$store.shell.closeDrawer();
    },

    /** The page's item from <main data-nav-current data-nav-exact data-nav-trail>: marked, its sections open. */
    markCurrent() {
        const main = document.getElementById('content');
        if (!main) return;
        const { navCurrent = '', navTrail = '' } = main.dataset;
        const exact = main.hasAttribute('data-nav-exact');

        for (const row of this.root.querySelectorAll('[data-nav-key]')) {
            const current = navCurrent !== '' && row.dataset.navKey === navCurrent;
            row.toggleAttribute('data-current', current);
            if (current) row.setAttribute('aria-current', exact ? 'page' : 'true');
            else row.removeAttribute('aria-current');
        }
        for (const key of navTrail.split(' ')) {
            if (key in this.sections) this.sections[key] = true;
        }
    },

    isOpen(key) {
        return !this.rail && !!this.sections[key];
    },

    toggleSection(key) {
        if (this.rail) {
            // The rail has no room for a section: the sidebar opens with it.
            this.sections[key] = true;
            this.screen === 'desktop' ? this.setCollapsed(false) : this.$store.shell.openDrawer();
            return;
        }
        this.sections[key] = !this.sections[key];
    },

    /** The collapse button, "[" and the palette: the rail on desktops, the sidebar over the page below. */
    toggleRail() {
        if (this.screen === 'desktop') this.setCollapsed(!this.collapsed);
        else this.$store.shell.toggleDrawer();
    },

    setCollapsed(collapsed, persist = true) {
        this.collapsed = collapsed;
        if (persist) document.cookie = `${COOKIE}=${collapsed ? 'collapsed' : 'full'}; path=/; max-age=${ONE_YEAR}; SameSite=Lax`;
    },

    onWindowKeydown(event) {
        if (event.key === 'Escape' && this.drawer) {
            event.preventDefault();
            return this.closeDrawer();
        }
        if (latinKey(event) !== '[' || event.ctrlKey || event.metaKey || event.altKey || event.defaultPrevented) return;
        if (editable(event.target)) return;
        event.preventDefault();
        this.toggleRail();
    },
});
