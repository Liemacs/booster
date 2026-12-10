/**
 * Code block — `x-data="codeBlock"` (<x-data-display.code-block>): copies
 * the code and says so on the button for a moment (and to screen readers,
 * through the button's own text).
 */
const COPIED_FOR = 1600;

export default () => ({
    copied: false,
    timer: null,

    get copyLabel() {
        return this.copied ? this.$root.dataset.copiedLabel : this.$root.dataset.copyLabel;
    },

    async copy() {
        await navigator.clipboard.writeText(this.$refs.code.textContent);
        this.copied = true;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => (this.copied = false), COPIED_FOR);
    },

    destroy() {
        clearTimeout(this.timer);
    },
});
