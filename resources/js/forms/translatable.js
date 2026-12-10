/**
 * Translatable — `x-data="translatable"` (<x-forms.translatable>).
 *
 * Knows which languages have text, live: every control carries
 * data-locale-control="xx" and reports its changes with input events (the
 * rich editor's textarea does too). A language is filled, empty, or
 * needed (empty and required). "Copy from …" puts the main language's text
 * into an empty one, through the control, so wire:model follows.
 *
 * Tabs layout: `shownLocale` is the language on screen (x-model of the
 * tabs). After a Livewire render with errors (data-errors), a language
 * with an error comes into view unless the one shown has one too.
 */
export default () => ({
    shownLocale: null,
    root: null,
    primary: null,
    needed: null,
    states: {},
    stopMorphHook: null,

    init() {
        // Methods run from inside the tabs too, where $root is the tabs' root: keep ours.
        this.root = this.$root;
        const { primary, needed } = this.root.dataset;
        this.primary = primary;
        this.needed = needed || null;
        this.shownLocale = this.errorLocales()[0] ?? primary;
        this.refresh();
        // wire:model fills the controls as they start, after this component.
        this.$nextTick(() => this.refresh());

        // Only inside a Livewire component, after each of its renders.
        this.stopMorphHook = window.Livewire?.hook('morphed', ({ component }) => {
            if (this.root.closest('[wire\\:id]')?.getAttribute('wire:id') !== component.id) return;
            this.refresh();
            const errors = this.errorLocales();
            if (errors.length && !errors.includes(this.shownLocale)) this.shownLocale = errors[0];
        });
    },

    destroy() {
        this.stopMorphHook?.();
    },

    errorLocales() {
        return (this.root.dataset.errors || '').split(' ').filter(Boolean);
    },

    control(locale) {
        return this.root.querySelector(`[data-locale-control="${locale}"]`);
    },

    /** The text of a control; HTML from the rich editor counts only for its words. */
    textOf(locale) {
        const value = this.control(locale)?.value ?? '';
        if (!value.includes('<')) return value.trim();
        // An inert document: nothing in the HTML loads or runs while it is read.
        const body = new DOMParser().parseFromString(value, 'text/html').body;
        return (body.textContent || (body.querySelector('img') ? 'image' : '')).trim();
    },

    refresh() {
        const states = {};
        for (const control of this.root.querySelectorAll('[data-locale-control]')) {
            const locale = control.dataset.localeControl;
            states[locale] = this.textOf(locale) !== '' ? 'filled' : locale === this.needed ? 'needed' : 'empty';
        }
        this.states = states;
    },

    stateOf(locale) {
        return this.states[locale] ?? 'empty';
    },

    statusText(locale) {
        const { textFilled, textEmpty } = this.root.dataset;
        return this.stateOf(locale) === 'filled' ? textFilled : textEmpty;
    },

    canCopyInto(locale) {
        return this.stateOf(locale) !== 'filled' && this.stateOf(this.primary) === 'filled';
    },

    copyInto(locale) {
        const source = this.control(this.primary);
        const target = this.control(locale);
        if (!source || !target) return;

        target.value = source.value;
        target.dispatchEvent(new Event('input', { bubbles: true }));

        // The rich editor shows its textarea's value once told to.
        const editor = target.closest('[x-data="richEditor"]');
        if (editor) window.Alpine?.$data(editor).load(source.value);

        this.refresh();
        (editor?.querySelector('[contenteditable]') ?? target).focus();
    },
});
