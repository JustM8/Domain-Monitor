// Accessible, local-only explanations. No Bootstrap tooltip initialization is needed.
let helpInitialized = false;

export function initHelp() {
    if (helpInitialized) return;
    const triggers = [...document.querySelectorAll('[data-info-trigger]')];
    if (!triggers.length) return;
    helpInitialized = true;
    let active = null;
    let closeTimer = null;

    const panelFor = (trigger) => document.getElementById(trigger.getAttribute('aria-controls'));
    const close = (trigger = active) => {
        if (!trigger) return;
        const panel = panelFor(trigger);
        if (panel) panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.dataset.helpPinned = 'false';
        if (active === trigger) active = null;
        clearTimeout(closeTimer);
    };

    const position = (trigger, panel) => {
        panel.style.left = '0px';
        panel.style.right = 'auto';
        panel.style.top = 'calc(100% + 6px)';
        panel.style.bottom = 'auto';
        panel.style.maxHeight = '';
        const triggerRect = trigger.getBoundingClientRect();
        const panelRect = panel.getBoundingClientRect();
        const viewportWidth = document.documentElement.clientWidth;
        const viewportHeight = window.innerHeight;
        const edge = 12;
        let shift = 0;
        if (panelRect.right > viewportWidth - edge) shift = viewportWidth - edge - panelRect.right;
        if (panelRect.left + shift < edge) shift += edge - (panelRect.left + shift);
        panel.style.left = `${shift}px`;
        const below = Math.max(0, viewportHeight - triggerRect.bottom - edge - 6);
        const above = Math.max(0, triggerRect.top - edge - 6);
        if (panelRect.height > below && above > below) {
            panel.style.top = 'auto';
            panel.style.bottom = 'calc(100% + 6px)';
            panel.style.maxHeight = `${Math.max(44, above)}px`;
        } else {
            panel.style.maxHeight = `${Math.max(44, below)}px`;
        }
    };

    const open = (trigger) => {
        const panel = panelFor(trigger);
        if (!panel) return;
        clearTimeout(closeTimer);
        if (active && active !== trigger) close(active);
        active = trigger;
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        position(trigger, panel);
    };

    triggers.forEach((trigger) => {
        if (trigger.dataset.helpBound === 'true') return;
        trigger.dataset.helpBound = 'true';
        const wrapper = trigger.closest('.adm-info-tooltip');
        trigger.addEventListener('focus', () => open(trigger));
        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            // Focus opens the hint before the first click. Keep that first click open.
            if (trigger.dataset.helpPinned === 'true' && active === trigger) {
                trigger.dataset.helpPinned = 'false';
                close(trigger);
            } else {
                trigger.dataset.helpPinned = 'true';
                open(trigger);
            }
        });
        trigger.addEventListener('blur', () => {
            trigger.dataset.helpPinned = 'false';
            closeTimer = setTimeout(() => {
                if (!wrapper?.matches(':hover')) close(trigger);
            }, 120);
        });
        wrapper?.addEventListener('pointerenter', (event) => {
            if (event.pointerType === 'mouse') open(trigger);
        });
        wrapper?.addEventListener('pointerleave', (event) => {
            if (event.pointerType !== 'mouse' || trigger.dataset.helpPinned === 'true' || document.activeElement === trigger) return;
            closeTimer = setTimeout(() => close(trigger), 120);
        });
    });

    document.addEventListener('pointerdown', (event) => {
        if (active && !active.closest('.adm-info-tooltip')?.contains(event.target)) {
            active.dataset.helpPinned = 'false';
            close();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !active) return;
        event.preventDefault();
        active.dataset.helpPinned = 'false';
        close();
    });
    window.addEventListener('resize', () => {
        if (active) position(active, panelFor(active));
    });
    window.addEventListener('scroll', () => {
        if (active) position(active, panelFor(active));
    }, { passive: true });
}
