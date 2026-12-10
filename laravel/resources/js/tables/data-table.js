/**
 * Data table — `x-data="dataTable"` (<x-tables.data-table>).
 *
 * Everything here happens in the browser, without a request. Method names
 * stay distinct from the row menu's (toggle, show, close…): its scope is
 * nested inside this one.
 *
 * - selection: rows, the whole page (header checkbox, mixed when part of
 *   it is selected), or every result ("Select all 137 results"). Keys
 *   survive page changes; the server clears them after a bulk action or
 *   when the search / filters change (event dashboard:table-cleared).
 *   The keys reach the server only with the action (runBulk()).
 * - hidden columns: one CSS rule per hidden column, remembered in this
 *   browser (localStorage, when available).
 * - row click: runs the row's default action (the title's link or
 *   button), unless the click was on a control or selected text.
 */
import { choice, locale } from '../core/i18n';

export default () => ({
    selected: [],
    all: false,
    pageKeys: [],
    total: 0,
    shown: {},
    storageKey: null,
    layout: 'list',
    layoutKey: null,
    busy: false,
    stopMorphHook: null,
    onCleared: null,

    rowCheckbox: {
        ':checked'() {
            return this.isSelected(this.$el.dataset.key);
        },
        '@change'() {
            this.toggleRow(this.$el.dataset.key);
        },
    },

    pageCheckbox: {
        ':checked'() {
            return this.pageSelection === 'all';
        },
        'x-effect'() {
            this.$el.indeterminate = this.pageSelection === 'some';
        },
        '@change'() {
            this.togglePage();
        },
    },

    row: {
        ':data-selected'() {
            return this.isSelected(this.$el.dataset.key) ? '' : null;
        },
        '@click'(event) {
            this.openRow(event);
        },
    },

    init() {
        const { columns, storage } = this.$root.dataset;
        this.storageKey = storage ? `${storage}.columns` : null;
        this.shown = { ...JSON.parse(columns || '{}'), ...this.savedColumns() };
        this.readPage();

        this.$watch('shown', (shown) => this.saveColumns(shown));
        this.initLayout();

        // After each render of this table: the keys of the page now shown, and the layout
        // chosen here (the server's render names the default one).
        this.stopMorphHook = window.Livewire?.hook('morphed', ({ component }) => {
            if (component.id !== this.$wire.$id) return;
            this.readPage();
            this.$root.dataset.layout = this.layout;
        });
        this.onCleared = (event) => {
            if (event.detail?.id === this.$wire.$id) this.clearSelection();
        };
        window.addEventListener('dashboard:table-cleared', this.onCleared);
    },

    destroy() {
        this.stopMorphHook?.();
        window.removeEventListener('dashboard:table-cleared', this.onCleared);
    },

    readPage() {
        const { pageKeys, total } = this.$root.dataset;
        this.pageKeys = JSON.parse(pageKeys || '[]');
        this.total = Number(total || 0);
    },

    // Selection

    get count() {
        return this.all ? this.total : this.selected.length;
    },

    get hasSelection() {
        return this.count > 0;
    },

    /** none | some | all — of the rows on this page. */
    get pageSelection() {
        if (this.all) return this.pageKeys.length ? 'all' : 'none';
        const chosen = this.pageKeys.filter((key) => this.selected.includes(key)).length;
        if (chosen === 0) return 'none';
        return chosen === this.pageKeys.length ? 'all' : 'some';
    },

    get canSelectAll() {
        return !this.all && this.pageSelection === 'all' && this.total > this.selected.length;
    },

    get selectedText() {
        return this.all ? this.text('textAllSelected', this.total) : this.text('textSelected', this.count);
    },

    get selectAllText() {
        return this.text('textSelectAll', this.total);
    },

    isSelected(key) {
        return this.all || this.selected.includes(key);
    },

    toggleRow(key) {
        if (this.all) {
            // Leaving "all results": keep this page, without the row.
            this.all = false;
            this.selected = this.pageKeys.filter((other) => other !== key);
            return;
        }
        this.selected = this.selected.includes(key)
            ? this.selected.filter((other) => other !== key)
            : [...this.selected, key];
    },

    togglePage() {
        if (this.pageSelection === 'all') {
            this.all = false;
            this.selected = this.selected.filter((key) => !this.pageKeys.includes(key));
        } else {
            this.selected = [...new Set([...this.selected, ...this.pageKeys])];
        }
    },

    selectAll() {
        this.all = true;
    },

    clearSelection() {
        this.selected = [];
        this.all = false;
    },

    async runBulk(action) {
        if (this.busy) return;
        this.busy = true;
        try {
            await this.$wire.runBulkAction(action, this.all ? [] : this.selected, this.all);
        } finally {
            this.busy = false;
        }
    },

    /** A translated text of the bulk bar, with the number in it. */
    text(name, count) {
        const bar = this.$root.querySelector('[data-text-selected]');
        const template = bar?.dataset[name] ?? ':count';
        return choice(template, count, { count: new Intl.NumberFormat(locale()).format(count) });
    },

    // Row click

    openRow(event) {
        if (
            event.target.closest(
                'a, button, input, select, textarea, label, summary, [role="menu"], [data-no-row-click]',
            )
        )
            return;
        if (window.getSelection()?.toString()) return;
        this.$el.querySelector('[data-row-open]')?.click();
    },

    // Layout: the rows as a list or as cards side by side (data-layout on the root, CSS does the rest).

    initLayout() {
        const layouts = JSON.parse(this.$root.dataset.layouts || '["list"]');
        this.layoutKey = `${this.$root.dataset.storage}.layout`;
        let saved = null;
        try {
            saved = localStorage.getItem(this.layoutKey);
        } catch {
            // Storage blocked: the default layout.
        }
        this.layout = layouts.includes(saved) ? saved : layouts[0];

        // The switch was drawn with the default: move it to the remembered choice.
        if (this.layout !== layouts[0]) {
            this.$nextTick(() => {
                const radio = this.$root.querySelector(`[data-layout-switch] input[value="${this.layout}"]`);
                if (!radio) return;
                radio.checked = true;
                radio.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }
    },

    setLayout(layout) {
        this.layout = layout;
        try {
            localStorage.setItem(this.layoutKey, layout);
        } catch {
            // Private mode or storage blocked: the choice lasts until the page is left.
        }
    },

    // Columns

    get columnStyle() {
        const id = CSS.escape(this.$root.id);
        return Object.entries(this.shown)
            .filter(([, shown]) => !shown)
            .map(([name]) => `#${id} [data-column="${CSS.escape(name)}"]{display:none}`)
            .join('');
    },

    savedColumns() {
        try {
            const saved = this.storageKey ? JSON.parse(localStorage.getItem(this.storageKey) || '{}') : {};
            // Only columns that still exist and can be hidden.
            const known = JSON.parse(this.$root.dataset.columns || '{}');
            return Object.fromEntries(Object.entries(saved).filter(([name]) => name in known));
        } catch {
            return {};
        }
    },

    saveColumns(shown) {
        try {
            if (this.storageKey) localStorage.setItem(this.storageKey, JSON.stringify(shown));
        } catch {
            // Private mode or storage blocked: the choice lasts until the page is left.
        }
    },
});
