/**
 * Select menu — `x-data="selectMenu"` (<x-micro.select-menu>).
 *
 * A select-only combobox (WAI-ARIA): focus stays on the button, the
 * highlighted option is aria-activedescendant. Keys, closed: ↓ ↑ Enter
 * Space open (↓ / Enter / Space on the chosen option), Home / End open on
 * the first / last, a letter opens on the next option starting with it.
 * Open: ↓ ↑ Home End PageUp PageDown move, typing jumps, Enter / Space /
 * Alt+↑ pick, Tab picks and moves on, Escape closes.
 *
 * Pointer: press on the chip opens the menu; still pressing, move onto an
 * option and let go to pick it (press-drag-release). A plain click opens
 * it and leaves it open.
 *
 * One highlight glides between the rows (CSS transition on its position);
 * it is placed without moving when the menu opens. A new value's label
 * fades in with a slight blur. Bound with x-modelable="value".
 */
import { extend, floating } from '../core/floating';
import { animate } from '../core/motion';
import { normalize } from '../forms/listbox';

const TYPE_AHEAD_RESET = 600;
const HOLD_TO_PICK = 300; // ms: a press held this long picks where it is released, even without moving

export default () =>
    extend(floating(), {
        value: null,
        display: '',
        activeId: null,
        highlightStyle: { opacity: 0 },
        highlightInstant: '',
        typed: '',
        typedAt: 0,
        press: null,
        swallowClick: false,

        option: {
            ':aria-selected'() {
                return String(this.isSelected(this.$el.dataset.value));
            },
            '@mousedown.prevent'() {
                // Focus stays on the button.
            },
            '@pointermove'() {
                if (this.activeId !== this.$el.id) this.highlight(this.$el);
            },
            '@click'() {
                this.pick(this.$el);
            },
        },

        init() {
            const { value } = this.$el.dataset;
            if (value !== undefined && (this.value === null || this.value === undefined)) this.value = value;
            this.initFloating();
            this.$nextTick(() => this.syncDisplay(false));
            this.$watch('value', () => this.syncDisplay(true));
        },

        destroy() {
            this.destroyFloating();
            this.endPress();
        },

        get anchor() {
            return this.$refs.control;
        },

        get activeDescendant() {
            return this.open && this.activeId ? this.activeId : null;
        },

        get chevronClass() {
            return this.open ? 'rotate-180' : '';
        },

        options() {
            return [...this.$refs.panel.querySelectorAll('[role="option"]')];
        },

        enabled() {
            return this.options().filter((option) => option.getAttribute('aria-disabled') !== 'true');
        },

        isSelected(value) {
            return this.value !== null && this.value !== undefined && String(this.value) === String(value);
        },

        /** The chip shows the chosen option's label; a new one fades in. */
        syncDisplay(animated) {
            const option = this.options().find((item) => this.isSelected(item.dataset.value));
            const next = option?.dataset.label ?? this.$root.dataset.placeholder ?? '';
            if (next === this.display) return;

            this.display = next;
            this.$refs.value.classList.toggle('text-muted-foreground', !option);
            if (animated) {
                animate(
                    this.$refs.value,
                    [
                        { opacity: 0, filter: 'blur(3px)', transform: 'translateY(2px)' },
                        { opacity: 1, filter: 'blur(0)', transform: 'none' },
                    ],
                    { duration: 'base' },
                );
            }
        },

        show(where = 'selected') {
            if (this.open) return;
            this.open = true;
            const enabled = this.enabled();
            const chosen = enabled.find((option) => this.isSelected(option.dataset.value));
            const target = where === 'first' ? enabled[0] : where === 'last' ? enabled.at(-1) : (chosen ?? enabled[0]);
            // Active at once (quick keys start from it); the highlight is placed, without gliding,
            // once the panel is displayed and can be measured.
            this.activeId = target?.id ?? null;
            this.$nextTick(() => this.highlight(target ?? null, true));
        },

        close() {
            if (!this.open) return;
            this.open = false;
            this.activeId = null;
        },

        escape(event) {
            if (!this.open) return;
            event.preventDefault();
            event.stopPropagation();
            this.close();
        },

        highlight(option, instant = false) {
            this.activeId = option?.id ?? null;
            if (!option) {
                this.highlightStyle = { opacity: 0 };
                return;
            }

            this.highlightInstant = instant ? '' : null;
            this.highlightStyle = {
                opacity: 1,
                transform: `translateY(${option.offsetTop}px)`,
                height: `${option.offsetHeight}px`,
            };
            option.scrollIntoView({ block: 'nearest' });
            if (instant) requestAnimationFrame(() => (this.highlightInstant = null));
        },

        move(step) {
            const enabled = this.enabled();
            if (!enabled.length) return;
            const index = enabled.findIndex((option) => option.id === this.activeId);
            const next = index < 0 ? 0 : Math.max(0, Math.min(enabled.length - 1, index + step));
            this.highlight(enabled[next]);
        },

        active() {
            return this.options().find((option) => option.id === this.activeId) ?? null;
        },

        pick(option) {
            if (!option || option.getAttribute('aria-disabled') === 'true') return;
            this.value = option.dataset.value;
            this.close();
            this.$refs.control.focus();
        },

        /** Letters jump to the next option starting with what was typed. */
        typeAhead(key) {
            const now = performance.now();
            this.typed = now - this.typedAt > TYPE_AHEAD_RESET ? key : this.typed + key;
            this.typedAt = now;

            const enabled = this.enabled();
            const index = enabled.findIndex((option) => option.id === this.activeId);
            const ordered = [...enabled.slice(index + 1), ...enabled.slice(0, index + 1)];
            const query = normalize(this.typed);
            const match = ordered.find((option) => normalize(option.dataset.label).startsWith(query));
            if (match) this.highlight(match);
        },

        onKeydown(event) {
            const { key } = event;
            const printable = key.length === 1 && key !== ' ' && !event.ctrlKey && !event.metaKey && !event.altKey;

            if (!this.open) {
                if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(key)) {
                    event.preventDefault();
                    this.show();
                } else if (key === 'Home' || key === 'End') {
                    event.preventDefault();
                    this.show(key === 'Home' ? 'first' : 'last');
                } else if (printable) {
                    this.show();
                    this.$nextTick(() => this.typeAhead(key));
                }
                return;
            }

            switch (key) {
                case 'ArrowDown':
                case 'ArrowUp':
                    event.preventDefault();
                    if (key === 'ArrowUp' && event.altKey) return this.pick(this.active());
                    return this.move(key === 'ArrowDown' ? 1 : -1);
                case 'Home':
                case 'End': {
                    event.preventDefault();
                    const enabled = this.enabled();
                    return this.highlight(key === 'Home' ? enabled[0] : enabled.at(-1));
                }
                case 'PageDown':
                case 'PageUp':
                    event.preventDefault();
                    return this.move(key === 'PageDown' ? 10 : -10);
                case 'Enter':
                case ' ':
                    event.preventDefault();
                    return this.pick(this.active());
                case 'Escape':
                    return this.escape(event);
                case 'Tab':
                    // Picks, then focus moves on as usual.
                    if (this.active()) this.value = this.active().dataset.value;
                    return this.close();
                default:
                    if (printable) this.typeAhead(key);
            }
        },

        /** Press-drag-release: the press opens, the release over an option picks it. */
        onPress(event) {
            if (event.button !== 0 || this.open || this.$refs.control.disabled) return;
            event.preventDefault(); // no text selection while dragging; focus is given below
            this.$refs.control.focus();
            this.show();
            this.swallowClick = true;

            const press = { at: event.timeStamp, moved: false };
            const optionAt = (e) => {
                const option = document.elementFromPoint(e.clientX, e.clientY)?.closest('[role="option"]');
                return option && this.$refs.panel.contains(option) ? option : null;
            };
            press.move = (e) => {
                const option = optionAt(e);
                if (option && option.getAttribute('aria-disabled') !== 'true') {
                    press.moved = true;
                    if (this.activeId !== option.id) this.highlight(option);
                }
            };
            press.up = (e) => {
                const option = optionAt(e);
                this.endPress();
                if (option && (press.moved || e.timeStamp - press.at > HOLD_TO_PICK)) this.pick(option);
            };

            this.press = press;
            window.addEventListener('pointermove', press.move);
            window.addEventListener('pointerup', press.up);
        },

        endPress() {
            if (!this.press) return;
            window.removeEventListener('pointermove', this.press.move);
            window.removeEventListener('pointerup', this.press.up);
            this.press = null;
        },

        /** The click that ends the opening press does not close the menu again. */
        onClick() {
            if (this.swallowClick) {
                this.swallowClick = false;
                return;
            }
            this.open ? this.close() : this.show();
        },

        onBlur(event) {
            if (!this.$root.contains(event.relatedTarget)) this.close();
        },
    });
