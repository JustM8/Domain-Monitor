export function initAccessUi() {
    document.querySelectorAll('.access-ui [data-access-secret]').forEach(group => {
        if (group.dataset.ready) return;
        group.dataset.ready = 'true';
        const input = group.querySelector('input');
        const toggle = group.querySelector('[data-access-secret-toggle]');
        const status = group.querySelector('[data-access-secret-status]');
        const label = group.querySelector('label').textContent.trim();
        toggle.addEventListener('click', () => {
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            toggle.textContent = visible ? 'Сховати' : 'Показати';
            toggle.setAttribute('aria-pressed', String(visible));
            toggle.setAttribute('aria-label', `${visible ? 'Сховати' : 'Показати'}: ${label}`);
        });
        group.querySelector('[data-access-secret-copy]')?.addEventListener('click', async () => {
            try {
                if (navigator.clipboard?.writeText) await navigator.clipboard.writeText(input.value);
                else {
                    const field = document.createElement('textarea');
                    field.value = input.value;
                    field.style.cssText = 'position:fixed;opacity:0;pointer-events:none';
                    document.body.append(field); field.select();
                    const copied = document.execCommand('copy'); field.remove();
                    group.querySelector('[data-access-secret-copy]').focus();
                    if (!copied) throw new Error('Clipboard unavailable');
                }
                status.textContent = 'Скопійовано.';
            } catch {
                status.textContent = 'Не вдалося скопіювати. Покажіть значення та скопіюйте вручну.';
            }
        });
    });
}
