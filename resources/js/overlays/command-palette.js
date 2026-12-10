/**
 * Command palette — `x-data="commandPalette"` on <livewire:dashboard.command-palette>.
 *
 * Opens with ⌘K / Ctrl K (any keyboard layout), "/" outside text fields,
 * or the `dashboard:command-palette` window event (the header's search).
 * Empty, it offers the recent entries, the pages and the actions; typed
 * into, it ranks pages and actions in the browser — the letters in a
 * row first, then word starts ("gs" → General settings); every word
 * typed must be in the label, its description or keywords; diacritics
 * ignored — with the matched letters in bold, and from two letters on
 * asks the server's SearchProviders (debounced, cached per query, a
 * skeleton while it waits, late answers to older queries dropped).
 *
 * Keys: ↑ ↓ move (around the ends), Enter opens, ⌘/Ctrl Enter opens a
 * link in a new tab, Escape closes. Focus stays in the field; the list
 * follows with aria-activedescendant.
 *
 * Actions run `theme:toggle`, `theme:light|dark|system`, `sidebar:toggle`,
 * or send any other name as a `dashboard:command` window event.
 */
import { isApple } from '../components/platform-key';
import { latinKey } from '../core/keys';
import { visit } from '../core/navigate';

const RECENT_KEY = 'dashboard:palette-recent';
const SEARCH_DELAY = 250; // as every other search that asks the server
const MIN_SEARCH = 2;

/** One character, without its accents, lower case: positions stay those of the label. */
function fold(char) {
    return (
        char
            .normalize('NFD')
            .replace(/\p{Diacritic}/gu, '')
            .toLowerCase() || char
    );
}

