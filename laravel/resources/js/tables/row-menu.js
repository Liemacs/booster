/**
 * Row menu — `x-data="rowMenu"` (inside <x-tables.data-table>).
 *
 * One "…" menu for every row of a table, instead of a menu per row: each
 * row's button (x-bind="rowTrigger") says which of the table's actions its
 * row allows (data-actions) and the links it needs (data-links); the menu
 * opens next to that button with only those items, and runs them for that
 * row. Keyboard and pointer behave as in every dropdown (menuBehaviour).
 *
 * Items (x-bind="rowItem", data-action):
 *   data-open-overlay → opens the overlay with the row's key
 *   data-link         → a link whose href comes from the row
 *   otherwise         → $wire.runRowAction(action, key) — the row dims
 *                       while it runs (its wire:target)
 */
import { menuBehaviour } from '../overlays/dropdown';
import anchored from '../overlays/anchored';

export default () =>
    anchored('menu', {
        ...menuBehaviour,

        current: null,
        rowKey: null,
        allowed: [],
        links: {},

        rowTrigger: {
            'aria-haspopup': 'menu',
            ':aria-expanded'() {
                return String(this.open && this.current === this.$el);
            },
            ':aria-controls'() {
                return this.panelId;
            },
            '@click'(event) {
                this.toggleFor(this.$el, event.detail === 0 ? 'first' : null);
            },
            '@keydown'(event) {
                if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
                event.preventDefault();
                this.openFor(this.$el, event.key === 'ArrowUp' ? 'last' : 'first');
            },
        },

        rowItem: {
            'x-show'() {
                return this.allowed.includes(this.$el.dataset.action);
            },
            ':data-overlay-value'() {
                return 'openOverlay' in this.$el.dataset ? this.rowKey : null;
            },
            ':href'() {
                return 'link' in this.$el.dataset ? (this.links[this.$el.dataset.action] ?? null) : null;
            },
            '@click'() {
                this.runItem(this.$el);
            },
        },

        get anchor() {
            return this.current;
        },

        get menuLabel() {
            return this.current?.getAttribute('aria-label') ?? '';
        },

        /** The line between the ordinary and the destructive items, when both are there. */
        get separated() {
            const tones = this.items().map((item) => item.dataset.tone === 'danger');
            return tones.includes(true) && tones.includes(false);
        },

        items() {
            return menuBehaviour.items.call(this).filter((item) => this.allowed.includes(item.dataset.action));
        },

        isInside(target) {
            return this.$refs.panel.contains(target) || !!this.current?.contains(target);
        },

        toggleFor(trigger, focus) {
            if (this.open && this.current === trigger) this.close();
            else this.openFor(trigger, focus);
        },

        openFor(trigger, focus = null) {
            this.current = trigger;
            this.rowKey = trigger.dataset.key;
            this.allowed = (trigger.dataset.actions || '').split(' ').filter(Boolean);
            this.links = JSON.parse(trigger.dataset.links || '{}');
            this.show(focus);
        },

        runItem(item) {
            if ('openOverlay' in item.dataset || 'link' in item.dataset) return;
            this.$wire.runRowAction(item.dataset.action, this.rowKey);
        },
    });
