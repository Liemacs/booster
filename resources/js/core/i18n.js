/**
 * Language in scripts.
 *
 *   locale()                        the page's language (<html lang>)
 *   choice(':count word|:count words', 3)          "3 words" — forms as trans_choice reads them:
 *                                   by the language's plural rules (ru: one|few|many, ro: one|few|other),
 *                                   or explicit ranges ("{0} none|[1,*] :count")
 *   t('command')                    the few texts scripts need (<script id="dashboard-i18n"> in <head>)
 *   setLocale('ru')                 the language switcher: remembered in a cookie, the page reloads
 *   rememberTimezone()              tells the server the browser's time zone (dates are shown in it)
 */
const CATEGORIES = ['zero', 'one', 'two', 'few', 'many', 'other'];
const YEAR = 60 * 60 * 24 * 365;

let texts = null;

export function locale() {
    return document.documentElement.lang || 'en';
}

export function t(key, fallback = '') {
    if (texts === null) {
        try {
            texts = JSON.parse(document.getElementById('dashboard-i18n')?.textContent || '{}');
        } catch {
            texts = {};
        }
    }

    return texts[key] ?? fallback;
}

/** "{2}" or "[2,*]" in front of a form: the counts it is for. */
function range(form) {
    const found = form.match(/^\s*(?:\{(\d+)\}|\[(\d+|\*),\s*(\d+|\*)\])\s*/);
    if (!found) return null;
    const [whole, exact, from, to] = found;
    const test =
        exact !== undefined
            ? (count) => count === Number(exact)
            : (count) => (from === '*' || count >= Number(from)) && (to === '*' || count <= Number(to));

    return { test, text: form.slice(whole.length) };
}

export function choice(line, count, replace = {}) {
    const forms = String(line ?? '').split('|');
    let form = forms[0];

    if (forms.length > 1) {
        const ranged = forms.map(range);
        const match = ranged.find((item) => item?.test(count));
        if (match) {
            form = match.text;
        } else {
            const plain = forms.map((item, i) => ranged[i]?.text ?? item);
            const rules = new Intl.PluralRules(locale());
            const used = CATEGORIES.filter((category) => rules.resolvedOptions().pluralCategories.includes(category));
            form = plain[Math.max(0, Math.min(used.indexOf(rules.select(count)), plain.length - 1))];
        }
    }

    return Object.entries({ count, ...replace }).reduce(
        (text, [key, value]) => text.replaceAll(`:${key}`, String(value)),
        form,
    );
}

export function setLocale(code) {
    if (!code || code === locale()) return;
    document.cookie = `dashboard_locale=${encodeURIComponent(code)}; path=/; max-age=${YEAR}; SameSite=Lax`;
    // A full reload: the kept sidebar (x-persist) and every text change language together.
    window.location.reload();
}

export function rememberTimezone() {
    const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    if (!zone) return;
    const saved = document.cookie.match(/(?:^|; )dashboard_tz=([^;]*)/)?.[1];
    if (saved === undefined || decodeURIComponent(saved) !== zone) {
        document.cookie = `dashboard_tz=${encodeURIComponent(zone)}; path=/; max-age=${YEAR}; SameSite=Lax`;
    }
}
