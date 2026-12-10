/**
 * Appearance settings — `x-data="appearanceSettings"` (Settings › Appearance,
 * App\Livewire\Settings\Appearance).
 *
 * The fields are bound to the Livewire component (deferred wire:model), so
 * every change is known in the browser at once: `preview` (x-effect) shows
 * it on <html> and in the sidebar without saving or asking the server.
 * The server's save answers with `dashboard:appearance-saved`, and the
 * theme store and the sidebar keep it (their cookies). Leaving the page
 * unsaved puts the saved look back.
 */
function collapseSidebar(collapsed, persist) {
    window.dispatchEvent(new CustomEvent('dashboard:sidebar-collapse', { detail: { collapsed, persist } }));
}

/** Livewire sends named arguments as the detail object (or its first item). */
function payload(event) {
    return (Array.isArray(event.detail) ? event.detail[0] : event.detail) ?? {};
}

export default () => ({
    savedSidebar: 'expanded',
    onSaved: null,

    init() {
        this.savedSidebar = this.$el.dataset.sidebar === 'collapsed' ? 'collapsed' : 'expanded';
        this.onSaved = (event) => this.keep(payload(event));
        window.addEventListener('dashboard:appearance-saved', this.onSaved);
    },

    destroy() {
        window.removeEventListener('dashboard:appearance-saved', this.onSaved);
        this.$store.theme.revert();
        collapseSidebar(this.savedSidebar === 'collapsed', false);
    },

    preview() {
        const wire = this.$wire;
        this.$store.theme.preview({
            mode: wire.mode,
            hue: Number(wire.hue),
            radius: Number(wire.radius),
            density: wire.density,
            motion: wire.reduceMotion ? 'reduce' : 'system',
            fontSize: wire.fontSize,
        });
        collapseSidebar(wire.sidebar === 'collapsed', false);
    },

    keep({ theme, collapsed }) {
        if (theme) this.$store.theme.set(theme);
        this.savedSidebar = collapsed ? 'collapsed' : 'expanded';
        collapseSidebar(Boolean(collapsed), true);
    },
});
