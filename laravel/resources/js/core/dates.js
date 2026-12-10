/**
 * Calendar dates without a library. A date is a "YYYY-MM-DD" string at
 * the edges (Livewire, inputs) and a UTC midnight Date inside, so daylight
 * saving never shifts a day. Names and formats come from Intl in the
 * page's language (<html lang>).
 */
const DAY = 86_400_000;
const ISO = /^(\d{4})-(\d{2})-(\d{2})$/;

export function parse(value) {
    const match = typeof value === 'string' ? ISO.exec(value) : null;
    if (!match) return null;

    const date = new Date(Date.UTC(+match[1], +match[2] - 1, +match[3]));
    return date.getUTCMonth() === +match[2] - 1 ? date : null;
}

export function iso(date) {
    return date ? date.toISOString().slice(0, 10) : null;
}

export function today() {
    const now = new Date();
    return new Date(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()));
}

export function addDays(date, days) {
    return new Date(date.getTime() + days * DAY);
}

/** Same day of the month, clamped: 31 Jan + 1 month = 28/29 Feb. */
export function addMonths(date, months) {
    const target = new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth() + months, 1));
    const last = daysInMonth(target);
    target.setUTCDate(Math.min(date.getUTCDate(), last));
    return target;
}

export function startOfMonth(date) {
    return new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth(), 1));
}

export function endOfMonth(date) {
    return new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth(), daysInMonth(date)));
}

export function daysInMonth(date) {
    return new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth() + 1, 0)).getUTCDate();
}

/** firstDay: 1 = Monday … 7 = Sunday (Intl week info). */
export function startOfWeek(date, firstDay) {
    const weekday = date.getUTCDay() || 7;
    return addDays(date, -((weekday - firstDay + 7) % 7));
}

export function sameDay(a, b) {
    return !!a && !!b && a.getTime() === b.getTime();
}

export function sameMonth(a, b) {
    return !!a && !!b && a.getUTCFullYear() === b.getUTCFullYear() && a.getUTCMonth() === b.getUTCMonth();
}

export function clamp(date, min, max) {
    if (min && date < min) return min;
    if (max && date > max) return max;
    return date;
}

export function locale() {
    return document.documentElement.lang || navigator.language || 'en';
}

/** First day of the week for the page's language (Monday where Intl cannot tell). */
export function firstDayOfWeek(tag = locale()) {
    try {
        const info = new Intl.Locale(tag);
        return (info.getWeekInfo?.() ?? info.weekInfo)?.firstDay ?? 1;
    } catch {
        return 1;
    }
}

const formatters = new Map();

export function format(date, options, tag = locale()) {
    if (!date) return '';

    const key = tag + JSON.stringify(options);
    if (!formatters.has(key)) formatters.set(key, new Intl.DateTimeFormat(tag, { timeZone: 'UTC', ...options }));

    return formatters.get(key).format(date);
}

/** Weekday names starting at `firstDay`: [{ short: 'Mo', long: 'Monday' }, …]. */
export function weekdays(firstDay, tag = locale()) {
    // 2024-01-01 was a Monday.
    return Array.from({ length: 7 }, (_, index) => {
        const date = new Date(Date.UTC(2024, 0, ((firstDay - 1 + index) % 7) + 1));
        return { short: format(date, { weekday: 'short' }, tag), long: format(date, { weekday: 'long' }, tag) };
    });
}

/** The 6 × 7 days shown for a month (leading and trailing days of the neighbours included). */
export function monthGrid(month, firstDay) {
    const start = startOfWeek(startOfMonth(month), firstDay);
    return Array.from({ length: 6 }, (_, week) =>
        Array.from({ length: 7 }, (_, day) => addDays(start, week * 7 + day)),
    );
}
