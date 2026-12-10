/**
 * Language switcher — `x-data="languageSwitcher"` (<x-navigation.language-switcher>,
 * the language list of <x-navigation.user-menu>).
 *
 * `current` is the page's language; setting it (x-model on a select menu,
 * or a localeOption button) switches: the choice goes to a cookie and the
 * page reloads in the new language (core/i18n.js setLocale).
 */
import { locale, setLocale } from '../core/i18n';

export default () => ({
    get current() {
        return locale();
    },

    set current(code) {
        setLocale(code);
    },

    /** A button with data-locale="ro" (role="menuitemradio" in a menu). */
    localeOption: {
        ':aria-checked'() {
            return String(this.$el.dataset.locale === locale());
        },
        '@click'() {
            setLocale(this.$el.dataset.locale);
        },
    },
});
