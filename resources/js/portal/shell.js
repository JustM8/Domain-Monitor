export function initShell() {
    const sidebar = document.getElementById('portal-navigation');
    const main = document.querySelector('.portal-main');
    const opener = document.querySelector('.adm-nav-open');
    const closer = document.querySelector('.adm-nav-close');
    const backdrop = document.querySelector('.adm-nav-backdrop');
    const collapseButton = document.querySelector('.adm-sidebar-toggle');
    if (!sidebar || !main || !opener || !backdrop) return;
    const narrow = window.matchMedia('(max-width: 1023.98px)');
    const setCollapse = collapsed => {
        document.documentElement.dataset.sidebarCollapsed = String(collapsed);
        collapseButton?.setAttribute('aria-expanded', String(!collapsed));
        if (collapseButton) {
            collapseButton.setAttribute('aria-label', collapsed ? collapseButton.dataset.expandLabel : collapseButton.dataset.collapseLabel);
            collapseButton.title = collapseButton.getAttribute('aria-label');
        }
    };
    setCollapse(document.documentElement.dataset.sidebarCollapsed === 'true');
    collapseButton?.addEventListener('click', () => {
        const next = document.documentElement.dataset.sidebarCollapsed !== 'true';
        setCollapse(next);
        try { localStorage.setItem('portal-sidebar-collapsed', String(next)); } catch (error) {}
    });
    const close = restore => {
        const wasOpen = document.body.classList.contains('portal-nav-visible');
        document.body.classList.remove('portal-nav-visible');
        backdrop.hidden = true;
        main.inert = false;
        sidebar.inert = narrow.matches;
        opener.setAttribute('aria-expanded', 'false');
        if (restore && wasOpen) opener.focus();
    };
    opener.addEventListener('click', () => {
        if (!narrow.matches) return;
        sidebar.inert = false;
        main.inert = true;
        document.body.classList.add('portal-nav-visible');
        backdrop.hidden = false;
        opener.setAttribute('aria-expanded', 'true');
        // Resolve the offcanvas visibility before transferring focus out of the inert main.
        sidebar.getBoundingClientRect();
        (closer || sidebar).focus();
    });
    closer?.addEventListener('click', () => close(true));
    backdrop.addEventListener('click', () => close(true));
    sidebar.addEventListener('click', event => { if (narrow.matches && event.target.closest('a[href]')) close(false); });
    document.addEventListener('keydown', event => {
        if (!document.body.classList.contains('portal-nav-visible')) return;
        if (event.key === 'Escape') { event.preventDefault(); close(true); return; }
        if (event.key !== 'Tab') return;
        const focusable = [...sidebar.querySelectorAll('a[href],button:not([disabled]),[tabindex="0"]')].filter(el => el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden');
        const first = focusable[0], last = focusable[focusable.length - 1];
        if (!first || !last) return;
        if (event.shiftKey && (document.activeElement === first || document.activeElement === sidebar)) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
    narrow.addEventListener('change', () => {
        const hadFocus = sidebar.contains(document.activeElement);
        close(false);
        if (narrow.matches && hadFocus) opener.focus();
    });
    close(false);
}
