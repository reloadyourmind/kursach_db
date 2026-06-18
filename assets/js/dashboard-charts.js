const COLORS = {
    primary: '#7c3aed',
    primaryLight: 'rgba(124, 58, 237, 0.15)',
    teal: '#0d9488',
    tealLight: 'rgba(13, 148, 136, 0.15)',
    orange: '#ea580c',
    purple: '#7c3aed',
    blue: '#2563eb',
};

function readChartData() {
    const el = document.getElementById('dashboard-chart-data');
    if (!el) {
        return null;
    }

    try {
        return JSON.parse(el.textContent);
    } catch {
        return null;
    }
}

function formatMonth(label) {
    const [year, month] = label.split('-');
    const months = ['Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'];

    return months[parseInt(month, 10) - 1] ?? label;
}

export function initDashboardCharts(Chart) {
    const data = readChartData();
    if (!data || !Chart) {
        return;
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const animation = reducedMotion ? false : { duration: 600 };

    const labels = (data.chartData ?? []).map((d) => formatMonth(d.month));

    const trendEl = document.getElementById('chart-trend');
    if (trendEl) {
        new Chart(trendEl, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Пожертвования',
                        data: data.chartData.map((d) => d.donations),
                        backgroundColor: COLORS.primaryLight,
                        borderColor: COLORS.primary,
                        borderWidth: 1,
                        borderRadius: 6,
                    },
                    {
                        label: 'Помощь',
                        data: data.chartData.map((d) => d.assistance),
                        backgroundColor: COLORS.tealLight,
                        borderColor: COLORS.teal,
                        borderWidth: 1,
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                animation,
                plugins: { legend: { position: 'bottom' } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f0f0f0' } },
                    x: { grid: { display: false } },
                },
            },
        });
    }

    const completionEl = document.getElementById('chart-completion');
    if (completionEl) {
        const pct = data.avgCompletion ?? 0;
        new Chart(completionEl, {
            type: 'doughnut',
            data: {
                labels: ['Прогресс', 'Остаток'],
                datasets: [{
                    data: [pct, Math.max(0, 100 - pct)],
                    backgroundColor: [COLORS.primary, '#ede9fe'],
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                animation,
                cutout: '75%',
                plugins: { legend: { display: false } },
            },
        });
    }

    const breakdownEl = document.getElementById('chart-breakdown');
    if (breakdownEl && data.breakdown?.length) {
        const palette = [COLORS.primary, COLORS.orange, COLORS.teal, COLORS.blue, '#a78bfa'];
        new Chart(breakdownEl, {
            type: 'doughnut',
            data: {
                labels: data.breakdown.map((b) => b.label),
                datasets: [{
                    data: data.breakdown.map((b) => b.value),
                    backgroundColor: palette.slice(0, data.breakdown.length),
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                animation,
                plugins: { legend: { position: 'bottom' } },
            },
        });
    }

    const sparkEl = document.getElementById('chart-sparkline');
    if (sparkEl) {
        new Chart(sparkEl, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Пожертвования',
                    data: data.chartData.map((d) => d.donations),
                    borderColor: COLORS.primary,
                    backgroundColor: 'rgba(124, 58, 237, 0.08)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: COLORS.primary,
                }],
            },
            options: {
                responsive: true,
                animation,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f0f0f0' } },
                    x: { grid: { display: false } },
                },
            },
        });
    }

    const highlightEl = document.getElementById('chart-highlight-spark');
    if (highlightEl) {
        new Chart(highlightEl, {
            type: 'line',
            data: {
                labels: data.sparkline.map((_, i) => i + 1),
                datasets: [{
                    data: data.sparkline,
                    borderColor: '#fff',
                    backgroundColor: 'rgba(255,255,255,0.15)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    borderWidth: 2,
                }],
            },
            options: {
                responsive: true,
                animation,
                plugins: { legend: { display: false } },
                scales: {
                    x: { display: false },
                    y: { display: false },
                },
            },
        });
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    if (!document.getElementById('dashboard-chart-data')) {
        return;
    }

    const { default: Chart } = await import('chart.js/auto');
    initDashboardCharts(Chart);
});
