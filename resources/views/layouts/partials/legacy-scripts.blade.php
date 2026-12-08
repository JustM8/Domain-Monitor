<script>
document.addEventListener('DOMContentLoaded', function () {
    (function () {
        if (typeof bootstrap === 'undefined') {
            return;
        }

        document.querySelectorAll('.toast').forEach((toastElement) => {
            bootstrap.Toast.getOrCreateInstance(toastElement).show();
        });
    })();

    (function () {
        const toggleButtons = document.querySelectorAll('[data-secret-toggle]');
        const copyButtons = document.querySelectorAll('[data-secret-copy]');

        const copyText = async (value) => {
            if (!value) return;

            try {
                await navigator.clipboard.writeText(value);
            } catch (error) {
                const textarea = document.createElement('textarea');
                textarea.value = value;
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                textarea.remove();
            }
        };

        toggleButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.querySelector(button.dataset.secretToggle);

                if (!input) {
                    return;
                }

                const secretValue = input.dataset.secretValue;
                const secretMasked = input.dataset.secretMasked || '******';
                const isCustomMasked = typeof secretValue !== 'undefined';
                const isHidden = isCustomMasked ? input.value === secretMasked : input.type === 'password';

                if (isCustomMasked) {
                    input.type = 'text';
                    input.value = isHidden ? secretValue : secretMasked;
                } else {
                    input.type = isHidden ? 'text' : 'password';
                }

                const icon = button.querySelector('i');

                if (icon) {
                    icon.classList.toggle('bi-eye', isHidden);
                    icon.classList.toggle('bi-eye-slash', !isHidden);
                }
            });
        });

        copyButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.querySelector(button.dataset.secretCopy);

                if (!input) {
                    return;
                }

                const secretValue = input.dataset.secretValue;
                copyText(typeof secretValue !== 'undefined' ? secretValue : (input.value || ''));
            });
        });
    })();

    (function () {
        const modal = document.getElementById('deleteConfirmModal');
        if (!modal || typeof bootstrap === 'undefined') return;

        const title = modal.querySelector('[data-delete-modal-title]');
        const subject = modal.querySelector('[data-delete-modal-subject]');
        const message = modal.querySelector('[data-delete-modal-message]');
        const confirmButton = modal.querySelector('[data-delete-modal-confirm]');
        const instance = bootstrap.Modal.getOrCreateInstance(modal);
        const deleteForms = document.querySelectorAll('form[data-delete-confirm]');
        let pendingForm = null;

        const resetState = () => {
            pendingForm = null;
        };

        deleteForms.forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.deleteConfirmed === 'true') {
                    delete form.dataset.deleteConfirmed;
                    return;
                }

                event.preventDefault();
                pendingForm = form;

                if (title) {
                    title.textContent = form.dataset.deleteTitle || '{{ __('portal.confirm_delete_title') }}';
                }

                if (subject) {
                    subject.textContent = form.dataset.deleteSubject || '';
                    subject.classList.toggle('d-none', !subject.textContent);
                }

                if (message) {
                    message.textContent = form.dataset.deleteMessage || '{{ __('portal.confirm_delete_message') }}';
                }

                if (confirmButton) {
                    confirmButton.textContent = form.dataset.deleteAction || '{{ __('portal.confirm_delete_action') }}';
                }

                instance.show();
            });
        });

        confirmButton?.addEventListener('click', () => {
            if (!pendingForm) return;

            const form = pendingForm;
            form.dataset.deleteConfirmed = 'true';
            resetState();
            instance.hide();

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
                return;
            }

            form.submit();
        });

        modal.addEventListener('hidden.bs.modal', resetState);
    })();


}, { once: true });
</script>
