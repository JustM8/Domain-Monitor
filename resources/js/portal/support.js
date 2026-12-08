// Support presentation only. Native checkboxes remain the submitted source of truth.
function initPicker(picker) {
    if (picker.dataset.ready) return;
    picker.dataset.ready = 'true';
    const choices = [...picker.querySelectorAll('[data-picker-choice]')];
    const inputs = choices.map(choice => choice.querySelector('input'));
    const selected = picker.querySelector('[data-picker-selected]');
    const search = picker.querySelector('[data-picker-search]');
    const disclosure = picker.querySelector('details');
    const summary = disclosure.querySelector('summary');
    const render = () => {
        selected.replaceChildren();
        const checked = inputs.filter(input => input.checked);
        picker.querySelector('[data-picker-count]').textContent = `${checked.length} обрано`;
        const rowCount = picker.closest('[data-topic-row]')?.querySelector('[data-topic-responsible-count]');
        if (rowCount) rowCount.textContent = `${checked.length} відпов.`;
        if (!checked.length) {
            const empty = document.createElement('span');
            empty.className = 'portal-soft small';
            empty.textContent = 'Відповідальних ще не обрано';
            selected.append(empty);
        }
        checked.forEach((input, index) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'support-picker-chip';
            chip.disabled = input.disabled;
            chip.textContent = `${input.dataset.pickerLabel} ×`;
            chip.setAttribute('aria-label', `Зняти вибір: ${input.dataset.pickerLabel}`);
            chip.addEventListener('click', () => {
                input.checked = false;
                input.dispatchEvent(new Event('change', { bubbles: true }));
                const buttons = selected.querySelectorAll('button');
                (buttons[Math.min(index, buttons.length - 1)] || summary).focus();
            });
            selected.append(chip);
        });
    };
    inputs.forEach(input => input.addEventListener('change', render));
    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        let found = 0;
        choices.forEach(choice => {
            const matches = choice.textContent.toLocaleLowerCase().includes(query);
            choice.hidden = !matches;
            if (matches) found++;
        });
        picker.querySelector('[data-picker-no-results]').hidden = found > 0;
    });
    picker.addEventListener('keydown', event => {
        if (event.key === 'Escape' && disclosure.open) {
            event.preventDefault();
            disclosure.open = false;
            summary.focus();
        }
        // Search Enter must not submit the enclosing settings form.
        if (event.target === search && event.key === 'Enter') event.preventDefault();
    });
    picker.querySelector('[data-picker-search-wrap]').hidden = false;
    disclosure.open = false;
    render();
}

export function initSupportUi() {
    const root = document.querySelector('.support-ui');
    if (!root || root.dataset.supportReady) return;
    root.dataset.supportReady = 'true';
    const filters = root.querySelector('[data-support-filters]');
    if (filters) {
        const mobile = window.matchMedia('(max-width: 575.98px)');
        const adaptFilters = () => {
            if (filters.contains(document.activeElement)) return;
            filters.open = !mobile.matches || [...filters.querySelectorAll('select')].some(select => select.value);
        };
        mobile.addEventListener('change', adaptFilters);
        adaptFilters();
    }
    const initRow = row => {
        row.querySelectorAll('[data-support-picker]').forEach(initPicker);
        const name = row.querySelector('[data-topic-name]');
        name?.addEventListener('input', () => {
            row.querySelector('[data-topic-label]').textContent = name.value.trim() || 'Новий напрям';
        });
        row.querySelector('[data-topic-active]')?.addEventListener('change', event => {
            const badge = row.querySelector('[data-topic-status]');
            badge.textContent = event.target.checked ? 'Активний' : 'Неактивний';
            badge.classList.toggle('text-bg-success', event.target.checked);
            badge.classList.toggle('text-bg-secondary', !event.target.checked);
        });
    };
    root.querySelectorAll('[data-topic-row]').forEach(initRow);
    const rows = root.querySelector('#support-topic-rows');
    const template = root.querySelector('#support-topic-row-template');
    if (rows && template) {
        let nextIndex = Math.max(-1, ...[...rows.children].map(row => Number(row.dataset.topicIndex))) + 1;
        root.querySelector('#support-topic-add')?.addEventListener('click', () => {
            // Only the trusted server-rendered template is parsed; user labels use textContent.
            const fragment = document.createElement('template');
            fragment.innerHTML = template.innerHTML.replaceAll('__INDEX_LABEL__', String(nextIndex + 1)).replaceAll('__INDEX__', String(nextIndex));
            const row = fragment.content.firstElementChild;
            rows.append(row);
            nextIndex++;
            root.querySelector('[data-support-topics-empty]')?.remove();
            initRow(row);
            row.querySelector('[data-topic-name]').focus();
        });
    }
    const descriptionModal = root.querySelector('#supportClientDescription');
    descriptionModal?.addEventListener('show.bs.modal', event => {
        const trigger = event.relatedTarget;
        descriptionModal.querySelector('[data-support-description-name]').textContent = trigger?.dataset.supportClient || '';
        descriptionModal.querySelector('[data-support-description-body]').textContent = trigger?.dataset.supportDescription || '';
    });
}
