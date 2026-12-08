import Chart from 'chart.js/auto';

const charts = new Map();
let themeListenerInstalled = false;

const palette = (page) => {
    const styles = getComputedStyle(page);
    const value = (name, fallback) => styles.getPropertyValue(name).trim() || fallback;
    return {
        text: value('--adm-text', '#101828'),
        muted: value('--adm-muted', '#667085'),
        border: value('--adm-border', '#e4e7ec'),
        surface: value('--adm-surface', '#ffffff'),
        uptime: value('--adm-success', '#067647'),
        coverage: value('--adm-info', '#175cd3'),
    };
};

const applyTheme = (entry) => {
    const colors = palette(entry.page);
    entry.chart.data.datasets[0].borderColor = colors.uptime;
    entry.chart.data.datasets[0].backgroundColor = colors.uptime;
    entry.chart.data.datasets[1].borderColor = colors.coverage;
    entry.chart.data.datasets[1].backgroundColor = colors.coverage;
    entry.chart.options.plugins.legend.labels.color = colors.text;
    Object.values(entry.chart.options.scales).forEach((scale) => {
        scale.ticks.color = colors.muted;
        scale.grid.color = colors.border;
        scale.border.color = colors.border;
    });
    Object.assign(entry.chart.options.plugins.tooltip, {
        backgroundColor: colors.surface,
        titleColor: colors.text,
        bodyColor: colors.text,
        borderColor: colors.border,
        borderWidth: 1,
    });
    entry.chart.update('none');
};

const selectPeriod = (entry, days) => {
    const rows = entry.payload.rows.slice(-days);
    entry.chart.data.labels = rows.map((row) => row.label);
    entry.chart.data.datasets[0].data = rows.map((row) => row.uptime === null ? null : Number(row.uptime));
    entry.chart.data.datasets[1].data = rows.map((row) => row.coverage === null ? null : Number(row.coverage));
    const hasData = rows.some((row) => row.uptime !== null || row.coverage !== null);
    const wrap = entry.canvas.closest('.adm-chart-wrap');
    const empty = entry.container.querySelector('[data-monitoring-chart-empty]');
    if (wrap) wrap.hidden = !hasData;
    if (empty) empty.hidden = hasData;
    entry.chart.update('none');
    if (hasData) entry.chart.resize();
};

export const initMonitoringCharts = (root = document) => {
    const pages = root.matches?.('.monitoring-ui') ? [root] : root.querySelectorAll('.monitoring-ui');
    pages.forEach((page) => {
        page.querySelectorAll('[data-monitoring-statistics]').forEach((container) => {
            const canvas = container.querySelector('[data-monitoring-chart]');
            const source = container.querySelector('[data-monitoring-chart-data]');
            if (!canvas || !source || charts.has(canvas)) return;
            let payload;
            try { payload = JSON.parse(source.textContent); } catch { return; }
            if (!Array.isArray(payload.rows)) return;
            const colors = palette(page);
            const chart = new Chart(canvas, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [
                        { label: payload.labels.uptime, data: [], borderColor: colors.uptime, backgroundColor: colors.uptime, borderWidth: 2, pointRadius: 3, pointHoverRadius: 5, tension: 0, spanGaps: false },
                        { label: payload.labels.coverage, data: [], borderColor: colors.coverage, backgroundColor: colors.coverage, borderWidth: 2, pointRadius: 3, pointHoverRadius: 5, tension: 0, spanGaps: false, borderDash: [5, 4] },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { color: colors.text, usePointStyle: true, padding: 20 } },
                        tooltip: {
                            backgroundColor: colors.surface, titleColor: colors.text, bodyColor: colors.text,
                            borderColor: colors.border, borderWidth: 1,
                            callbacks: { label: (context) => context.dataset.label + ': ' + (context.parsed.y === null ? payload.labels.noData : Number(context.parsed.y).toLocaleString('uk-UA', { maximumFractionDigits: 2 }) + '%') },
                        },
                    },
                    scales: {
                        x: { ticks: { color: colors.muted, maxRotation: 0, autoSkip: true }, grid: { color: colors.border, display: false }, border: { color: colors.border } },
                        y: { min: 0, max: 100, ticks: { color: colors.muted, callback: (value) => value + '%' }, grid: { color: colors.border }, border: { color: colors.border } },
                    },
                },
            });
            const entry = { canvas, chart, payload, page, container };
            charts.set(canvas, entry);
            container.addEventListener('monitoring:period-changed', (event) => selectPeriod(entry, event.detail.days));
            selectPeriod(entry, Number(container.dataset.monitoringPeriod || 30));
        });
    });
    if (!themeListenerInstalled) {
        themeListenerInstalled = true;
        window.addEventListener('portal:theme-changed', () => {
            charts.forEach((entry, canvas) => {
                if (!canvas.isConnected) { entry.chart.destroy(); charts.delete(canvas); }
                else applyTheme(entry);
            });
        });
    }
};