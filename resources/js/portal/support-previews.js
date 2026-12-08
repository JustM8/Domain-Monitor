// Text-only, body-mounted popovers. The existing details element is the no-JS fallback.
export function initSupportPreviews(root = document, PopoverClass) {
    if (!PopoverClass) return;
    let current = null;
    root.querySelectorAll('.support-ui [data-support-preview]').forEach(details => {
        if (details.dataset.previewReady) return;
        const trigger = details.querySelector('[data-support-preview-trigger]');
        const text = details.querySelector('[data-support-preview-text]')?.textContent;
        if (!trigger || !text?.trim()) return;
        details.dataset.previewReady = 'true';
        details.open = false;
        let pinned = false, overTrigger = false, overTip = false, timer;
        const tip = () => document.getElementById(trigger.getAttribute('aria-describedby'));
        const popover = new PopoverClass(trigger, {
            trigger: 'manual', animation: false, container: document.body, html: false,
            title: trigger.getAttribute('aria-label'), content: text,
            customClass: 'support-text-popover', placement: 'auto',
            template: '<div class="popover" role="dialog"><div class="popover-arrow"></div><h3 class="popover-header"></h3><div class="popover-body" tabindex="0"></div></div>',
            popperConfig: config => ({ ...config, strategy: 'fixed', modifiers: [
                ...config.modifiers,
                { name: 'preventOverflow', options: { rootBoundary: 'viewport', padding: 12 } },
                { name: 'flip', options: { rootBoundary: 'viewport', padding: 12 } },
            ] }),
        });
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.setAttribute('aria-expanded', 'false');
        const close = (restore = false) => {
            clearTimeout(timer); pinned = false; overTip = false;
            popover.hide(); trigger.setAttribute('aria-expanded', 'false');
            trigger.removeAttribute('aria-controls');
            if (current?.trigger === trigger) current = null;
            if (restore) trigger.focus({ preventScroll: true });
        };
        const show = () => {
            clearTimeout(timer);
            if (current?.trigger !== trigger) current?.close();
            if (!tip()) popover.show();
            current = { trigger, close };
            trigger.setAttribute('aria-expanded', 'true');
            if (tip()) trigger.setAttribute('aria-controls', tip().id);
        };
        const schedule = () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                if (!pinned && !overTrigger && !overTip && !tip()?.contains(document.activeElement)) close();
            }, 250);
        };
        trigger.addEventListener('inserted.bs.popover', () => {
            const popup = tip();
            const header = popup.querySelector('.popover-header');
            header.id = `${popup.id}-title`; popup.setAttribute('aria-labelledby', header.id);
            popup.addEventListener('pointerenter', () => { overTip = true; clearTimeout(timer); });
            popup.addEventListener('pointerleave', () => { overTip = false; schedule(); });
            popup.addEventListener('focusout', () => { if (!pinned) schedule(); });
        });
        trigger.addEventListener('pointerenter', event => {
            if (event.pointerType === 'mouse') { overTrigger = true; show(); }
        });
        trigger.addEventListener('pointerleave', () => { overTrigger = false; schedule(); });
        trigger.addEventListener('click', event => {
            event.preventDefault(); // Keep native details closed only while enhanced.
            if (pinned) close();
            else {
                pinned = true; show();
                if (event.detail === 0) tip()?.querySelector('.popover-body').focus({ preventScroll: true });
            }
        });
        document.addEventListener('pointerdown', event => {
            if (!details.contains(event.target) && !tip()?.contains(event.target)) close();
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && current?.trigger === trigger) { event.preventDefault(); close(true); }
        });
        // A table scroll or responsive layout change must not leave a detached preview.
        details.closest('[data-ui-table-region]')?.addEventListener('scroll', () => close(), { passive: true });
        window.addEventListener('resize', () => close(), { passive: true });
    });
}
