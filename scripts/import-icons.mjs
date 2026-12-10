/**
 * Imports the curated icon set from the local reference library (E:\refs,
 * decision D2 in PLAN.md) into resources/svg/icons/{outline,solid}.
 *
 * Only the icons listed below are copied, under semantic names. Each file
 * is normalised: no width/height (sized by CSS), redundant full-viewBox
 * clip paths removed, remaining ids prefixed with the icon name, colours
 * checked to be currentColor only. SOURCE.md records where every icon
 * came from.
 *
 * Brand logos (social platforms, OpenAI) come from the brand library next to
 * it (E:\refs\svg\icons, approved by the owner as an amendment to D2), named
 * brand-*: in their own colours, only their black follows the text colour
 * (currentColor) so a black logo turns white in the dark theme.
 *
 * Usage: npm run icons:import   (ICONS_SOURCE overrides the source folder)
 */
import { existsSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const SOURCE = process.env.ICONS_SOURCE ?? 'E:/refs/svg/icons-ui';
const BRANDS_SOURCE = process.env.BRANDS_SOURCE ?? 'E:/refs/svg/icons';
const TARGET = new URL('../resources/svg/icons/', import.meta.url);

/** Brand logos: semantic name → "folder/file" in the brand library (the colour variants; light = drawn in black). */
const BRANDS = {
    'brand-facebook': 'facebook/default.svg',
    'brand-instagram': 'instagram/default.svg',
    'brand-linkedin': 'linkedin/default.svg',
    'brand-x': 'x-formerly-twitter/light.svg',
    'brand-youtube': 'youtube/default.svg',
    'brand-tiktok': 'tiktok/light.svg',
    'brand-telegram': 'telegram/default.svg',
    'brand-whatsapp': 'whatsapp/default.svg',
    'brand-openai': 'openai/light.svg',
};

/** semantic name → source "category/icon" (or { from, rotate }) */
const ICONS = {
    // Navigation & layout
    home: 'ui/home',
    dashboard: 'settings/widget',
    grid: 'ui/grid',
    layout: 'ui/layout',
    list: 'list/list',
    table: 'newicons/grid2',
    columns: 'newicons/row-horizontal',
    menu: 'ui/menu',
    sidebar: 'it/sidebar2',
    layers: 'tools/layers',

    // People
    user: 'users/user',
    users: 'users/users',
    'user-plus': 'users/user-add',
    'user-minus': 'users/user-minus',
    'user-check': 'users/user-check',
    'user-circle': 'users/user-circle',

    // Chevrons & arrows
    'chevron-up': 'arrows/angle-up',
    'chevron-down': 'arrows/angle-down',
    'chevron-left': 'arrows/angle-left',
    'chevron-right': 'arrows/angle-right',
    'chevrons-left': 'arrows/angles-left',
    'chevrons-right': 'arrows/angles-right',
    'chevron-up-down': 'arrows/chevron-expand-y',
    'arrow-up': 'arrows/arrow-up',
    'arrow-down': 'arrows/arrow-down',
    'arrow-left': 'arrows/arrow-left',
    'arrow-right': 'arrows/arrow-right',
    'arrow-up-right': 'arrows/arrow-up-right',
    'external-link': 'arrows/arrow-up-right-square',
    refresh: 'arrows/refresh',
    undo: 'newicons/undo3',
    redo: 'newicons/redo3',
    sort: 'arrows/sort-v',
    'sort-asc': 'list/sort-asc',
    'sort-desc': 'list/sort-desc',

    // Actions
    plus: 'ui/plus',
    minus: 'ui/minus',
    'plus-circle': 'ui/plus-circle',
    x: 'ui/x',
    'x-circle': 'ui/x-circle',
    check: 'ui/check',
    'check-circle': 'ui/check-circle',
    trash: 'ui/trash3',
    pencil: 'messages/pen',
    edit: 'messages/pen-square',
    copy: 'ui/copy',
    download: 'arrows-action/download',
    upload: 'arrows-action/upload',
    filter: 'ui/filter',
    search: 'search/search',
    'more-horizontal': 'ui/more-h',
    'more-vertical': { from: 'ui/more-h', rotate: 90 },
    grip: 'ui/reorder',
    archive: 'notes/archive',
    send: 'messages/send',
    paperclip: 'messages/paperclip',
    link: 'text-formatting/link',
    'link-off': 'ui/link-off',
    share: 'ui/share',
    'log-in': 'arrows-action/login',
    'log-out': 'arrows-action/logout',

    // Feedback & status
    info: 'ui/info-circle',
    'alert-circle': 'ui/alert-circle',
    'alert-triangle': 'ui/alert-triangle',
    help: 'ui/help-circle',
    bell: 'notifications/bell',
    'bell-off': 'notifications/bell-off',
    loader: 'ui/loader',
    sparkles: 'ui/sparkles',
    bolt: 'ui/bolt',

    // Security
    eye: 'security/eye',
    'eye-off': 'security/eye-off',
    lock: 'security/lock',
    unlock: 'security/unlock',
    key: 'security/key',
    shield: 'security/shield',
    'shield-check': 'security/shield-check',

    // Objects
    settings: 'settings/gear',
    sliders: 'settings/sliders',
    command: 'it/command',
    keyboard: 'devices/keyboard',
    mail: 'messages/envelope',
    inbox: 'messages/inbox',
    message: 'messages/chat',
    phone: 'call/phone',
    mic: 'video/mic',
    calendar: 'time/calendar',
    clock: 'time/clock',
    file: 'files/file',
    'file-text': 'files/file-text',
    folder: 'folders/folder',
    'folder-open': 'folders/folder-open',
    image: 'video/image',
    database: 'ui/database',
    package: 'ui/package',
    globe: 'map/globe',
    'credit-card': 'money/credit-card',
    cart: 'shopping/cart',
    tag: 'money/tag',
    star: 'like/star',
    heart: 'like/heart',
    activity: 'newicons/activity',

    // Data
    'chart-bar': 'business/chart-bar',
    'chart-line': 'business/chart-line',
    'chart-pie': 'business/chart-pie',
    'trending-up': 'arrows/arrow-up-right',
    'trending-down': 'arrows/arrow-down-right',

    // Theme
    sun: 'weather/sun',
    moon: 'weather/moon',
    monitor: 'devices/monitor',

    // Text editor
    bold: 'text-formatting/bold',
    italic: 'text-formatting/italic',
    underline: 'text-formatting/underline',
    heading: 'text-formatting/text',
    'list-bullet': 'text-formatting/unordered-list',
    'list-ordered': 'text-formatting/ordered-list',
    quote: 'newicons/quote-up',
    code: 'newicons/code2',
    eraser: 'text-formatting/eraser',
};

const WEIGHTS = { outline: 'outline.svg', solid: 'filled.svg' };

function normalise(svg, name, rotate, logo = false) {
    let out = svg.replace(/\r?\n\s*/g, '').trim();

    // Sized by CSS, not by the file.
    out = out.replace(/<svg([^>]*?)\s+width="[^"]*"/, '<svg$1').replace(/<svg([^>]*?)\s+height="[^"]*"/, '<svg$1');

    // Figma exports wrap everything in a clip path equal to the viewBox — redundant.
    out = out.replace(
        /<g clip-path="url\(#([^)]+)\)">([\s\S]*?)<\/g><defs><clipPath id="\1"><rect width="24" height="24" fill="white"\/><\/clipPath><\/defs>/,
        '$2',
    );

    // Any id left must stay unique across icons.
    out = out
        .replace(/id="([^"]+)"/g, `id="${name}-$1"`)
        .replace(/url\(#([^)]+)\)/g, `url(#${name}-$1)`)
        .replace(/href="#([^"]+)"/g, `href="#${name}-$1"`);

    if (rotate) {
        out = out.replace(/^(<svg[^>]*>)([\s\S]*)(<\/svg>)$/, `$1<g transform="rotate(${rotate} 12 12)">$2</g>$3`);
    }

    const colours = out.match(/(fill|stroke)="(?!currentColor|none)[^"]*"/g);
    if (colours && !logo) throw new Error(`${name}: hard-coded colour ${colours[0]}`);

    return out;
}

/**
 * A logo in its own colours, cleaned to the icon rules: no title, size or
 * stylesheet (a class inside an inline SVG would style the whole page), its
 * colours as attributes, only the ids it references, its black in
 * currentColor, drawn in the 24px box.
 */
function normaliseBrand(svg, name) {
    let out = svg.replace(/\r?\n\s*/g, '').replace(/<title>[\s\S]*?<\/title>|<!--[\s\S]*?-->/g, '').trim();

    // Class rules (.cls-1{fill:#fe2c55}) and style="fill:…" become attributes; defaults go.
    const rules = Object.fromEntries([...out.matchAll(/\.([\w-]+)\{([^}]*)\}/g)].map((m) => [m[1], m[2]]));
    const DEFAULTS = ['fill-opacity:1', 'stroke:none', 'fill-rule:nonzero', 'opacity:1'];
    const attributes = (css) =>
        css
            .split(';')
            .map((declaration) => declaration.split(':').map((part) => part.trim()))
            .filter(([property, value]) => property && value && !DEFAULTS.includes(`${property}:${value}`))
            .map(([property, value]) => ` ${property}="${value}"`)
            .join('');

    out = out
        .replace(/<style>[\s\S]*?<\/style>/g, '')
        .replace(/<defs><\/defs>/g, '')
        .replace(/\sclass="([^"]+)"/g, (m, names) => attributes(names.split(/\s+/).map((c) => rules[c] ?? '').join(';')))
        .replace(/\sstyle="([^"]*)"/g, (m, css) => attributes(css))
        .replace(/xlink:href=/g, 'href=')
        .replace(/\sxmlns:xlink="[^"]*"/, '')
        .replace(/^<svg[^>]*>/, (root) => root.replace(/\s(role|width|height|preserveAspectRatio|id)="[^"]*"/g, ''));

    // Ids nothing points at (editor layer names) go.
    out = out.replace(/\sid="([^"]+)"/g, (m, id) => (out.includes(`#${id})`) || out.includes(`"#${id}"`) ? m : ''));

    // Black follows the text colour, as does anything drawn without a colour.
    out = out.replace(/(fill|stroke)="(#000|#000000|black)"/gi, '$1="currentColor"');
    if (!/^<svg[^>]*\sfill=/.test(out)) out = out.replace(/^<svg\b/, '<svg fill="currentColor"');

    // Every icon draws in a 24px box: a logo drawn at another size is scaled
    // to fit and centred, its proportions kept.
    const [x, y, w, h] = out.match(/viewBox="([^"]+)"/)[1].split(/[\s,]+/).map(Number);
    if (x !== 0 || y !== 0 || w !== 24 || h !== 24) {
        const scale = 24 / Math.max(w, h);
        const round = (n) => +n.toFixed(4);
        const dx = round((24 - w * scale) / 2 - x * scale);
        const dy = round((24 - h * scale) / 2 - y * scale);

        out = out
            .replace(/viewBox="[^"]+"/, 'viewBox="0 0 24 24"')
            .replace(/^(<svg[^>]*>)([\s\S]*)(<\/svg>)$/, `$1<g transform="translate(${dx} ${dy}) scale(${+scale.toFixed(6)})">$2</g>$3`);
    }

    return normalise(out, name, undefined, true);
}

