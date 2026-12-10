/**
 * Listbox base for <x-forms.multi-select> and <x-forms.combobox>: a text
 * input (role="combobox") that filters a floating list of options.
 *
 * Options are rendered by Blade as <li role="option" data-value data-label
 * x-bind="option"> and filtered here by their label, ignoring case and
 * diacritics ("sti" finds "Ștefan"). With data-search="property" the
 * Livewire component filters instead: the typed text is set on that
 * property (debounced) and the options come back re-rendered.
 *
 * Keyboard on the input: ↓ ↑ move through the options (and open the list),
 * Enter picks the highlighted one, Escape closes, Tab moves on. The input
 * keeps focus; aria-activedescendant points at the highlighted option.
 */
import { extend, floating } from '../core/floating';

const SEARCH_DELAY = 250;

export function normalize(text) {
    return String(text ?? '')
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase()
        .trim();
}

export function listbox(component) {
    const base = {
        query: '',
        activeId: null,
        searchProperty: null,
        searchTimer: null,

        option: {
            ':aria-selected'() {
                return String(this.isSelected(this.$el.dataset.value));
            },
            ':data-active'() {
                return this.activeId === this.$el.id ? '' : null;
            },
            'x-show'() {
                return this.matches(this.$el);
            },
            '@mousedown.prevent'() {
                // Keep focus in the input.
            },
            '@click'() {
                this.pick(this.$el);
            },
            '@pointermove'() {
                if (this.activeId !== this.$el.id) this.activeId = this.$el.id;
            },
        },

        init() {
            this.searchProperty = this.$el.dataset.search || null;
            this.initFloating();
            this.setup?.();
        },

        destroy() {
            this.destroyFloating();
            clearTimeout(this.searchTimer);
        },

        get anchor() {
            return this.$refs.control;
        },

        get activeDescendant() {
            return this.open && this.activeId ? this.activeId : null;
        },

        get noResults() {
            return !this.searchProperty && this.query !== '' && this.visibleOptions().length === 0;
        },

        options() {
            return [...this.$refs.panel.querySelectorAll('[role="option"]')];
        },

        visibleOptions() {
            return this.options().filter(
                (option) => this.matches(option) && option.getAttribute('aria-disabled') !== 'true',
            );
        },

        matches(option) {
            if (this.searchProperty) return true;
            const query = normalize(this.query);
            return query === '' || normalize(option.dataset.label).includes(query);
        },

        labelFor(value) {
            const option = this.options().find((item) => item.dataset.value === String(value));
            return option?.dataset.label ?? String(value);
        },

        show() {
            if (this.open || this.$refs.input?.disabled) return;
            this.open = true;
            this.highlight(this.visibleOptions().find((option) => this.isSelected(option.dataset.value)) ?? null);
        },

        close() {
            this.open = false;
            this.activeId = null;
        },

        highlight(option) {
            this.activeId = option?.id ?? null;
            option?.scrollIntoView({ block: 'nearest' });
        },

        move(step) {
            const visible = this.visibleOptions();
            if (!visible.length) return;

            const index = visible.findIndex((option) => option.id === this.activeId);
            const next =
                index < 0 ? (step > 0 ? 0 : visible.length - 1) : (index + step + visible.length) % visible.length;
            this.highlight(visible[next]);
        },

        onInput(event) {
            this.query = event.target.value;
            this.open = true;

            if (this.searchProperty) {
                clearTimeout(this.searchTimer);
                this.searchTimer = setTimeout(() => this.$wire.$set(this.searchProperty, this.query), SEARCH_DELAY);
                this.activeId = null;
            } else {
                // Filtering does not depend on the DOM, so the first match can be highlighted at once.
                this.highlight(this.visibleOptions()[0] ?? null);
            }
        },

        onKeydown(event) {
            switch (event.key) {
                case 'ArrowDown':
                case 'ArrowUp':
                    event.preventDefault();
                    if (!this.open) return this.show();
                    return this.move(event.key === 'ArrowDown' ? 1 : -1);
                case 'Enter': {
                    if (!this.open) return;
                    event.preventDefault();
                    const option = this.options().find((item) => item.id === this.activeId);
                    if (option) this.pick(option);
                    return;
                }
                case 'Escape':
                    if (!this.open) return;
                    event.preventDefault();
                    event.stopPropagation();
                    return this.escape();
                case 'Tab':
                    return this.close();
                default:
                    this.onOtherKey?.(event);
            }
        },

        escape() {
            this.close();
        },

        pick(option) {
            if (option.getAttribute('aria-disabled') === 'true') return;
            this.choose(option.dataset.value);
        },

        focusInput() {
            this.$refs.input.focus();
        },
    };

    return extend(floating(), base, component);
}
