import './bootstrap';
import { Popover } from 'bootstrap';
// Shared portal primitives and opt-in module presentation.
import { initTheme } from './portal/theme';
import { initShell } from './portal/shell';
import { initForms } from './portal/forms';
import { initHelp } from './portal/help';
import { initSupportUi } from './portal/support';
import { initSupportPreviews } from './portal/support-previews';
import { initSupportAnalytics } from './portal/support-charts';
import { initSites } from './portal/sites';
import { initSitePickers } from './portal/selectors';
import { initAccessUi } from './portal/access-ui';
import { initTables } from './portal/tables';
import { initMonitoring } from './portal/monitoring';
import { initMonitoringCharts } from './portal/charts';

const bootPortalUi = () => {
    if (!document.body.classList.contains('portal-shell-v2')) return;
    initTheme();
    initShell();
    initForms();
    initHelp();
    initTables();
    initSupportUi();
    initSupportPreviews(document, Popover);
    initSupportAnalytics();
    initSites();
    initSitePickers();
    initAccessUi();
    if (document.body.classList.contains('monitoring-page')) {
        initMonitoring();
        initMonitoringCharts();
    }
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bootPortalUi, { once: true });
else bootPortalUi();