rmSync(TARGET, { recursive: true, force: true });
for (const weight of Object.keys(WEIGHTS)) mkdirSync(new URL(weight, TARGET), { recursive: true });

const rows = [];
const missing = [];

for (const [name, spec] of Object.entries(ICONS)) {
    const { from, rotate } = typeof spec === 'string' ? { from: spec } : spec;

    for (const [weight, file] of Object.entries(WEIGHTS)) {
        const path = join(SOURCE, from, file);

        if (!existsSync(path)) {
            if (weight === 'outline') missing.push(`${name} ← ${from}`);
            continue;
        }

        writeFileSync(new URL(`${weight}/${name}.svg`, TARGET), normalise(readFileSync(path, 'utf8'), name, rotate) + '\n');
    }

    rows.push(`| \`${name}\` | \`${from}\`${rotate ? ` (rotated ${rotate}°)` : ''} |`);
}

const brandRows = [];

for (const [name, from] of Object.entries(BRANDS)) {
    const path = join(BRANDS_SOURCE, from);

    if (!existsSync(path)) {
        missing.push(`${name} ← ${from}`);
        continue;
    }

    writeFileSync(new URL(`outline/${name}.svg`, TARGET), normaliseBrand(readFileSync(path, 'utf8'), name) + '\n');
    brandRows.push(`| \`${name}\` | \`${from}\` |`);
}

