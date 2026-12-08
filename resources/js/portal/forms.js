import { Modal, Toast } from 'bootstrap';

let formsInitialized = false;

export function initForms() {
    if (formsInitialized) return;
    formsInitialized = true;
    document.querySelectorAll('[data-ui-toast]').forEach(element => Toast.getOrCreateInstance(element).show());

    // Bootstrap owns trapping/Escape; shared presentation owns programmatic focus return.
    document.querySelectorAll('[data-ui-modal]').forEach(element => {
        let trigger = null;
        element.addEventListener('show.bs.modal', event => {
            trigger = event.relatedTarget || document.activeElement;
        });
        // Keep Tab inside the dialog even when the browser would focus its chrome.
        element.addEventListener('keydown', event => {
            if (event.key !== 'Tab') return;
            const controls = [...element.querySelectorAll('button, a[href], input:not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])')]
                .filter(control => control.tabIndex >= 0 && !control.matches(':disabled, [aria-disabled="true"]') && control.getClientRects().length);
            const first = controls[0];
            const last = controls[controls.length - 1];
            if (!first) { event.preventDefault(); element.focus(); return; }
            if (event.shiftKey && (document.activeElement === first || document.activeElement === element)) {
                event.preventDefault(); last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault(); first.focus();
            }
        });
        element.addEventListener('hidden.bs.modal', () => {
            if (trigger?.isConnected && !trigger.matches(':disabled, [aria-disabled="true"]') && trigger.getClientRects().length) trigger.focus();
            trigger = null;
        });
    });

    const modalElement = document.getElementById('admConfirmModal');
    const modal = modalElement ? Modal.getOrCreateInstance(modalElement) : null;
    const defaultTitle = modalElement?.querySelector('[data-ui-confirm-title]')?.textContent;
    let pending = null;
    modalElement?.querySelector('[data-ui-confirm-action]')?.addEventListener('click', () => {
        if (!pending) return;
        const { form, submitter } = pending;
        pending = null;
        modal.hide();
        if (!form.isConnected || (submitter && (submitter.form !== form || submitter.matches(':disabled')))) return;
        form.dataset.uiConfirmed = 'true';
        try {
            if (typeof form.requestSubmit === 'function') form.requestSubmit(submitter || undefined);
            else if (form.reportValidity()) {
                if (submitter?.name) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden'; hidden.name = submitter.name; hidden.value = submitter.value; form.append(hidden);
                }
                HTMLFormElement.prototype.submit.call(form);
            }
        } finally {
            // Invalidated controls must not bypass confirmation on the next attempt.
            delete form.dataset.uiConfirmed;
        }
    });
    modalElement?.addEventListener('hidden.bs.modal', () => { pending = null; });

    document.querySelectorAll('form[data-ui-form]').forEach(form => {
        // Legacy delete confirmation retains its own owner.
        if (form.hasAttribute('data-delete-confirm')) return;
        form.dataset.uiFormBound = 'true';
        form.addEventListener('submit', event => {
            if (event.defaultPrevented) return;
            if (form.dataset.uiSubmitting === 'true') { event.preventDefault(); return; }
            if (form.hasAttribute('data-ui-confirm') && form.dataset.uiConfirmed !== 'true') {
                event.preventDefault();
                if (!modal) return; // Never submit an unconfirmed action when its dialog is missing.
                pending = { form, submitter: event.submitter };
                const title = modalElement.querySelector('[data-ui-confirm-title]');
                const message = modalElement.querySelector('[data-ui-confirm-message]');
                const action = modalElement.querySelector('[data-ui-confirm-action]');
                if (title) title.textContent = form.dataset.confirmTitle || defaultTitle;
                if (message) message.textContent = form.dataset.confirmMessage || '';
                if (action) action.textContent = form.dataset.confirmAction || event.submitter?.textContent.trim() || action.dataset.defaultLabel;
                modal.show(event.submitter || document.activeElement);
                return;
            }
            delete form.dataset.uiConfirmed;
            form.dataset.uiSubmitting = 'true';
            form.setAttribute('aria-busy', 'true');
            const submitter = event.submitter;
            if (submitter) {
                submitter.classList.add('adm-button--loading');
                const spinner = document.createElement('span');
                spinner.className = 'adm-loading-spinner'; spinner.setAttribute('aria-hidden', 'true');
                submitter.prepend(spinner);
                const status = document.createElement('span');
                status.className = 'visually-hidden'; status.dataset.uiLoadingStatus = 'true'; status.textContent = document.body.dataset.loadingText || '';
                submitter.append(status);
            }
        });
    });
    const summary = document.querySelector('[data-ui-validation-summary]');
    if (summary) summary.focus();
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        document.querySelectorAll('form[data-ui-form][data-ui-submitting]').forEach(form => {
            delete form.dataset.uiSubmitting; form.removeAttribute('aria-busy');
            form.querySelectorAll('.adm-loading-spinner').forEach(spinner => spinner.remove());
            form.querySelectorAll('[data-ui-loading-status]').forEach(status => status.remove());
            form.querySelectorAll('.adm-button--loading').forEach(button => button.classList.remove('adm-button--loading'));
        });
    });
}