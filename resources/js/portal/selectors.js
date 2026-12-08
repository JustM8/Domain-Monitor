// Progressive enhancement of the existing site_ids[] selection contract.
export function initSitePickers(root = document) {
    root.querySelectorAll('[data-site-picker]').forEach(picker => {
        if (picker.dataset.ready) return;
        const native = picker.querySelector('[data-site-picker-native]');
        const input = picker.querySelector('[data-site-picker-search]');
        const results = picker.querySelector('[data-site-picker-results]');
        const chips = picker.querySelector('[data-site-picker-selected]');
        const hidden = picker.querySelector('[data-site-picker-hidden]');
        const status = picker.querySelector('[data-site-picker-status]');
        if (!native || !input || !results || !chips || !hidden || !status) return;
        picker.dataset.ready = 'true';
        const readonly = picker.dataset.readonly === 'true';
        const options = [...native.options].map(option => ({ id: option.value, label: option.label, search: option.dataset.search || '' }));
        let initial = [...native.selectedOptions].map(option => option.value);
        try {
            const saved = JSON.parse(picker.dataset.selected);
            if (Array.isArray(saved)) initial = saved.map(String);
        } catch { /* Native selection remains usable if enhancement metadata is absent. */ }
        // Preserve association order: FTP still uses the first submitted site as site_id.
        let selected = [...new Set(initial)].filter(id => options.some(option => option.id === id));
        let matches = [], active = -1;
        const close = () => {
            results.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        };
        const highlight = () => {
            [...results.children].forEach((option, index) => {
                option.setAttribute('aria-selected', String(index === active));
                option.classList.toggle('active', index === active);
            });
            if (active >= 0) {
                input.setAttribute('aria-activedescendant', results.children[active].id);
                results.children[active].scrollIntoView({ block: 'nearest' });
            } else input.removeAttribute('aria-activedescendant');
        };
        const choose = option => {
            if (readonly || selected.includes(option.id)) return;
            selected.push(option.id);
            input.value = '';
            renderSelection();
            close();
            input.focus();
            close(); // Focus can reopen the results; selection ends with a closed list.
        };
        const search = () => {
            if (readonly) return;
            const query = input.value.trim().toLocaleLowerCase();
            matches = options.filter(option => !selected.includes(option.id) && `${option.label} ${option.search}`.toLocaleLowerCase().includes(query));
            active = -1;
            results.replaceChildren();
            matches.forEach((option, index) => {
                const button = document.createElement('button');
                button.type = 'button'; button.tabIndex = -1;
                button.id = `${results.id}-${index}`;
                button.setAttribute('role', 'option');
                button.setAttribute('aria-selected', 'false');
                const label = document.createElement('strong'); label.textContent = option.label;
                const detail = document.createElement('span'); detail.textContent = option.search;
                button.append(label, detail);
                button.addEventListener('pointerdown', event => event.preventDefault());
                button.addEventListener('click', () => choose(option));
                results.append(button);
            });
            results.hidden = matches.length === 0;
            input.setAttribute('aria-expanded', String(matches.length > 0));
            input.removeAttribute('aria-activedescendant');
            status.textContent = matches.length ? `Знайдено: ${matches.length}. Обрано: ${selected.length}.` : 'Нових збігів немає. Змініть пошук або перевірте вже обрані сайти.';
        };
        const renderSelection = () => {
            chips.replaceChildren(); hidden.replaceChildren();
            [...native.options].forEach(option => { option.selected = selected.includes(option.value); });
            selected.forEach((id, index) => {
                const option = options.find(option => option.id === id);
                if (!option) return;
                const chip = document.createElement('button');
                chip.type = 'button'; chip.disabled = readonly;
                chip.className = 'access-site-chip';
                chip.textContent = readonly ? option.label : `${option.label} ×`;
                chip.setAttribute('aria-label', `Прибрати сайт: ${option.label}`);
                chip.addEventListener('click', () => {
                    if (readonly) return;
                    selected = selected.filter(current => current !== id);
                    renderSelection(); close();
                    (chips.children[Math.min(index, chips.children.length - 1)] || input).focus();
                });
                chips.append(chip);
                const field = document.createElement('input');
                field.type = 'hidden'; field.name = 'site_ids[]'; field.value = id;
                hidden.append(field);
            });
            if (!selected.length) {
                const empty = document.createElement('span');
                empty.className = 'adm-field-help'; empty.textContent = 'Сайти ще не обрані'; chips.append(empty);
            }
            status.textContent = `Обрано сайтів: ${selected.length}.`;
        };
        input.addEventListener('focus', search);
        input.addEventListener('input', search);
        input.addEventListener('keydown', event => {
            if (readonly || event.isComposing) return;
            if (event.key === 'Escape') { event.preventDefault(); close(); return; }
            if (event.key === 'Tab') { close(); return; }
            if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
                event.preventDefault();
                if (results.hidden) search();
                if (!matches.length) return;
                active = event.key === 'ArrowDown' ? Math.min(active + 1, matches.length - 1) : (active < 0 ? matches.length - 1 : Math.max(0, active - 1));
                highlight();
            }
            if (event.key === 'Enter') {
                event.preventDefault(); // Never submit a business form from the search input.
                if (!results.hidden && active >= 0) choose(matches[active]);
                else if (!results.hidden && matches.length === 1) choose(matches[0]);
            }
        });
        picker.addEventListener('focusout', event => { if (!picker.contains(event.relatedTarget)) close(); });
        document.addEventListener('pointerdown', event => { if (!picker.contains(event.target)) close(); });
        renderSelection(); close();
        native.disabled = true; // Hidden fields are the sole enhanced submission source.
        picker.querySelector('[data-site-picker-fallback]').hidden = true;
        picker.querySelector('[data-site-picker-enhanced]').hidden = false;
    });
}
