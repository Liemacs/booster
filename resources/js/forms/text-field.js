/**
 * Text field — `x-data="textField"` on the frame of <x-forms.input> when it
 * is clearable or has a shortcut. Clear button, Escape to clear, and a
 * keyboard shortcut (data-shortcut: "/" or "mod+k") that focuses the input.
 */
import { latinKey } from '../core/keys';

function matches(event, shortcut) {
    const parts = shortcut.toLowerCase().split('+');
    const key = parts.pop();
    const wantsMod = parts.includes('mod');

    if (latinKey(event) !== key) return false;
    if (wantsMod) return event.metaKey || event.ctrlKey;

    return !event.metaKey && !event.ctrlKey && !event.altKey;
}

function isTyping(target) {
    return target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName);
}

export default () => ({
    filled: false,
    onShortcut: null,

    init() {
        const input = this.$refs.input;
        const sync = () => (this.filled = input.value !== '');

        sync();
        ['input', 'change', 'focus', 'blur'].forEach((type) => input.addEventListener(type, sync));

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && this.filled) {
                event.preventDefault();
                this.clear();
            }
        });

        const shortcut = this.$el.dataset.shortcut;
        if (shortcut) {
            this.onShortcut = (event) => {
                if (!matches(event, shortcut) || (isTyping(event.target) && !shortcut.includes('mod'))) return;
                event.preventDefault();
                input.focus();
                input.select();
            };
            window.addEventListener('keydown', this.onShortcut);
        }
    },

    destroy() {
        if (this.onShortcut) window.removeEventListener('keydown', this.onShortcut);
    },

    get empty() {
        return !this.filled;
    },

    clear() {
        const input = this.$refs.input;
        input.value = '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        this.filled = false;
        input.focus();
    },
});
