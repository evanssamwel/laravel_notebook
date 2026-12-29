import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrfMeta = document.querySelector('meta[name="csrf-token"]');
if (csrfMeta) {
    window.csrf = csrfMeta.getAttribute('content');
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = window.csrf;
}

const initThemeToggle = () => {
    const toggle = document.getElementById('theme-toggle-btn');
    if (!toggle) return;

    const syncAria = () => {
        const isEvening = document.documentElement.getAttribute('data-theme') === 'evening';
        toggle.setAttribute('aria-pressed', String(isEvening));
    };

    syncAria();

    toggle.addEventListener('click', () => {
        const isEvening = document.documentElement.getAttribute('data-theme') === 'evening';
        if (isEvening) {
            document.documentElement.removeAttribute('data-theme');
            try { localStorage.setItem('diary-theme', 'day'); } catch (e) {}
        } else {
            document.documentElement.setAttribute('data-theme', 'evening');
            try { localStorage.setItem('diary-theme', 'evening'); } catch (e) {}
        }
        syncAria();
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initThemeToggle);
} else {
    initThemeToggle();
}
