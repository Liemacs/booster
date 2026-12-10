/**
 * Theme store — `$store.theme`.
 *
 * Appearance preferences applied instantly on <html>: mode (system | light
 * | dark), brand hue (0–359), base radius (px), density (comfortable |
 * compact), motion (system | reduce) and text size (sm | md | lg). The server renders the saved
 * state from the `dashboard_theme` cookie (App\Dashboard\Theme\ThemeState)
 * and an inline script resolves "system" before first paint, so pages never
 * flash; this store takes over once Alpine boots.
 *
 *   $store.theme.set({ mode: 'dark' })   apply + save
 *   $store.theme.preview({ hue: 150 })   apply only (live preview)
 *   $store.theme.revert()                back to the saved state
 */

const COOKIE = 'dashboard_theme';
const ONE_YEAR = 60 * 60 * 24 * 365;

const systemDark = window.matchMedia('(prefers-color-scheme: dark)');

function readRoot() {
    const root = document.documentElement;

    return {
        mode: root.dataset.theme || 'system',
        hue: Number.parseInt(root.style.getPropertyValue('--brand-hue'), 10) || 262,
        radius: Math.round((Number.parseFloat(root.style.getPropertyValue('--radius')) || 0.5) * 16),
        density: root.dataset.density === 'compact' ? 'compact' : 'comfortable',
        motion: root.dataset.motion === 'reduce' ? 'reduce' : 'system',
        fontSize: ['sm', 'lg'].includes(root.dataset.fontSize) ? root.dataset.fontSize : 'md',
    };
}

/**
 * Swap the theme without every element running its own colour transition:
 * disable transitions, apply, force a style recalculation, re-enable.
 */
function withoutTransitions(update) {
    const root = document.documentElement;
    root.setAttribute('data-theme-switching', '');
    update();
    window.getComputedStyle(root).getPropertyValue('color');
    root.removeAttribute('data-theme-switching');
}

function toggleData(key, value) {
    if (value) {
        document.documentElement.dataset[key] = value;
    } else {
        delete document.documentElement.dataset[key];
    }
}

function apply({ mode, hue, radius, density, motion, fontSize }) {
    const root = document.documentElement;

    root.dataset.theme = mode;
    root.classList.toggle('dark', mode === 'dark' || (mode === 'system' && systemDark.matches));
    root.style.setProperty('--brand-hue', String(hue));
    root.style.setProperty('--radius', `${radius / 16}rem`);
    toggleData('density', density === 'compact' ? 'compact' : null);
    toggleData('motion', motion === 'reduce' ? 'reduce' : null);
    toggleData('fontSize', fontSize === 'sm' || fontSize === 'lg' ? fontSize : null);

    // Embedded documents (preview frames) mirror the theme from this event.
    document.dispatchEvent(new CustomEvent('dashboard:theme-change', { detail: { mode, hue, radius, density, motion, fontSize } }));
}

export default function themeStore() {
    return {
        mode: 'system',
        hue: 262,
        radius: 8,
        density: 'comfortable',
        motion: 'system',
        fontSize: 'md',

        init() {
            Object.assign(this, readRoot());

            systemDark.addEventListener('change', () => {
                if (this.mode === 'system') withoutTransitions(() => apply(this.saved()));
            });

            // wire:navigate swaps the page; keep the (possibly unsaved) theme on <html>.
            document.addEventListener('livewire:navigated', () => apply(this.saved()));
        },

        /** Resolved mode: what the user actually sees. */
        get isDark() {
            return this.mode === 'dark' || (this.mode === 'system' && systemDark.matches);
        },

        saved() {
            return { mode: this.mode, hue: this.hue, radius: this.radius, density: this.density, motion: this.motion, fontSize: this.fontSize };
        },

        set(prefs) {
            const modeChanged = prefs.mode !== undefined && prefs.mode !== this.mode;

            Object.assign(this, prefs);
            this.render(this.saved(), { crossfade: modeChanged });
            this.persist();
        },

        preview(prefs) {
            this.render({ ...this.saved(), ...prefs });
        },

        revert() {
            this.render(this.saved());
        },

        render(state, { crossfade = false } = {}) {
            const update = () => withoutTransitions(() => apply(state));

            // A crossfade only fades: reduced motion keeps it.
            if (crossfade && document.startViewTransition) {
                document.startViewTransition(update);
            } else {
                update();
            }
        },

        persist() {
            const value = encodeURIComponent(JSON.stringify(this.saved()));
            document.cookie = `${COOKIE}=${value}; path=/; max-age=${ONE_YEAR}; samesite=lax`;
        },
    };
}
