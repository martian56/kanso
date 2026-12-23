(function () {
    'use strict';

    const source = document.getElementById('chart-data');

    if (!source || typeof Chart === 'undefined') {
        return;
    }

    const data = JSON.parse(source.textContent);
    const styles = getComputedStyle(document.documentElement);
    const accent = '#5e6ad2';
    const text = 'rgba(226, 227, 232, 0.62)';
    const grid = 'rgba(255, 255, 255, 0.06)';
    const priorityColors = ['#f2994a', '#eb5757', '#f2c94c', '#4ea7fc', '#6b6f76'];

    Chart.defaults.color = text;
    Chart.defaults.font.family = styles.getPropertyValue('--font') || 'Inter, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.borderColor = grid;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;
    Chart.defaults.plugins.legend.labels.boxHeight = 8;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.tooltip.backgroundColor = '#1e1f24';
    Chart.defaults.plugins.tooltip.borderColor = 'rgba(255, 255, 255, 0.1)';
    Chart.defaults.plugins.tooltip.borderWidth = 1;
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;
    Chart.defaults.maintainAspectRatio = false;

    const axes = {
        x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } },
        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: grid }, border: { display: false } }
    };

    function draw(id, config) {
        const canvas = document.getElementById(id);

        if (canvas) {
            new Chart(canvas, config);
        }
    }

    if (data.monthly) {
        draw('chart-monthly', {
            type: 'line',
            data: {
                labels: data.monthly.labels,
                datasets: [
                    { label: 'Created', data: data.monthly.created, borderColor: '#95a2b3', backgroundColor: 'rgba(149, 162, 179, 0.12)', tension: 0.35, fill: true, pointRadius: 3 },
                    { label: 'Completed', data: data.monthly.completed, borderColor: accent, backgroundColor: 'rgba(94, 106, 210, 0.18)', tension: 0.35, fill: true, pointRadius: 3 }
                ]
            },
            options: { interaction: { mode: 'index', intersect: false }, scales: axes, plugins: { legend: { position: 'top', align: 'end' } } }
        });
    }

    if (data.status) {
        draw('chart-status', {
            type: 'doughnut',
            data: {
                labels: data.status.labels,
                datasets: [{ data: data.status.values, backgroundColor: data.status.colors, borderColor: '#141518', borderWidth: 2 }]
            },
            options: { cutout: '68%', plugins: { legend: { position: 'right' } } }
        });
    }

    if (data.priority) {
        draw('chart-priority', {
            type: 'bar',
            data: {
                labels: data.priority.labels,
                datasets: [{ label: 'Issues', data: data.priority.values, backgroundColor: priorityColors, borderRadius: 6, maxBarThickness: 42 }]
            },
            options: { scales: axes, plugins: { legend: { display: false } } }
        });
    }

    if (data.project) {
        draw('chart-project', {
            type: 'bar',
            data: {
                labels: data.project.labels,
                datasets: [
                    { label: 'Completed', data: data.project.completed, backgroundColor: accent, borderRadius: 4, maxBarThickness: 36 },
                    { label: 'Open', data: data.project.open, backgroundColor: 'rgba(149, 162, 179, 0.35)', borderRadius: 4, maxBarThickness: 36 }
                ]
            },
            options: {
                indexAxis: 'y',
                scales: { x: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: grid } }, y: { stacked: true, grid: { display: false } } },
                plugins: { legend: { position: 'top', align: 'end' } }
            }
        });
    }

    if (data.label) {
        draw('chart-label', {
            type: 'bar',
            data: {
                labels: data.label.labels,
                datasets: [{ label: 'Issues', data: data.label.values, backgroundColor: data.label.colors, borderRadius: 6, maxBarThickness: 42 }]
            },
            options: { scales: axes, plugins: { legend: { display: false } } }
        });
    }

    if (data.monthly && data.monthly.users) {
        draw('chart-admin-growth', {
            type: 'bar',
            data: {
                labels: data.monthly.labels,
                datasets: [
                    { label: 'New users', data: data.monthly.users, backgroundColor: '#bb87fc', borderRadius: 4, maxBarThickness: 28 },
                    { label: 'New issues', data: data.monthly.issues, backgroundColor: accent, borderRadius: 4, maxBarThickness: 28 }
                ]
            },
            options: { scales: axes, plugins: { legend: { position: 'top', align: 'end' } } }
        });
    }
})();
