/**
 * Keyboard shortcuts that work on every keyboard layout.
 *
 * event.key is what the key types: with a Russian or Greek layout the K
 * key types "л" or "κ", so Ctrl+K would never match — and the browser,
 * which reads the physical key, would take it instead (Chrome: address
 * bar). latinKey() gives the key as a Latin layout names it: the typed
 * character when it is ASCII (so Dvorak and AZERTY keep their letters),
 * otherwise the physical key (event.code).
 *
 *   latinKey(event) === 'k'     Ctrl+K, Ctrl+Л, Ctrl+К
 *   latinKey(event) === '['     "[" or the "х" key of a Russian layout
 */
const PUNCTUATION = {
    BracketLeft: '[',
    BracketRight: ']',
    Slash: '/',
    Backslash: '\\',
    Period: '.',
    Comma: ',',
    Semicolon: ';',
    Quote: "'",
    Backquote: '`',
    Minus: '-',
    Equal: '=',
};

export function latinKey(event) {
    const { key = '', code = '' } = event;

    if (key.length === 1 && key.charCodeAt(0) < 128) return key.toLowerCase();
    if (/^Key[A-Z]$/.test(code)) return code.slice(3).toLowerCase();
    if (/^Digit\d$/.test(code)) return code.slice(5);

    return PUNCTUATION[code] ?? key.toLowerCase();
}
