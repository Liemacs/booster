/**
 * Split view — `x-data="splitView"` (<x-ui.split-view>).
 *
 * Side by side: the divider is dragged (core/drag.js) or moved with the
 * keyboard (← → 5%, Home / End to the limits); a double click centres it.
 * The split (a --split percentage) is remembered per data-key in this
 * browser. One column: tabs switch between the editor and the preview
 * (← → move between them, as tabs do).
 */
import { drag } from '../core/drag';

const STEP = 5;

export default () => ({
    split: 50,
    initial: 50,
    min: 30,
    max: 70,
    pane: 'editor',
    stopDrag: null,
    root: null,

    tab: {
        ':aria-selected'() {
            return String(this.$el.dataset.pane === this.pane);
        },
        ':tabindex'() {
            return this.$el.dataset.pane === this.pane ? '0' : '-1';
        },
        '@click'() {
            this.pane = this.$el.dataset.pane;
        },
    },

    panel: {
        ':class'() {
            return { '@max-3xl/split:hidden': this.$el.dataset.pane !== this.pane };
        },
    },

    divider: {
        ':aria-valuenow'() {
            return String(Math.round(this.split));
        },
        '@keydown'(event) {
            this.onDividerKeydown(event);
        },
        '@dblclick'() {
            this.setSplit(this.initial);
        },
    },

    init() {
        this.root = this.$el;
        const { split, min, max } = this.$el.dataset;
        this.initial = Number(split) || 50;
        this.min = Number(min) || 30;
        this.max = Number(max) || 70;
        this.split = this.clamp(this.remembered() ?? this.initial);

        let start = null;
        this.stopDrag = drag(this.$refs.divider, {
            axis: 'x',
            onStart: () => {
                start = { split: this.split, width: this.root.getBoundingClientRect().width };
                this.$refs.divider.setAttribute('data-dragging', '');
            },
            onMove: ({ dx }) => {
                const sign = document.dir === 'rtl' ? -1 : 1;
                this.split = this.clamp(start.split + ((dx * sign) / start.width) * 100);
            },
            onEnd: () => {
                this.$refs.divider.removeAttribute('data-dragging');
                this.remember();
            },
        });
    },

    destroy() {
        this.stopDrag?.();
    },

    get splitStyle() {
        return { '--split': `${this.split}%` };
    },

    clamp(value) {
        return Math.min(this.max, Math.max(this.min, value));
    },

    setSplit(value) {
        this.split = this.clamp(value);
        this.remember();
    },

    storageKey() {
        return this.root.dataset.key ? `dashboard:split:${this.root.dataset.key}` : null;
    },

    remembered() {
        try {
            const value = this.storageKey() && localStorage.getItem(this.storageKey());
            return value ? Number(value) : null;
        } catch {
            return null;
        }
    },

    remember() {
        try {
            if (this.storageKey()) localStorage.setItem(this.storageKey(), String(Math.round(this.split)));
        } catch {
            // Private mode: the split lasts until the page changes.
        }
    },

    onDividerKeydown(event) {
        const forward = document.dir === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
        const back = document.dir === 'rtl' ? 'ArrowRight' : 'ArrowLeft';
        const moves = { [forward]: this.split + STEP, [back]: this.split - STEP, Home: this.min, End: this.max };
        if (!(event.key in moves)) return;
        event.preventDefault();
        this.setSplit(moves[event.key]);
    },

    onTabsKeydown(event) {
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        this.pane = this.pane === 'editor' ? 'preview' : 'editor';
        this.$nextTick(() => this.root.querySelector(`[role="tab"][data-pane="${this.pane}"]`)?.focus());
    },
});
