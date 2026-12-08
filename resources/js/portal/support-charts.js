import Chart from 'chart.js/auto';
const getCssVar = name => getComputedStyle(document.querySelector('.support-ui')).getPropertyValue(name).trim();
const destroyChart = chart => chart?.destroy();
function renderSupportAnalytics() {
    const root = document.querySelector('.support-ui');
    const dataEl = root?.querySelector('#support-analytics-data');
    if (!dataEl) {
        return;
    }

    const existingCharts = window.__supportAnalyticsCharts ?? {};
    Object.values(existingCharts).forEach(destroyChart);
    window.__supportAnalyticsCharts = {};

    const data = JSON.parse(dataEl.textContent || '{}');
    const colors = {
        primary: getCssVar('--adm-primary') || '#5b748b',
        accent: getCssVar('--adm-success') || '#9f7156',
        muted: getCssVar('--adm-muted') || '#6e746f',
        text: getCssVar('--adm-text') || '#232831',
        border: getCssVar('--adm-border') || 'rgba(0,0,0,0.12)',
        surface: getCssVar('--adm-surface') || '#f5f2ec',
    };


    const gridColor = colors.border;
    const tickOptions = { color: colors.muted, font: { family: getCssVar('--adm-font'), size: 12 } };
    const shortenLabel = function(value) {
        const label = String(this.getLabelForValue(value));
        const limit = this.chart.width < 360 ? 16 : 26;
        return label.length > limit ? label.slice(0, limit - 1) + '…' : label;
    };
    const commonBar = {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        plugins: {
            legend: {
                position: 'bottom',
                align: 'start',
                labels: {
                    boxWidth: 10,
                    boxHeight: 10,
                },
            },
        },
        scales: {
            x: {
                beginAtZero: true,
                grid: { color: gridColor },
                ticks: { ...tickOptions, precision: 0 },
            },
            y: {
                ticks: { ...tickOptions, callback: shortenLabel },
                grid: { display: false },
            },
        },
    };

    const setChart = (id, config) => {
        const canvas = document.getElementById(id);
        if (!canvas) {
            return;
        }

        const allValues = config.data.datasets.flatMap(dataset => dataset.data || []);
        canvas.parentElement.querySelector('.support-chart-empty')?.remove();
        canvas.hidden = !allValues.some(value => Number(value) > 0);
        if (canvas.hidden) {
            const empty = document.createElement('p');
            empty.className = 'support-chart-empty';
            empty.textContent = 'Ще немає даних для цього графіка';
            canvas.parentElement.append(empty);
            return;
        }
        config.options.animation = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 250 };
        config.options.color = colors.muted;
        config.options.plugins ||= {};
        config.options.plugins.legend ||= {};
        config.options.plugins.legend.labels = { ...config.options.plugins.legend.labels, color: colors.text, usePointStyle: true, boxWidth: 10, padding: 16 };
        config.options.plugins.tooltip = { backgroundColor: '#101828', titleColor: '#fff', bodyColor: '#fff' };
        const chart = new Chart(canvas, config);
        window.__supportAnalyticsCharts[id] = chart;
    };

    setChart('support-analytics-status-chart', {
        type: 'doughnut',
        data: {
            labels: data.status?.labels ?? [],
            datasets: [{
                data: data.status?.values ?? [],
                backgroundColor: [getCssVar('--adm-warning'), colors.primary, colors.accent],
                borderWidth: 0,
                hoverOffset: 6,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: {
                    position: 'bottom',
                },
                tooltip: {
                    backgroundColor: 'rgba(20, 24, 32, 0.96)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                },
            },
        },
    });

    setChart('support-analytics-ratings-chart', {
        type: 'bar',
        data: {
            labels: data.ratings?.labels ?? [],
            datasets: [{
                label: 'К-сть звернень',
                data: data.ratings?.values ?? [],
                backgroundColor: [
                    '#d86e64',
                    '#e38f53',
                    '#dcb85c',
                    '#a6bc63',
                    '#7eb77b',
                    '#5aa8a3',
                ],
                borderRadius: 10,
                borderSkipped: false,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(20, 24, 32, 0.96)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: gridColor },
                    ticks: { ...tickOptions, precision: 0 },
                },
                y: {
                    ticks: { ...tickOptions, callback: shortenLabel },
                    grid: { display: false },
                },
            },
        },
    });

    setChart('support-analytics-topics-chart', {
        type: 'bar',
        data: {
            labels: data.topics?.labels ?? [],
            datasets: [
                {
                    label: 'Усього',
                    data: data.topics?.tickets ?? [],
                    backgroundColor: colors.primary,
                    borderRadius: 10,
                    borderSkipped: false,
                },
                {
                    label: 'Закриті',
                    data: data.topics?.closed ?? [],
                    backgroundColor: colors.accent,
                    borderRadius: 10,
                    borderSkipped: false,
                },
            ],
        },
        options: {
            ...commonBar,
            scales: {
                ...commonBar.scales,
                x: {
                    ...commonBar.scales.x,
                    stacked: false,
                },
                y: {
                    ...commonBar.scales.y,
                },
            },
        },
    });

    setChart('support-analytics-managers-chart', {
        type: 'bar',
        data: {
            labels: data.managers?.labels ?? [],
            datasets: [
                {
                    label: 'Усього',
                    data: data.managers?.tickets ?? [],
                    backgroundColor: colors.primary,
                    borderRadius: 10,
                    borderSkipped: false,
                },
                {
                    label: 'Закриті',
                    data: data.managers?.closed ?? [],
                    backgroundColor: colors.accent,
                    borderRadius: 10,
                    borderSkipped: false,
                },
            ],
        },
        options: {
            ...commonBar,
            scales: {
                ...commonBar.scales,
                x: {
                    ...commonBar.scales.x,
                    stacked: false,
                },
                y: {
                    ...commonBar.scales.y,
                },
            },
        },
    });
};


export function initSupportAnalytics() {
    const root = document.querySelector('.support-ui');
    if (!root?.querySelector('#support-analytics-data') || root.dataset.chartsReady) return;
    root.dataset.chartsReady = 'true';
    renderSupportAnalytics();
    window.addEventListener('portal:theme-changed', renderSupportAnalytics);
}
