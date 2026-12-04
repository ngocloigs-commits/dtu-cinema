const THEME_KEY = 'dtucinema-theme';
const DARK_THEME = 'dark';
const LIGHT_THEME = 'light';

export function getCinemaTheme() {
    if (typeof window === 'undefined') {
        return LIGHT_THEME;
    }

    return window.localStorage.getItem(THEME_KEY) === DARK_THEME ? DARK_THEME : LIGHT_THEME;
}

export function applyCinemaTheme(theme) {
    const nextTheme = theme === DARK_THEME ? DARK_THEME : LIGHT_THEME;

    if (typeof document !== 'undefined') {
        document.documentElement.setAttribute('data-cinema-theme', nextTheme);
        document.documentElement.style.colorScheme = nextTheme;
        document.documentElement.classList.toggle('dark-theme', nextTheme === DARK_THEME);
        document.documentElement.classList.toggle('light-theme', nextTheme === LIGHT_THEME);
        document.body?.classList.toggle('cinema-theme-dark', nextTheme === DARK_THEME);
        document.body?.classList.toggle('cinema-theme-light', nextTheme === LIGHT_THEME);
    }

    if (typeof window !== 'undefined') {
        window.localStorage.setItem(THEME_KEY, nextTheme);
        window.dispatchEvent(new CustomEvent('cinema-theme-change', { detail: nextTheme }));
    }

    return nextTheme;
}

export function toggleCinemaTheme() {
    return applyCinemaTheme(getCinemaTheme() === DARK_THEME ? LIGHT_THEME : DARK_THEME);
}

export function initCinemaTheme() {
    return applyCinemaTheme(getCinemaTheme());
}
