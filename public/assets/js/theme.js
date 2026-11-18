/**
 * Dark/light theme switch.
 *
 * The inline script in <head> has already set <html data-theme> before the first paint.
 * This module only handles what happens afterwards:
 *   - a click on the toggle button switches the theme and remembers the choice,
 *   - while the user has not chosen, the page follows changes of the system setting.
 */

const STORAGE_KEY = 'theme';
const root = document.documentElement;
const systemDark = window.matchMedia('(prefers-color-scheme: dark)');

function savedTheme() {
    try {
        return localStorage.getItem(STORAGE_KEY);
    } catch {
        return null; // storage blocked: behave as if nothing was chosen
    }
}

function saveTheme(theme) {
    try {
        localStorage.setItem(STORAGE_KEY, theme);
    } catch {
        // storage blocked: the theme still changes, it is just not remembered
    }
}

/** Sets the theme and keeps every toggle button in sync with it. */
function applyTheme(theme, buttons) {
    root.dataset.theme = theme;

    for (const button of buttons) {
        const isDark = theme === 'dark';
        // aria-pressed tells screen readers whether "Ciemny motyw" is on; the label itself never changes.
        button.setAttribute('aria-pressed', String(isDark));
        button.querySelector('.icon').textContent = isDark ? 'light_mode' : 'dark_mode';
    }
}

export function initThemeToggle() {
    const buttons = document.querySelectorAll('[data-theme-toggle]');

    for (const button of buttons) {
        button.hidden = false; // rendered hidden: without JavaScript the button could do nothing
        button.addEventListener('click', () => {
            const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
            saveTheme(next);
            applyTheme(next, buttons);
        });
    }

    systemDark.addEventListener('change', (event) => {
        if (savedTheme() === null) {
            applyTheme(event.matches ? 'dark' : 'light', buttons);
        }
    });

    applyTheme(root.dataset.theme === 'dark' ? 'dark' : 'light', buttons);
}
