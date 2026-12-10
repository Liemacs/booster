/**
 * Password field — `x-data="passwordField"` around <x-forms.password>:
 * show/hide toggle and an optional strength estimate (data-strength).
 *
 * The estimate is a hint for the user, not a policy: the server still
 * validates with Laravel's Password rule.
 */
export default () => ({
    visible: false,
    level: 0,

    init() {
        const input = this.$refs.password;

        if ('strength' in this.$el.dataset) {
            input.addEventListener('input', () => (this.level = this.score(input.value)));
            this.level = this.score(input.value);
        }
    },

    toggle() {
        this.visible = !this.visible;
        this.$refs.password.type = this.visible ? 'text' : 'password';
        this.$refs.password.focus();
    },

    get hidden() {
        return !this.visible;
    },

    get toggleLabel() {
        return this.visible ? this.$root.dataset.hideLabel : this.$root.dataset.showLabel;
    },

    /** 0 empty · 1 weak · 2 fair · 3 good · 4 strong */
    score(value) {
        if (!value) return 0;

        let points = 0;
        if (value.length >= 8) points++;
        if (value.length >= 12) points++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) points++;
        if (/\d/.test(value)) points++;
        if (/[^A-Za-z0-9]/.test(value)) points++;

        return Math.max(1, Math.min(4, points - (value.length < 8 ? 1 : 0)));
    },

    get strengthLabel() {
        return this.level ? this.$root.dataset[`level${this.level}`] : '';
    },

    get strengthWidth() {
        return `width: ${this.level * 25}%`;
    },
});
