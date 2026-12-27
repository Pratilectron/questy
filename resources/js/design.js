import { DEFAULT_THEME, isValidTheme, themeMeta } from './theme';

/**
 * Design propre à un questionnaire : mêmes valeurs et mêmes identifiants que
 * App\Support\QuestionnaireDesign côté serveur.
 */

export const DEFAULT_DESIGN = {
    accent: null,
    fontDisplay: 'theme',
    fontSans: 'theme',
    radius: 'theme',
    width: 'standard',
};

export const FONT_OPTIONS = [
    { id: 'theme', name: 'Police du thème', stack: null },
    { id: 'sora', name: 'Sora', stack: '"Sora", "Segoe UI", sans-serif' },
    { id: 'fraunces', name: 'Fraunces', stack: '"Fraunces", Georgia, serif' },
    { id: 'nunito', name: 'Nunito', stack: '"Nunito", "Segoe UI", sans-serif' },
    {
        id: 'space-grotesk',
        name: 'Space Grotesk',
        stack: '"Space Grotesk", "Sora", "Segoe UI", sans-serif',
    },
    { id: 'tahoma', name: 'Tahoma', stack: 'Tahoma, Verdana, "Segoe UI", sans-serif' },
];

export const RADIUS_OPTIONS = [
    { id: 'theme', name: 'Arrondi du thème', card: null, control: null, field: null },
    { id: 'sharp', name: 'Net', card: 4, control: 4, field: 4 },
    { id: 'soft', name: 'Discret', card: 12, control: 8, field: 8 },
    { id: 'round', name: 'Arrondi', card: 20, control: 12, field: 12 },
    { id: 'pill', name: 'Très arrondi', card: 28, control: 999, field: 18 },
];

export const WIDTH_OPTIONS = [
    { id: 'compact', name: 'Étroit', single: 520, page: 600 },
    { id: 'standard', name: 'Standard', single: 640, page: 720 },
    { id: 'wide', name: 'Large', single: 820, page: 900 },
];

export const ACCENT_PRESETS = [
    { name: 'Terracotta', hex: '#c46a4a' },
    { name: 'Ambre', hex: '#e58a3a' },
    { name: 'Bordeaux', hex: '#b03a48' },
    { name: 'Rose', hex: '#d0568a' },
    { name: 'Violet', hex: '#7c5cd6' },
    { name: 'Indigo', hex: '#3f6fd8' },
    { name: 'Bleu', hex: '#2f7fd1' },
    { name: 'Turquoise', hex: '#0f9b8e' },
    { name: 'Émeraude', hex: '#2e9e6b' },
    { name: 'Olive', hex: '#7d8f2f' },
];

