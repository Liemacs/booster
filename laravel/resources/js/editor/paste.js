/**
 * Clean-up of pasted HTML before ProseMirror reads it. The editor's schema
 * already drops every element and mark it does not know; this removes what
 * would still get through or confuse it:
 *   - comments (Word's conditional comments hold whole documents),
 *   - <style>, <meta>, <xml>, <title> blocks and Word's <o:p> tags,
 *   - Google Docs' wrapper <b id="docs-internal-guid-…">, which would
 *     otherwise make the whole paste bold.
 * Inline styles stay: bold / italic set by style (Google Docs) are
 * recognised by the marks.
 */
export function cleanPastedHtml(html) {
    return html
        .replace(/<!--[\s\S]*?-->/g, '')
        .replace(/<(style|xml|title)\b[^>]*>[\s\S]*?<\/\1>/gi, '')
        .replace(/<(meta|link)\b[^>]*>/gi, '')
        .replace(/<\/?o:p>/gi, '')
        .replace(/<b\b[^>]*id="docs-internal-guid[^"]*"[^>]*>([\s\S]*)<\/b>/i, '$1');
}