if (missing.length) {
    console.error(`Missing source icons:\n  ${missing.join('\n  ')}`);
    process.exit(1);
}

writeFileSync(
    new URL('SOURCE.md', TARGET),
    `# Icon sources

Generated by \`npm run icons:import\` (scripts/import-icons.mjs) — do not edit by hand.

All icons come from the project owner's local reference library
(\`E:\\refs\\svg\\icons-ui\`, the "reicon" set), selected in decision D2 of
PLAN.md. The set does not state an upstream licence; check it before
redistributing the framework publicly.

\`outline/\` holds the outline weight, \`solid/\` the filled weight (used for
active states). Files are normalised: no width/height, redundant clip paths
removed, ids prefixed with the icon name, colours are currentColor only.

| Name | Source (\`icons-ui/\`) |
|---|---|
${rows.join('\n')}

## Brand logos

From the brand library next to it (\`E:\\refs\\svg\\icons\`), approved by the
project owner for naming platforms (an amendment to D2). They are their
owners' trademarks, shown only to identify each platform; in their own
colours, their black in currentColor (white in the dark theme), fitted to
the 24px box. Outline weight only.

| Name | Source (\`icons/\`) |
|---|---|
${brandRows.join('\n')}
`,
);

console.log(`Imported ${rows.length} icons and ${brandRows.length} brand logos into resources/svg/icons/{outline,solid}.`);
