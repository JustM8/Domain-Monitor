// Sites presentation: disclosure and focus only. Business forms submit natively.
export function initSites() {
    const root = document.querySelector('.sites-ui');
    if (!root || root.dataset.sitesReady) return;
    root.dataset.sitesReady = 'true';
    const filterDetails = root.querySelector('[data-sites-filters]');
    if (filterDetails) {
        const narrow = window.matchMedia('(max-width: 767.98px)');
        const adapt = () => {
            if (filterDetails.contains(document.activeElement)) return;
            filterDetails.open = !narrow.matches || [...filterDetails.querySelectorAll('select')].some(input => input.value);
        };
        narrow.addEventListener('change', adapt);
        adapt();
    }
    const panel = root.querySelector('[data-edit-panel]');
    const entry = root.querySelector('[data-site-edit-entry]');
    if (!panel) return;
    const toggles = root.querySelectorAll('[data-edit-toggle]');
    const readContent = root.querySelector('[data-sites-read-content]');
    const sync = open => {
        panel.hidden = !open;
        if (readContent) readContent.hidden = open;
        toggles.forEach(button => {
            button.setAttribute('aria-expanded', String(open));
            button.dataset.state = open ? 'open' : 'closed';
        });
        const label = entry?.querySelector('[data-site-edit-copy]');
        if (label) label.textContent = open ? 'Закрити редагування' : 'Редагувати';
    };
    sync(Boolean(entry) && panel.dataset.sitesEditOpen === '1');
    toggles.forEach(button => button.addEventListener('click', () => {
        const open = panel.hidden;
        sync(open);
        if (open) {
            panel.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
            panel.querySelector('[name="name"]')?.focus({ preventScroll: true });
        } else {
            entry?.focus();
        }
    }));
}
