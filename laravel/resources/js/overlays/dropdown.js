/**
 * Dropdown menu — `x-data="dropdown"` (<x-overlays.dropdown>).
 *
 * WAI-ARIA menu button: Enter / Space / ↓ open on the first item, ↑ on the
 * last; ↑ ↓ Home End move; typing a letter jumps to the next item starting
 * with it; Escape closes and returns focus; Tab closes and moves on from
 * the trigger. The pointer moves focus too, so there is one highlight.
 * Items side by side in a [data-menu-row] also follow ← →.
 * Choosing an item closes the menu, unless it has data-keep-open
 * (checkbox items).
 */
import anchored from './anchored';

const ITEM = '[role^="menuitem"]';

/** The menu keyboard and pointer behaviour, shared with the tables' row menu (tables/row-menu.js). */
export const menuBehaviour = {
    items() {
        return [...this.$refs.panel.querySelectorAll(`${ITEM}:not([aria-disabled="true"])`)];
    },

    focusInside(where) {
        const items = this.items();
        (where === 'last' ? items.at(-1) : items[0])?.focus();
    },

    onTriggerKeydown(event) {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            this.show(event.key === 'ArrowUp' ? 'last' : 'first');
        }
    },

    onPanelKeydown(event) {
        const items = this.items();
        const index = items.indexOf(document.activeElement);
        const move = (to) => {
            event.preventDefault();
            items[(to + items.length) % items.length]?.focus();
        };

        switch (event.key) {
            case 'ArrowDown':
                return move(index + 1);
            case 'ArrowUp':
                return move(index < 0 ? -1 : index - 1);
            case 'ArrowRight':
            case 'ArrowLeft':
                // Items side by side ([data-menu-row], e.g. the theme choices) also follow ← →.
                if (!document.activeElement?.closest('[data-menu-row]')) return;
                return move(index + ((event.key === 'ArrowRight') === (document.dir !== 'rtl') ? 1 : -1));
            case 'Home':
                return move(0);
            case 'End':
                return move(items.length - 1);
            case 'Tab':
                // Focus the trigger and let the browser move on from there.
                return this.close();
            case ' ':
                // Links do not react to Space on their own.
                if (document.activeElement?.matches(`a${ITEM}`)) {
                    event.preventDefault();
                    document.activeElement.click();
                }
                return;
            default:
                if (event.key.length === 1 && /\S/.test(event.key) && !event.ctrlKey && !event.metaKey) {
                    const letter = event.key.toLowerCase();
                    const next = [...items.slice(index + 1), ...items.slice(0, index + 1)].find((item) =>
                        item.textContent.trim().toLowerCase().startsWith(letter),
                    );
                    next?.focus();
                }
        }
    },

    onPanelPointerMove(event) {
        const item = event.target.closest(ITEM);
        if (item && item !== document.activeElement && item.getAttribute('aria-disabled') !== 'true') {
            item.focus({ preventScroll: true });
        }
    },

    onPanelPointerLeave() {
        if (this.open && this.$refs.panel.contains(document.activeElement))
            this.$refs.panel.focus({ preventScroll: true });
    },

    onPanelClick(event) {
        const item = event.target.closest(ITEM);
        if (!item || item.getAttribute('aria-disabled') === 'true') return;
        if (!item.hasAttribute('data-keep-open')) this.close();
    },
};

export default () => anchored('menu', menuBehaviour);

/** `x-data="menuCheckbox"` — <x-overlays.dropdown.checkbox-item>, bindable with wire:model. */
export function menuCheckbox() {
    return {
        checked: false,

        init() {
            this.checked = this.$el.dataset.checked === 'true';
        },

        toggle() {
            this.checked = !this.checked;
        },

        get ariaChecked() {
            return String(this.checked);
        },
    };
}
