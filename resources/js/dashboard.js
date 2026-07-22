import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    const chartElement = document.getElementById('studentGenderChart');
    const dataElement = document.getElementById('studentGenderChartData');

    if (!chartElement || !dataElement) return;

    let chartData;

    try {
        chartData = JSON.parse(dataElement.textContent);
    } catch {
        return;
    }

    const total = chartData.values.reduce((sum, value) => sum + Number(value), 0);
    const emptyState = document.querySelector('[data-student-chart-empty]');

    if (total === 0) {
        chartElement.hidden = true;
        emptyState?.removeAttribute('hidden');

        return;
    }

    const cssColor = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    const chart = new Chart(chartElement, {
        type: 'doughnut',
        data: {
            labels: chartData.labels,
            datasets: [{
                data: chartData.values,
                backgroundColor: ['#2E86AB', '#D45D79', '#7A8494'],
                borderColor: cssColor('--clr-card'),
                borderWidth: 3,
                hoverOffset: 5,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '66%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: cssColor('--clr-text'),
                        usePointStyle: true,
                        boxWidth: 10,
                        padding: 18,
                        font: { family: 'Sarabun', size: 14 },
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (context) => {
                            const value = Number(context.raw);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : '0.0';

                            return ` ${context.label}: ${value.toLocaleString('th-TH')} คน (${percentage}%)`;
                        },
                    },
                },
            },
        },
    });

    new MutationObserver(() => {
        chart.options.plugins.legend.labels.color = cssColor('--clr-text');
        chart.data.datasets[0].borderColor = cssColor('--clr-card');
        chart.update();
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
});
