export function initTheme() {
    const root = document.documentElement;
    const system = window.matchMedia('(prefers-color-scheme: dark)');
    const modes = ['light', 'dark', 'system'];
    let preference = modes.includes(root.dataset.themePreference) ? root.dataset.themePreference : 'system';
    const apply = () => {
        const theme = preference === 'system' ? (system.matches ? 'dark' : 'light') : preference;
        root.dataset.themePreference = preference;
        root.dataset.theme = theme;
        root.dataset.bsTheme = theme;
        root.style.colorScheme = theme;
        document.body.dataset.theme = theme;
        document.querySelectorAll('[data-theme-option]').forEach(button => {
            const active = button.dataset.themeOption === preference;
            button.setAttribute('aria-pressed', String(active));
            button.classList.toggle('active', active);
            const check = button.querySelector('[data-theme-check]');
            if (check) check.hidden = !active;
        });
        document.querySelectorAll('[data-theme-icon]').forEach(icon => {
            icon.className = 'bi bi-' + ({ light: 'sun', dark: 'moon-stars', system: 'circle-half' }[preference]);
        });
        window.dispatchEvent(new CustomEvent('portal:theme-changed', { detail: { theme, preference } }));
    };
    document.querySelectorAll('[data-theme-option]').forEach(button => {
        button.addEventListener('click', () => {
            if (!modes.includes(button.dataset.themeOption)) return;
            preference = button.dataset.themeOption;
            try { localStorage.setItem('portal-theme', preference); } catch (error) {}
            apply();
        });
    });
    system.addEventListener('change', () => { if (preference === 'system') apply(); });
    window.addEventListener('storage', event => {
        if (event.key !== 'portal-theme') return;
        preference = modes.includes(event.newValue) ? event.newValue : 'system';
        apply();
    });
    apply();
}
