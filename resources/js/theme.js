import { router } from '@inertiajs/vue3';

export const THEME_STORAGE_KEY = 'templanta_theme';
export const THEME_COOKIE = 'templanta_theme';
export const DEFAULT_THEME = 'ardoise';

export const THEMES = [
    {
        id: 'ardoise',
        name: 'Ardoise',
        tagline: 'Sombre et posé, accent terre cuite.',
        mode: 'dark',
        themeColor: '#121417',
        swatches: ['#121417', '#1a1d21', '#c46a4a', '#f2f0eb'],
    },
    {
        id: 'cassette',
        name: 'Cassette',
        tagline: 'Rétro analogique, brun chaud et orange ambré.',
        mode: 'dark',
        themeColor: '#1d1712',
        swatches: ['#1d1712', '#272017', '#e58a3a', '#f4e7cf'],
    },
    {
        id: 'cocon',
        name: 'Cocon',
        tagline: 'Doux et enveloppant, crème et terracotta.',
        mode: 'light',
        themeColor: '#f4ede4',
        swatches: ['#f4ede4', '#fffaf3', '#b9633f', '#3d3028'],
    },
    {
        id: 'mirage',
        name: 'Mirage',
        tagline: 'Vitré et brillant, esprit Web 2.0.',
        mode: 'light',
        themeColor: '#dfeaf5',
        swatches: ['#dfeaf5', '#ffffff', '#2f7fd1', '#13263d'],
    },
    {
        id: 'brume',
        name: 'Brume',
        tagline: 'Clair, calme et aéré, bleu ardoise.',
        mode: 'light',
        themeColor: '#eef1f4',
        swatches: ['#eef1f4', '#ffffff', '#5b7c99', '#1f2a33'],
    },
    {
        id: 'aurore',
        name: 'Aurore',
        tagline: 'Nuit polaire, halos animés et verre dépoli.',
        mode: 'dark',
        themeColor: '#0c0f1c',
        swatches: ['#0c0f1c', '#161a2e', '#e9a45b', '#eef0fa'],
    },
    {
        id: 'papier',
        name: 'Papier',
        tagline: 'Éditorial minimal, ivoire et brique.',
        mode: 'light',
        themeColor: '#f7f4ec',
        swatches: ['#f7f4ec', '#fffdf8', '#9a3b26', '#1e1c18'],
    },
];

export function isValidTheme(id) {
    return THEMES.some((theme) => theme.id === id);
}

export function themeMeta(id) {
    return THEMES.find((theme) => theme.id === id) ?? THEMES[0];
}

export function storedTheme() {
    try {
        const value = window.localStorage.getItem(THEME_STORAGE_KEY);
        return isValidTheme(value) ? value : null;
    } catch (e) {
        return null;
    }
}

function writeCookie(id) {
    try {
        document.cookie = `${THEME_COOKIE}=${id};path=/;max-age=31536000;SameSite=Lax`;
    } catch (e) {
        // cookie indisponible : le thème reste appliqué pour la session en cours
    }
}

export function currentTheme() {
    const attr = document.documentElement.getAttribute('data-theme');
    return isValidTheme(attr) ? attr : DEFAULT_THEME;
}

export function applyTheme(id, { persist = true } = {}) {
    const theme = isValidTheme(id) ? id : DEFAULT_THEME;
    document.documentElement.setAttribute('data-theme', theme);
    const meta = document.getElementById('theme-color-meta');
    if (meta) {
        meta.setAttribute('content', themeMeta(theme).themeColor);
    }
    if (persist) {
        try {
            window.localStorage.setItem(THEME_STORAGE_KEY, theme);
        } catch (e) {
            // stockage indisponible
        }
        writeCookie(theme);
    }
    window.dispatchEvent(new CustomEvent('templanta:theme', { detail: theme }));
    return theme;
}

/**
 * Synchronise le thème du compte (prop Inertia partagée `theme`) avec l'appareil.
 * L'appareil garde la priorité s'il a déjà un thème local ; sinon on adopte celui du compte.
 */
export function initThemeSync() {
    const local = storedTheme();
    if (local) {
        applyTheme(local, { persist: false });
    }
    router.on('navigate', (event) => {
        const page = event.detail?.page;
        // Les pages du runtime appliquent le thème propre au questionnaire.
        if (page?.component === 'Runtime/Show') {
            return;
        }
        const serverTheme = page?.props?.theme;
        if (!storedTheme() && isValidTheme(serverTheme)) {
            applyTheme(serverTheme, { persist: false });
        }
    });
}
