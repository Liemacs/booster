/**
 * Slug field — `x-data="slugField({ source, model, lock, locked })"`: the
 * address follows its source field as you type (in the browser, no
 * request), until it is written by hand; again() makes it from the source
 * once more. slugify() spells it as Laravel's Str::slug does, so the
 * server, which has the last word on saving, agrees with what is shown.
 */

// Laravel's own table (voku/portable-ascii, as Str::slug uses it), letter for letter.
const CYRILLIC = {
    а: 'a', б: 'b', в: 'v', г: 'g', д: 'd', е: 'e', ё: 'e', ж: 'z', з: 'z', и: 'i', й: 'i', к: 'k', л: 'l', м: 'm',
    н: 'n', о: 'o', п: 'p', р: 'r', с: 's', т: 't', у: 'u', ф: 'f', х: 'x', ц: 'c', ч: 'c', ш: 's', щ: 'shh',
    ъ: 'ie', ы: 'y', ь: '', э: 'e', ю: 'iu', я: 'ia',
};

const LATIN = { ß: 'ss', æ: 'ae', œ: 'oe', ø: 'o', đ: 'd', ł: 'l', þ: 'th' };

export function slugify(text) {
    return String(text ?? '')
        .toLowerCase()
        .replace(/[а-яё]/g, (letter) => CYRILLIC[letter])
        .replace(/[ßæœøđłþ]/g, (letter) => LATIN[letter])
        .normalize('NFKD')
        .replace(/\p{M}/gu, '')
        .replace(/_/g, '-')
        .replace(/@/g, '-at-')
        .replace(/[^a-z0-9\s-]+/g, '')
        .replace(/[\s-]+/g, '-')
        .replace(/^-|-$/g, '');
}

export default ({ source, model, lock = null, locked = false }) => ({
    locked,

    init() {
        // With a lock property the server says it too (an existing record, a dialog opened again).
        if (lock) {
            this.locked = Boolean(this.read(lock));
            this.$watch(`$wire.${lock}`, (value) => (this.locked = Boolean(value)));
        }

        // Typing in the source, not the server filling it (a record opened, Discard): only then it follows.
        // A dialog's fields are teleported out of the component, hence the document as a fallback.
        this.root = this.$el.closest('[wire\\:id]') ?? document;
        this.follow = (event) => {
            const bound = [...(event.target.attributes ?? [])].find((attribute) => attribute.name.startsWith('wire:model'));
            if (bound?.value === source && !this.locked) this.$wire.$set(model, slugify(event.target.value), false);
        };
        this.root.addEventListener('input', this.follow);
    },

    destroy() {
        this.root.removeEventListener('input', this.follow);
    },

    read(path) {
        return path.split('.').reduce((value, key) => value?.[key], this.$wire);
    },

    /** Written by hand: from now on it stays as written. */
    typed() {
        if (this.locked) return;
        this.locked = true;
        if (lock) this.$wire.$set(lock, true, false);
    },

    /** From the source again — and following it once more. */
    again() {
        this.locked = false;
        if (lock) this.$wire.$set(lock, false, false);
        this.$wire.$set(model, slugify(this.read(source)), false);
    },
});
