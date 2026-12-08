// Native scrolling, enhanced only for explicitly opted-in table components.
export function initTables(root = document) {
    root.querySelectorAll('[data-ui-table]').forEach(component => {
        if (component.dataset.uiTableInitialized === 'true') return;
        const region = component.querySelector('[data-ui-table-region]');
        const table = region?.querySelector('table');
        const controls = component.querySelector('[data-ui-table-controls]');
        const left = component.querySelector('[data-ui-table-left]');
        const right = component.querySelector('[data-ui-table-right]');
        if (!region || !table || !controls || !left || !right) return;
        component.dataset.uiTableInitialized = 'true';
        const message = component.querySelector('[data-ui-table-message]');
        const progress = component.querySelector('[data-ui-table-progress]');
        const hint = component.querySelector('[data-ui-table-hint]');
        let frame = null;
        const metrics = () => {
            const max = Math.max(0, region.scrollWidth - region.clientWidth);
            const rtl = getComputedStyle(region).direction === 'rtl';
            const position = Math.max(0, Math.min(max, rtl ? max + region.scrollLeft : region.scrollLeft));
            return { max, rtl, position };
        };
        const update = () => {
            frame = null;
            const { max, position } = metrics();
            const overflow = region.clientWidth > 0 && max > 1;
            const canLeft = overflow && position > 1;
            const canRight = overflow && max - position > 1;
            component.dataset.scrollLeft = String(canLeft);
            component.dataset.scrollRight = String(canRight);
            // Keep the focused navigation in place if a resize removes overflow.
            controls.hidden = !overflow && !controls.contains(document.activeElement);
            if (hint) hint.hidden = true;
            // A native disabled button loses focus in Chromium. Keep its focused
            // equivalent aria-disabled until the user tabs/clicks away.
            const availability = (button, unavailable) => {
                button.setAttribute('aria-disabled', String(unavailable));
                button.disabled = unavailable && document.activeElement !== button;
            };
            availability(left, !canLeft);
            availability(right, !canRight);
            if (progress) progress.value = max > 1 ? Math.round(position / max * 100) : 100;
            if (message) message.textContent = !overflow ? component.dataset.scrollFit : (canLeft && canRight ? component.dataset.scrollMiddle : (canRight ? component.dataset.scrollStart : component.dataset.scrollEnd));
        };
        const schedule = () => { if (frame === null) frame = requestAnimationFrame(update); };
        const move = position => {
            const { max, rtl } = metrics();
            const target = Math.max(0, Math.min(max, position));
            region.scrollTo({ left: rtl ? target - max : target, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        };
        const step = direction => move(metrics().position + direction * Math.max(120, region.clientWidth * .8));
        left.addEventListener('click', () => { if (left.getAttribute('aria-disabled') !== 'true') step(-1); });
        right.addEventListener('click', () => { if (right.getAttribute('aria-disabled') !== 'true') step(1); });
        region.addEventListener('scroll', schedule, { passive: true });
        region.addEventListener('keydown', event => {
            if (event.target !== region || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
            const { max, rtl } = metrics();
            if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
            event.preventDefault();
            if (event.key === 'ArrowLeft') step(-1);
            if (event.key === 'ArrowRight') step(1);
            if (event.key === 'Home') move(rtl ? max : 0);
            if (event.key === 'End') move(rtl ? 0 : max);
        });
        controls.addEventListener('focusout', schedule);
        if ('ResizeObserver' in window) {
            const observer = new ResizeObserver(schedule);
            observer.observe(region); observer.observe(table);
        } else window.addEventListener('resize', schedule);
        const mutations = new MutationObserver(schedule);
        mutations.observe(table, { childList: true, subtree: true, characterData: true });
        region.addEventListener('load', schedule, true);
        document.fonts?.ready.then(schedule);
        schedule();
    });
}