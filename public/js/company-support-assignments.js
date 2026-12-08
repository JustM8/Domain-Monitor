(() => {
    'use strict';
    document.querySelectorAll('[data-assignment-picker]').forEach((picker) => {
        const search = picker.querySelector('[data-picker-search]');
        const tags = picker.parentElement.querySelector('[data-picker-tags]');
        const summary = picker.querySelector('[data-picker-summary]');
        const boxes = [...picker.querySelectorAll('input[type="checkbox"]')];
        const refresh = () => {
            const selected = boxes.filter((box) => box.checked);
            summary.textContent = selected.length ? 'Обрано: ' + selected.length : 'Не призначено';
            tags.replaceChildren();
            selected.forEach((box) => {
                const tag = document.createElement('span');
                tag.className = 'badge text-bg-light border d-inline-flex align-items-center gap-1 text-wrap text-start';
                const label = document.createElement('span');
                label.textContent = box.dataset.userLabel;
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn-close ms-1';
                remove.setAttribute('aria-label', 'Прибрати ' + box.dataset.userLabel);
                remove.addEventListener('click', () => {
                    box.checked = false;
                    box.dispatchEvent(new Event('change', { bubbles: true }));
                    summary.focus();
                });
                tag.append(label, remove);
                tags.append(tag);
            });
        };
        boxes.forEach((box) => box.addEventListener('change', refresh));
        search.hidden = false;
        search.addEventListener('input', () => {
            const needle = search.value.trim().toLocaleLowerCase('uk');
            let visible = 0;
            picker.querySelectorAll('[data-picker-option]').forEach((option) => {
                const show = option.textContent.toLocaleLowerCase('uk').includes(needle);
                // Bootstrap d-flex uses !important, so hide through the inline priority.
                option.style.setProperty('display', show ? 'flex' : 'none', 'important');
                if (show) visible++;
            });
            picker.querySelector('[data-picker-no-results]').hidden = visible !== 0;
        });
        refresh();
    });
})();