export function normalizeHex(value) {
    if (typeof value !== 'string') return null;
    let hex = value.trim().replace(/^#/, '');
    if (/^[0-9a-fA-F]{3}$/.test(hex)) {
        hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
    }
    if (!/^[0-9a-fA-F]{6}$/.test(hex)) return null;
    return `#${hex.toLowerCase()}`;
}

function pick(value, options, fallback) {
    return options.some((option) => option.id === value) ? value : fallback;
}

export function resolveQuestionnaireDesign(settings) {
    const source = settings && typeof settings === 'object' ? settings : {};
    const raw = source.design && typeof source.design === 'object' ? source.design : {};
    return {
        theme: isValidTheme(source.theme) ? source.theme : DEFAULT_THEME,
        design: {
            accent: normalizeHex(raw.accent),
            fontDisplay: pick(raw.fontDisplay, FONT_OPTIONS, DEFAULT_DESIGN.fontDisplay),
            fontSans: pick(raw.fontSans, FONT_OPTIONS, DEFAULT_DESIGN.fontSans),
            radius: pick(raw.radius, RADIUS_OPTIONS, DEFAULT_DESIGN.radius),
            width: pick(raw.width, WIDTH_OPTIONS, DEFAULT_DESIGN.width),
        },
    };
}

export function isDefaultDesign(themeId, design) {
    return (
        (isValidTheme(themeId) ? themeId : DEFAULT_THEME) === DEFAULT_THEME &&
        !design?.accent &&
        (design?.fontDisplay || 'theme') === 'theme' &&
        (design?.fontSans || 'theme') === 'theme' &&
        (design?.radius || 'theme') === 'theme' &&
        (design?.width || 'standard') === 'standard'
    );
}

/* ---------- Couleurs ---------- */

export function hexToRgb(hex) {
    const clean = normalizeHex(hex) || '#000000';
    return {
        r: parseInt(clean.slice(1, 3), 16),
        g: parseInt(clean.slice(3, 5), 16),
        b: parseInt(clean.slice(5, 7), 16),
    };
}

function rgbToHex({ r, g, b }) {
    const part = (n) => Math.max(0, Math.min(255, Math.round(n))).toString(16).padStart(2, '0');
    return `#${part(r)}${part(g)}${part(b)}`;
}

/** Mélange deux couleurs : amount = 0 renvoie a, amount = 1 renvoie b. */
export function mixHex(a, b, amount) {
    const from = hexToRgb(a);
    const to = hexToRgb(b);
    return rgbToHex({
        r: from.r + (to.r - from.r) * amount,
        g: from.g + (to.g - from.g) * amount,
        b: from.b + (to.b - from.b) * amount,
    });
}

function channel(value) {
    const c = value / 255;
    return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
}

export function luminance(hex) {
    const { r, g, b } = hexToRgb(hex);
    return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
}

export function contrastRatio(a, b) {
    const l1 = luminance(a);
    const l2 = luminance(b);
    const light = Math.max(l1, l2);
    const dark = Math.min(l1, l2);
    return (light + 0.05) / (dark + 0.05);
}

/** Jetons dérivés d'une couleur d'accent personnalisée, calqués sur les thèmes du catalogue. */
export function accentTokens(hex, mode = 'dark') {
    const accent = normalizeHex(hex);
    if (!accent) return {};
    const { r, g, b } = hexToRgb(accent);
    const dark = mode === 'dark';
    const ink =
        contrastRatio(accent, '#ffffff') >= contrastRatio(accent, '#1a100c') ? '#ffffff' : '#1a100c';

    return {
        '--accent': accent,
        '--accent-rgb': `${r} ${g} ${b}`,
        '--accent-text': dark ? mixHex(accent, '#ffffff', 0.16) : mixHex(accent, '#000000', 0.16),
        '--accent-hover': dark ? mixHex(accent, '#ffffff', 0.08) : mixHex(accent, '#000000', 0.08),
        '--accent-active': dark ? mixHex(accent, '#000000', 0.12) : mixHex(accent, '#000000', 0.2),
        '--accent-ink': ink,
        '--focus': accent,
        '--focus-ring': `rgb(${r} ${g} ${b} / 0.28)`,
    };
}

/** Variables CSS à poser en style inline sur un conteneur `.q-theme-scope[data-theme]`. */
export function designStyle(themeId, design) {
    const theme = isValidTheme(themeId) ? themeId : DEFAULT_THEME;
    const style = {};
    const current = design && typeof design === 'object' ? design : {};

    if (current.accent) {
        Object.assign(style, accentTokens(current.accent, themeMeta(theme).mode));
    }

    const display = FONT_OPTIONS.find((font) => font.id === current.fontDisplay);
    if (display?.stack) style['--font-display'] = display.stack;
    const sans = FONT_OPTIONS.find((font) => font.id === current.fontSans);
    if (sans?.stack) style['--font-sans'] = sans.stack;

    const radius = RADIUS_OPTIONS.find((option) => option.id === current.radius);
    if (radius && radius.card !== null) {
        style['--radius-card'] = `${radius.card}px`;
        style['--radius-control'] = `${radius.control}px`;
        style['--radius-field'] = `${radius.field}px`;
    }

    return style;
}

/** Largeur maximale (px) de la colonne du questionnaire selon le mode d'affichage. */
export function widthFor(design, displayMode) {
    const option = WIDTH_OPTIONS.find((item) => item.id === design?.width) || WIDTH_OPTIONS[1];
    return displayMode === 'page' || displayMode === 'grid' ? option.page : option.single;
}
