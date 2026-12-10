/**
 * WCAG contrast check for the design tokens (resources/css/tokens.css).
 *
 * Reads the light (:root) and dark (.dark) token blocks, resolves var() and
 * calc(), converts OKLCH to sRGB (reducing chroma for out-of-gamut colours,
 * as browsers do) and checks every text/background pair against WCAG AA:
 * 4.5:1 for text, 3:1 for UI boundaries (focus ring, control and field outlines).
 * Colours built on --brand-hue are checked around the whole hue circle,
 * because the primary colour can be changed at runtime.
 *
 * Usage: npm run tokens:check        (exit code 1 on any failure)
 */
import { readFileSync } from 'node:fs';

const css = readFileSync(new URL('../resources/css/tokens.css', import.meta.url), 'utf8');

const TEXT = 4.5;
const UI = 3;

const PAIRS = [
    // [foreground, background, minimum]
    ...['background', 'card', 'popover', 'muted', 'subtle', 'subtle-hover'].map((bg) => ['foreground', bg, TEXT]),
    ['primary-foreground', 'primary-hover', TEXT],
    ['danger-foreground', 'danger-hover', TEXT],
    ...['background', 'card', 'muted', 'popover'].map((bg) => ['muted-foreground', bg, TEXT]),
    ['sidebar-foreground', 'sidebar', TEXT],
    ...['primary', 'success', 'warning', 'danger', 'info'].flatMap((tone) => [
        [`${tone}-foreground`, tone, TEXT],
        [`${tone}-ink`, `${tone}-soft`, TEXT],
        [`${tone}-ink`, 'card', TEXT],
        [`${tone}-ink`, 'background', TEXT],
    ]),
    ['ring', 'background', UI],
    ['ring', 'card', UI],
    ['control', 'card', UI],
    ['control', 'background', UI],
    // A field's outline is what shows where to type (WCAG 1.4.11).
    ['input', 'card', UI],
    ['input', 'background', UI],
    ['input', 'popover', UI],
    ['input', 'muted', UI],
];

function block(selector) {
    const match = css.match(new RegExp(`(?:^|\\n)${selector.replace('.', '\\.')}\\s*\\{([\\s\\S]*?)\\n\\}`));
    if (!match) throw new Error(`Block ${selector} not found in tokens.css`);
    return Object.fromEntries(
        [...match[1].matchAll(/--([\w-]+)\s*:\s*([^;]+);/g)].map(([, name, value]) => [name, value.trim()]),
    );
}

function resolve(name, vars, depth = 0) {
    if (depth > 10) throw new Error(`Circular reference at --${name}`);
    const value = vars[name];
    if (value === undefined) throw new Error(`Unknown token --${name}`);
    return value
        .replace(/var\(--([\w-]+)\)/g, (_, ref) => resolve(ref, vars, depth + 1))
        .replace(/calc\(([^()]+)\)/g, (_, expr) => {
            if (!/^[\d.\s*+/-]+$/.test(expr)) throw new Error(`Unsupported calc(${expr})`);
            return String(Function(`return (${expr})`)());
        });
}

function parseOklch(value) {
    const match = value.match(/^oklch\(\s*([\d.]+)\s+([\d.]+)\s+([\d.]+)\s*(?:\/\s*[\d.]+\s*)?\)$/);
    if (!match) throw new Error(`Not an oklch() colour: ${value}`);
    return match.slice(1, 4).map(Number);
}

function oklchToLinearSrgb([l, c, h]) {
    const a = c * Math.cos((h * Math.PI) / 180);
    const b = c * Math.sin((h * Math.PI) / 180);
    const l_ = (l + 0.3963377774 * a + 0.2158037573 * b) ** 3;
    const m_ = (l - 0.1055613458 * a - 0.0638541728 * b) ** 3;
    const s_ = (l - 0.0894841775 * a - 1.291485548 * b) ** 3;
    return [
        4.0767416621 * l_ - 3.3077115913 * m_ + 0.2309699292 * s_,
        -1.2684380046 * l_ + 2.6097574011 * m_ - 0.3413193965 * s_,
        -0.0041960863 * l_ - 0.7034186147 * m_ + 1.707614701 * s_,
    ];
}

const inGamut = (rgb) => rgb.every((v) => v >= -1e-4 && v <= 1 + 1e-4);

/** Relative luminance, after reducing chroma until the colour fits in sRGB. */
function luminance(oklch) {
    let [l, c, h] = oklch;
    let rgb = oklchToLinearSrgb([l, c, h]);
    if (!inGamut(rgb)) {
        let low = 0;
        let high = c;
        for (let i = 0; i < 24; i++) {
            const mid = (low + high) / 2;
            if (inGamut(oklchToLinearSrgb([l, mid, h]))) low = mid;
            else high = mid;
        }
        rgb = oklchToLinearSrgb([l, low, h]);
    }
    const [r, g, b] = rgb.map((v) => Math.min(1, Math.max(0, v)));
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

function contrast(a, b) {
    const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x);
    return (hi + 0.05) / (lo + 0.05);
}

const light = block(':root');
const themes = { light, dark: { ...light, ...block('.dark') } };
const hues = Array.from({ length: 36 }, (_, i) => i * 10);

let failures = 0;

for (const [theme, vars] of Object.entries(themes)) {
    console.log(`\n${theme.toUpperCase()}`);
    for (const [fg, bg, min] of PAIRS) {
        const usesHue = /brand-hue/.test(`${vars[fg]} ${vars[bg]}`) || /primary|ring/.test(`${fg} ${bg}`);
        let worst = { ratio: Infinity, hue: null };
        for (const hue of usesHue ? hues : [Number(light['brand-hue'])]) {
            const scoped = { ...vars, 'brand-hue': String(hue) };
            const ratio = contrast(parseOklch(resolve(fg, scoped)), parseOklch(resolve(bg, scoped)));
            if (ratio < worst.ratio) worst = { ratio, hue };
        }
        const ok = worst.ratio >= min;
        if (!ok) failures++;
        const where = usesHue ? ` (worst at hue ${worst.hue})` : '';
        console.log(`  ${ok ? '✓' : '✗'} ${fg.padEnd(22)} on ${bg.padEnd(14)} ${worst.ratio.toFixed(2).padStart(5)} ≥ ${min}${where}`);
    }
}

console.log(failures ? `\n${failures} pair(s) below WCAG AA.` : '\nAll pairs meet WCAG AA.');
process.exit(failures ? 1 : 0);