const SEPARATOR = /[\s\-_/.,:(“”"']/;

/** Where `wanted` sits in `chars` letter for letter, or -1. */
function indexOf(chars, wanted) {
    for (let at = 0; at <= chars.length - wanted.length; at++) {
        if (wanted.every((char, offset) => chars[at + offset] === char)) return at;
    }

    return -1;
}

/**
 * The letters of `wanted` in order, each at the start of a word or right
 * after the previous one: "gs" and "gen set" find "General settings";
 * scattered letters ("cmp" in "Components") do not.
 */
function initials(chars, wanted, startsWord, from = 0, previous = -2, hits = []) {
    if (hits.length === wanted.length) return hits;
    for (let i = from; i < chars.length; i++) {
        if (chars[i] !== wanted[hits.length] || !(startsWord(i) || i === previous + 1)) continue;
        const found = initials(chars, wanted, startsWord, i + 1, i, [...hits, i]);
        if (found) return found;
    }

    return null;
}

/**
 * Where a word of the query matches a label: in a row (best, more so at a
 * word start), or as word starts and runs ("gs" → General settings).
 * null when it does not match.
 * @returns {{ score: number, hits: number[] } | null}
 */
export function match(text, query) {
    const chars = [...text].map(fold);
    const wanted = [...query.trim()].map(fold);
    if (!wanted.length) return { score: 0, hits: [] };

    const startsWord = (i) => i === 0 || SEPARATOR.test(chars[i - 1]);
    const at = indexOf(chars, wanted);
    if (at >= 0) {
        return { score: 1000 - at + (startsWord(at) ? 300 : 0), hits: wanted.map((_, offset) => at + offset) };
    }

    const hits = initials(
        chars,
        wanted.filter((char) => !/\s/.test(char)),
        startsWord,
    );

    return hits ? { score: 500 - hits[0], hits } : null;
}

/** Whether `text` holds the word as typed (descriptions and keywords: no scattered letters). */
function mentions(text, word) {
    return indexOf([...text].map(fold), [...word].map(fold)) >= 0;
}

/** The label cut into plain and matched runs, for <span>s. */
function parts(text, hits) {
    const hit = new Set(hits);
    const runs = [];
    [...text].forEach((char, i) => {
        const last = runs.at(-1);
        if (last && last.hit === hit.has(i)) last.text += char;
        else runs.push({ text: char, hit: hit.has(i) });
    });

    return runs;
}

/**
 * Entries that match, best first. The whole query against the label
 * first; otherwise every typed word must match the label (its letters
 * marked) or appear in the hint or the keywords.
 */
function rank(entries, query) {
    const words = query.trim().split(/\s+/);

    return entries
        .map((entry) => {
            const whole = match(entry.label, query);
            if (whole) return { entry, score: whole.score + 2000, hits: whole.hits };

            const other = `${entry.hint ?? ''} ${entry.keywords ?? ''}`;
            let score = 0;
            const hits = [];
            for (const word of words) {
                const inLabel = match(entry.label, word);
                if (inLabel) {
                    score += inLabel.score;
                    hits.push(...inLabel.hits);
                } else if (mentions(other, word)) {
                    score += 100;
                } else {
                    return null;
                }
            }

            return { entry, score, hits };
        })
        .filter(Boolean)
        .sort((a, b) => b.score - a.score)
        .map(({ entry, hits }) => ({ ...entry, parts: parts(entry.label, hits) }));
}

function editable(target) {
    return (
        target instanceof Element &&
        !!target.closest('input, textarea, select, [contenteditable]:not([contenteditable="false"])')
    );
}

export default () => {
    const cache = new Map(); // query → server groups
    let timer = null;
    let memo = null;

    return {
        open: false,
        query: '',
        active: 0,
        pages: [],
        actions: [],
        recent: [],
        server: [],
        loading: false,
        searches: false,
        recentLimit: 5,
        root: null,
        onEvent: null,
        onKeydown: null,

        option: {
            '@pointermove'() {
                const index = Number(this.$el.dataset.index);
                if (index !== this.active) this.active = index;
            },
            '@mousedown.prevent'() {
                // Focus stays in the field.
            },
            '@click'(event) {
                this.run(this.flat[Number(this.$el.dataset.index)], event);
            },
        },

        init() {
            this.root = this.$el;
            const data = this.$el.dataset;
            this.pages = JSON.parse(data.pages || '[]');
            this.actions = JSON.parse(data.actions || '[]');
            this.searches = data.searches !== undefined;
            this.recentLimit = Number(data.recent ?? 5);

            this.onEvent = () => this.show();
            this.onKeydown = (event) => this.onWindowKeydown(event);
            window.addEventListener('dashboard:command-palette', this.onEvent);
            window.addEventListener('keydown', this.onKeydown);
            this.$watch('query', () => this.onQuery());
        },

        destroy() {
            window.removeEventListener('dashboard:command-palette', this.onEvent);
            window.removeEventListener('keydown', this.onKeydown);
            clearTimeout(timer);
        },

        onWindowKeydown(event) {
            if (event.defaultPrevented || event.altKey) return;
            const key = latinKey(event);
            const mod = isApple ? event.metaKey && !event.ctrlKey : event.ctrlKey && !event.metaKey;

            if (mod && !event.shiftKey && key === 'k') {
                event.preventDefault();
                this.open ? this.close() : this.show();
            } else if (key === '/' && !mod && !this.open && !editable(event.target)) {
                event.preventDefault();
                this.show();
            }
        },

        show() {
            if (this.open) return;
            this.query = '';
            this.server = [];
            this.loading = false;
            this.active = 0;
            this.recent = this.readRecent();
            this.open = true;
            this.$nextTick(() => this.$refs.input.focus());
        },

        close() {
            this.open = false;
            clearTimeout(timer);
        },

        onQuery() {
            this.active = 0;
            this.$refs.list?.scrollTo({ top: 0 });
            clearTimeout(timer);

            const query = this.query.trim();
            if (!this.searches || query.length < MIN_SEARCH) {
                this.server = [];
                this.loading = false;
                return;
            }
            if (cache.has(query)) {
                this.server = cache.get(query);
                this.loading = false;
                return;
            }

            this.loading = true;
            timer = setTimeout(async () => {
                const groups = await this.$wire.search(query);
                cache.set(query, groups);
                // An answer to an older query is dropped.
                if (this.query.trim() !== query) return;
                this.server = groups;
                this.loading = false;
            }, SEARCH_DELAY);
        },

        /** The groups shown now; every entry numbered in reading order. */
        get sections() {
            const { query, server, recent, pages, actions } = this;
            if (memo && memo.query === query && memo.server === server && memo.recent === recent) return memo.sections;

            const labels = this.root.dataset;
            const typed = query.trim();
            const sections = [];
            const add = (key, label, entries) => entries.length && sections.push({ key, label, entries });

            if (!typed) {
                add('recent', labels.recentLabel, recent);
                add('pages', labels.pagesLabel, pages);
                add('actions', labels.actionsLabel, actions);
            } else {
                add('pages', labels.pagesLabel, rank(pages, typed));
                add('actions', labels.actionsLabel, rank(actions, typed));
                for (const group of server) {
                    const entries = group.results.map((result) => ({
                        ...result,
                        key: `result:${result.id}`,
                        hint: result.description,
                        parts: parts(result.label, match(result.label, typed)?.hits ?? []),
                    }));
                    add(`search:${group.label}`, group.label, entries);
                }
            }

            let index = 0;
            for (const section of sections) {
                section.entries = section.entries.map((entry) => ({
                    ...entry,
                    index: index++,
                    parts: entry.parts ?? [{ text: entry.label, hit: false }],
                }));
            }

            memo = { query, server, recent, sections };
            return sections;
        },

        get flat() {
            return this.sections.flatMap((section) => section.entries);
        },

        get empty() {
            return this.query.trim() !== '' && !this.loading && this.flat.length === 0;
        },

        get activeId() {
            return this.open && this.flat[this.active] ? this.optionId(this.active) : null;
        },

        optionId(index) {
            return `command-palette-option-${index}`;
        },

        isActive(index) {
            return String(index === this.active);
        },

        iconHref(entry) {
            return this.root.dataset.sprite + (entry.icon ?? (entry.run ? 'command' : 'arrow-right'));
        },

        avatarStyle(entry) {
            return { '--avatar-hue': entry.hue };
        },

        emptyText() {
            return this.root.dataset.emptyLabel.replace(':query', this.query.trim());
        },

        move(step) {
            const count = this.flat.length;
            if (!count) return;
            this.active = (this.active + step + count) % count;
            this.$nextTick(() =>
                document.getElementById(this.optionId(this.active))?.scrollIntoView({ block: 'nearest' }),
            );
        },

        onInputKeydown(event) {
            switch (event.key) {
                case 'ArrowDown':
                case 'ArrowUp':
                    event.preventDefault();
                    return this.move(event.key === 'ArrowDown' ? 1 : -1);
                case 'Enter':
                    event.preventDefault();
                    return this.run(this.flat[this.active], event);
                case 'Tab':
                    // Nothing else to reach in here.
                    event.preventDefault();
            }
        },

        run(entry, event) {
            if (!entry) return;
            this.remember(entry);
            this.close();

            if (entry.run) return this.command(entry.run);
            if (!entry.href) return;
            if (entry.external || event?.metaKey || event?.ctrlKey) window.open(entry.href, '_blank', 'noopener');
            else visit(entry.href);
        },

        command(name) {
            const theme = this.$store.theme;
            switch (name) {
                case 'theme:toggle':
                    return theme.set({ mode: theme.isDark ? 'light' : 'dark' });
                case 'theme:light':
                case 'theme:dark':
                case 'theme:system':
                    return theme.set({ mode: name.slice(6) });
                case 'sidebar:toggle':
                    return window.dispatchEvent(new CustomEvent('dashboard:sidebar-toggle'));
                default:
                    window.dispatchEvent(new CustomEvent('dashboard:command', { detail: { command: name } }));
            }
        },

        /** Recent entries live in this browser; pages and actions take their current label. */
        readRecent() {
            if (!this.recentLimit) return [];
            let saved = [];
            try {
                saved = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
            } catch {
                saved = [];
            }
            const current = new Map([...this.pages, ...this.actions].map((entry) => [entry.key, entry]));

            return (Array.isArray(saved) ? saved : [])
                .map((entry) => (entry?.key?.startsWith('result:') ? entry : current.get(entry?.key)))
                .filter(Boolean)
                .slice(0, this.recentLimit);
        },

        remember(entry) {
            if (!this.recentLimit) return;
            const { key, label, hint, href, run, icon, shortcut, initials, hue, external } = entry;
            const saved = { key, label, hint, href, run, icon, shortcut, initials, hue, external };
            const list = [saved, ...this.readRecent().filter((item) => item.key !== key)].slice(0, this.recentLimit);
            try {
                localStorage.setItem(RECENT_KEY, JSON.stringify(list));
            } catch {
                // Private mode or storage full: nothing remembered.
            }
        },
    };
};
