/**
 * Text area — `x-data="textArea"`: grows with its content (data-autosize,
 * capped by data-max-rows) and counts characters against maxlength.
 */
export default () => ({
    count: 0,
    limit: null,

    init() {
        const area = this.$refs.input;
        this.limit = Number(area.getAttribute('maxlength')) || null;

        const update = () => {
            this.count = area.value.length;
            if ('autosize' in this.$el.dataset) this.fit();
        };

        area.addEventListener('input', update);
        // wire:model fills the text after this runs, and the server may change it (Discard, a draft): follow the value.
        const model = [...area.attributes].find((attribute) => attribute.name.startsWith('wire:model'))?.value;
        // $wire.$watch takes the dotted path as it is, so list rows (state.steps.0.text) work too.
        if (model && this.$wire) this.$wire.$watch(model, () => this.$nextTick(update));
        this.$nextTick(update);
    },

    fit() {
        const area = this.$refs.input;
        const maxRows = Number(this.$el.dataset.maxRows) || 0;
        const style = window.getComputedStyle(area);
        const lineHeight = Number.parseFloat(style.lineHeight) || 20;
        const chrome = Number.parseFloat(style.paddingTop) + Number.parseFloat(style.paddingBottom)
            + Number.parseFloat(style.borderTopWidth) + Number.parseFloat(style.borderBottomWidth);

        area.style.height = 'auto';
        const wanted = area.scrollHeight + Number.parseFloat(style.borderTopWidth) + Number.parseFloat(style.borderBottomWidth);
        const ceiling = maxRows ? maxRows * lineHeight + chrome : Infinity;

        area.style.height = `${Math.min(wanted, ceiling)}px`;
        area.style.overflowY = wanted > ceiling ? 'auto' : 'hidden';
    },

    get counterText() {
        return this.limit ? `${this.count} / ${this.limit}` : String(this.count);
    },

    /** Colour of the counter: normal, close to the limit, at the limit. */
    get counterTone() {
        if (!this.limit) return 'normal';
        if (this.count >= this.limit) return 'full';

        return this.count >= this.limit * 0.9 ? 'near' : 'normal';
    },
});
