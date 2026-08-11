import { onUnmounted, ref } from 'vue';

export const STORAGE_KEY = 'theme';

function safeGet(key) {
    try {
        return localStorage.getItem(key);
    } catch {
        return null;
    }
}

function safeSet(key, value) {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Storage unavailable (e.g. SecurityError) — theme still works in-memory
    }
}

function applyClass(theme) {
    document.documentElement.classList.toggle('dark', theme === 'dark');
}

// Applies the persisted theme (or system preference) before mount to avoid flash
export function initTheme() {
    const stored = safeGet(STORAGE_KEY);
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyClass(stored === 'dark' || (!stored && prefersDark) ? 'dark' : 'light');
}

export function useTheme() {
    const stored = safeGet(STORAGE_KEY);
    const media = window.matchMedia('(prefers-color-scheme: dark)');

    const theme = ref(
        stored === 'light' || stored === 'dark'
            ? stored
            : media.matches
              ? 'dark'
              : 'light',
    );

    // Ensure the DOM class matches the initial value (no-FOUC already ran in app.js)
    applyClass(theme.value);

    // Only follow system changes while the user has no stored override
    const onMediaChange = (event) => {
        if (!safeGet(STORAGE_KEY)) {
            theme.value = event.matches ? 'dark' : 'light';
            applyClass(theme.value);
        }
    };

    if (stored !== 'light' && stored !== 'dark') {
        media.addEventListener('change', onMediaChange);
    }

    const setTheme = (next) => {
        const value = next === 'dark' ? 'dark' : 'light';
        theme.value = value;
        safeSet(STORAGE_KEY, value);
        applyClass(value);
    };

    // Toggling always sets an explicit value; never reverts to system preference
    const toggle = () => setTheme(theme.value === 'dark' ? 'light' : 'dark');

    onUnmounted(() => media.removeEventListener('change', onMediaChange));

    return { theme, setTheme, toggle };
}
