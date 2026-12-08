const monitoringRoots = (root) => root.matches?.('.monitoring-ui') ? [root] : root.querySelectorAll('.monitoring-ui');

const initTypeFields = (container) => {
    if (container.dataset.monitoringInitialized) return;
    container.dataset.monitoringInitialized = 'true';
    const type = container.querySelector('[data-monitoring-type]');
    const groups = Array.from(container.querySelectorAll('[data-monitoring-type-fields]'));
    const initiallyDisabled = new Map(groups.map((group) => [group, group.disabled]));
    const updateType = () => {
        groups.forEach((group) => {
            const active = group.dataset.monitoringTypeFields.split(/\s+/).includes(type?.value);
            group.hidden = !active;
            // Only this type-specific fieldset changes. An outer permission
            // fieldset remains authoritative, and initially disabled groups stay disabled.
            group.disabled = initiallyDisabled.get(group) || !active;
        });
    };
    type?.addEventListener('change', updateType);
    updateType();

    const mode = container.querySelector('[data-monitoring-recipient-mode]');
    const recipients = container.querySelector('[data-monitoring-recipients]');
    const updateRecipients = () => {
        if (recipients) recipients.hidden = mode?.value !== 'explicit';
        // Preserve the selected values on inherited/muted modes. The server
        // decides delivery recipients from recipient_mode.
    };
    mode?.addEventListener('change', updateRecipients);
    updateRecipients();
};

const initStatisticsTabs = (container) => {
    if (container.dataset.monitoringTabsInitialized) return;
    container.dataset.monitoringTabsInitialized = 'true';
    const tabs = Array.from(container.querySelectorAll('[data-monitoring-days]'));
    const panels = Array.from(container.querySelectorAll('[data-monitoring-panel]'));
    const rows = Array.from(container.querySelectorAll('[data-monitoring-day]'));
    const select = (tab, focus = false) => {
        const days = Number(tab.dataset.monitoringDays);
        tabs.forEach((item) => {
            const active = item === tab;
            item.setAttribute('aria-selected', String(active));
            item.tabIndex = active ? 0 : -1;
        });
        panels.forEach((panel) => { panel.hidden = Number(panel.dataset.monitoringPanel) !== days; });
        rows.forEach((row, index) => { row.hidden = index < rows.length - days; });
        container.dataset.monitoringPeriod = String(days);
        container.dispatchEvent(new CustomEvent('monitoring:period-changed', { bubbles: true, detail: { days } }));
        if (focus) tab.focus();
    };
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => select(tab));
        tab.addEventListener('keydown', (event) => {
            let target;
            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') target = (index + 1) % tabs.length;
            if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') target = (index - 1 + tabs.length) % tabs.length;
            if (event.key === 'Home') target = 0;
            if (event.key === 'End') target = tabs.length - 1;
            if (target !== undefined) {
                event.preventDefault();
                select(tabs[target], true);
            }
        });
    });
    const selected = tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') || tabs[0];
    if (selected) select(selected);
};

export const initMonitoring = (root = document) => {
    monitoringRoots(root).forEach((page) => {
        page.querySelectorAll('[data-monitoring-fields]').forEach(initTypeFields);
        page.querySelectorAll('[data-monitoring-statistics]').forEach(initStatisticsTabs);
    });
};