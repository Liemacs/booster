/**
 * Icon picker — `x-data="iconPicker"` (<x-forms.icon-picker>): the value is
 * an icon name. The trigger opens a panel with a search box and a grid of
 * the icons (drawn from the sprite: data-sprite + name).
 *
 * Focus goes to the search box; it stays there while the grid is used
 * (aria-activedescendant). Keys: ← → one icon, ↑ ↓ one row, Enter picks,
 * Escape closes. Typing filters — every word must be part of the name, so
 * "plus user" finds user-plus — and the first match is highlighted.
 * One highlight glides from icon to icon, like the select menu's.
 * Bound with x-modelable="value".
 */
import { extend, floating } from '../core/floating';
import { animate } from '../core/motion';
import { normalize } from './listbox';

export default () =>
    extend(floating(), {
        value: null,
        query: '',
        names: [],
        sprite: '',
        placeholder: '',
        activeIndex: -1,
        highlightStyle: { opacity: 0 },
        gridObserver: null,

        option: {
            '@mousedown.prevent'() {
                // Focus stays in the search box.
            },
            '@pointermove'() {
                const index = this.shown.indexOf(this.$el.dataset.icon);
                if (index !== this.activeIndex) this.highlight(index);
            },
            '@click'() {
                this.pick(this.$el.dataset.icon);
            },
        },

        init() {
            const { icons, sprite, placeholder, value } = this.$el.dataset;
            this.names = JSON.parse(icons || '[]');
            this.sprite = sprite ?? '';
            this.placeholder = placeholder ?? '';
            if (value !== undefined && (this.value === null || this.value === undefined)) this.value = value;

            this.initFloating();
            // The grid changes width when the panel gets a scrollbar or the window resizes:
            // the highlight follows its icon.
            this.gridObserver = new ResizeObserver(() => {
                if (this.open && this.activeIndex >= 0) this.highlight(this.activeIndex, true, false);
            });
            this.gridObserver.observe(this.$refs.grid);
            this.$watch('value', (value, previous) => {
                if (value !== previous) this.announce();
            });
            this.$watch('query', () => {
                if (!this.open) return;
                this.$refs.panel.scrollTop = 0;
                this.$nextTick(() => this.highlight(this.shown.length ? 0 : -1, true));
            });
        },

        destroy() {
            this.destroyFloating();
            this.gridObserver?.disconnect();
        },

        get anchor() {
            return this.$refs.control;
        },

        /** Icons matching the search: each typed word is part of the name. */
        get shown() {
            const words = normalize(this.query)
                .split(/[\s-]+/)
                .filter(Boolean);
            if (!words.length) return this.names;

            return this.names.filter((name) => words.every((word) => name.includes(word)));
        },

        get hasValue() {
            return this.value !== null && this.value !== undefined && this.value !== '';
        },

        get display() {
            return this.hasValue ? this.humanize(this.value) : this.placeholder;
        },

        get activeIcon() {
            return this.shown[this.activeIndex] ?? null;
        },

        get activeDescendant() {
            return this.open && this.activeIcon ? this.optionId(this.activeIcon) : null;
        },

        get footerName() {
            const icon = this.activeIcon ?? (this.hasValue ? this.value : null);

            return icon ? this.humanize(icon) : '';
        },

        get countLabel() {
            return this.query ? `${this.shown.length} / ${this.names.length}` : String(this.names.length);
        },

        get valueClass() {
            return { 'text-muted-foreground': !this.hasValue };
        },

        humanize(name) {
            const words = String(name).replace(/-/g, ' ');

            return words.charAt(0).toUpperCase() + words.slice(1);
        },

        hrefFor(name) {
            return name ? this.sprite + name : null;
        },

        optionId(name) {
            return `${this.$refs.grid.id}-${name}`;
        },

        /** Columns of the grid as laid out (↑ ↓ move by one row). */
        columns() {
            return getComputedStyle(this.$refs.grid).gridTemplateColumns.split(' ').length || 8;
        },

        toggle() {
            this.open ? this.close() : this.show();
        },

        show(query = '') {
            if (this.open) return;
            this.query = query;
            this.open = true;
            this.$nextTick(() => {
                this.$refs.search.focus({ preventScroll: true });
                const chosen = this.shown.indexOf(this.value);
                this.highlight(chosen >= 0 ? chosen : this.shown.length ? 0 : -1, true);
            });
        },

        close({ returnFocus = true } = {}) {
            if (!this.open) return;
            this.open = false;
            this.activeIndex = -1;
            this.highlightStyle = { opacity: 0 };
            if (returnFocus) this.$refs.control.focus();
        },

        escape(event) {
            if (!this.open) return;
            event.preventDefault();
            event.stopPropagation();
            this.close();
        },

        pick(name) {
            if (!name) return;
            this.value = name;
            this.close();
        },

        clear() {
            this.value = null;
            this.$refs.control.focus();
        },

        /** Moves the highlight onto an icon: it glides there, or jumps when `instant`. */
        highlight(index, instant = false, reveal = true) {
            this.activeIndex = index;
            const option = index >= 0 ? this.$refs.grid.children[index + 1] : null; // +1: the x-for template
            if (!option) {
                this.highlightStyle = { opacity: 0 };
                return;
            }

            const { grid, highlight } = this.$refs;
            const style = {
                opacity: 1,
                width: `${option.offsetWidth}px`,
                height: `${option.offsetHeight}px`,
                transform: `translate(${grid.offsetLeft + option.offsetLeft}px, ${grid.offsetTop + option.offsetTop}px)`,
            };
            if (instant) {
                // Jump now, with transitions off while the styles are computed; the
                // binding below then finds nothing to change.
                highlight.dataset.instant = '';
                Object.assign(highlight.style, style);
                void highlight.offsetWidth;
                delete highlight.dataset.instant;
            }
            this.highlightStyle = style;
            if (reveal) option.scrollIntoView({ block: 'nearest' });
        },

        move(step) {
            const count = this.shown.length;
            if (!count) return;
            const next = this.activeIndex < 0 ? 0 : Math.max(0, Math.min(count - 1, this.activeIndex + step));
            if (next !== this.activeIndex) this.highlight(next);
        },

        onTriggerKeydown(event) {
            const { key } = event;
            const printable = key.length === 1 && key !== ' ' && !event.ctrlKey && !event.metaKey && !event.altKey;

            if (key === 'ArrowDown' || key === 'ArrowUp') {
                event.preventDefault();
                this.show();
            } else if (printable && !this.open) {
                // Typing on the closed field starts a search.
                event.preventDefault();
                this.show(key);
            }
        },

        onSearchKeydown(event) {
            switch (event.key) {
                case 'ArrowRight':
                case 'ArrowLeft':
                    event.preventDefault();
                    return this.move((event.key === 'ArrowRight') === (document.dir !== 'rtl') ? 1 : -1);
                case 'ArrowDown':
                case 'ArrowUp':
                    event.preventDefault();
                    return this.move((event.key === 'ArrowDown' ? 1 : -1) * this.columns());
                case 'Enter':
                    event.preventDefault();
                    return this.pick(this.activeIcon);
                case 'Tab':
                    return this.close({ returnFocus: false });
            }
        },

        /** A press in the panel keeps focus in the search box (it would close the panel otherwise). */
        onPanelMousedown(event) {
            if (event.target !== this.$refs.search) event.preventDefault();
        },

        /** Focus leaving the picker (not into its panel) closes it. */
        onFocusout(event) {
            if (this.open && !this.$root.contains(event.relatedTarget)) this.close({ returnFocus: false });
        },

        /** A new icon settles into the field. */
        announce() {
            this.$nextTick(() => {
                if (!this.hasValue) return;
                animate(
                    this.$refs.preview,
                    [
                        { transform: 'scale(0.6)', opacity: 0 },
                        { transform: 'none', opacity: 1 },
                    ],
                    {
                        duration: 'spring-snappy',
                        easing: 'ease-spring-snappy',
                    },
                );
                animate(
                    this.$refs.value,
                    [
                        { opacity: 0, filter: 'blur(3px)', transform: 'translateY(2px)' },
                        { opacity: 1, filter: 'blur(0)', transform: 'none' },
                    ],
                    { duration: 'base' },
                );
            });
        },
    });
