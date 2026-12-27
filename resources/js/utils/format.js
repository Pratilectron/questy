const dateTimeFormat = new Intl.DateTimeFormat('fr-FR', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

const shortDayFormat = new Intl.DateTimeFormat('fr-FR', {
    day: 'numeric',
    month: 'short',
});

const longDayFormat = new Intl.DateTimeFormat('fr-FR', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
});

const monthYearFormat = new Intl.DateTimeFormat('fr-FR', {
    month: 'long',
    year: 'numeric',
});

const numberFormat = new Intl.NumberFormat('fr-FR');

function parseDate(value) {
    if (!value) return null;
    const date = value instanceof Date ? value : new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(date.getTime()) ? null : date;
}

export function formatDateTime(value) {
    if (!value) return '—';
    const date = parseDate(value);
    if (!date) return String(value);
    return dateTimeFormat.format(date);
}

export function relativeTime(value) {
    const date = parseDate(value);
    if (!date) return '—';
    const seconds = Math.max(0, Math.round((Date.now() - date.getTime()) / 1000));
    if (seconds < 45) return "à l'instant";
    if (seconds < 3600) return `il y a ${Math.max(1, Math.round(seconds / 60))} min`;
    if (seconds < 86400) return `il y a ${Math.max(1, Math.round(seconds / 3600))} h`;
    if (seconds < 86400 * 7) return `il y a ${Math.max(1, Math.round(seconds / 86400))} j`;
    return formatDateTime(value);
}

export function monthYear(value) {
    const date = parseDate(value);
    if (!date) return '—';
    return monthYearFormat.format(date);
}

export function formatNumber(value) {
    return numberFormat.format(Number(value) || 0);
}

export function plural(count, singular, pluralForm) {
    return `${formatNumber(count)} ${Number(count) > 1 ? pluralForm : singular}`;
}

export function initials(name) {
    const parts = String(name || '')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (parts.length === 0) return '?';
    const letters = parts.slice(0, 2).map((part) => Array.from(part)[0] || '');
    return letters.join('').toUpperCase() || '?';
}

export function shortDay(value) {
    if (!value) return '';
    const date = new Date(`${String(value).slice(0, 10)}T12:00:00`);
    if (Number.isNaN(date.getTime())) return String(value);
    return shortDayFormat.format(date).replace('.', '');
}

export function longDay(value) {
    if (!value) return '';
    const date = new Date(`${String(value).slice(0, 10)}T12:00:00`);
    if (Number.isNaN(date.getTime())) return String(value);
    return longDayFormat.format(date).replace('.', '');
}
