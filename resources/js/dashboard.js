import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    const dashboard = document.querySelector('[data-dashboard-page]');

    if (!dashboard) return;

    const cssColor = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const charts = [];

    const readChartData = (id) => {
        const element = document.getElementById(id);

        if (!element) return null;

        try {
            const data = JSON.parse(element.textContent);

            return {
                labels: Array.isArray(data.labels) ? data.labels : [],
                values: Array.isArray(data.values)
                    ? data.values.map((value) => Number(value) || 0)
                    : [],
            };
        } catch {
            return null;
        }
    };

    const showEmptyState = (canvas, selector) => {
        canvas.hidden = true;
        dashboard.querySelector(selector)?.removeAttribute('hidden');
    };

    const genderCanvas = document.getElementById('studentGenderChart');
    const genderData = readChartData('studentGenderChartData');

    if (genderCanvas && genderData) {
        const total = genderData.values.reduce((sum, value) => sum + value, 0);

        if (total === 0) {
            showEmptyState(genderCanvas, '[data-student-gender-chart-empty]');
        } else {
            const chart = new Chart(genderCanvas, {
                type: 'doughnut',
                data: {
                    labels: genderData.labels,
                    datasets: [{
                        data: genderData.values,
                        backgroundColor: ['#2E86AB', '#D45D79'],
                        borderColor: cssColor('--clr-card'),
                        borderWidth: 4,
                        hoverOffset: 5,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    animation: { duration: reducedMotion ? 0 : 650 },
                    plugins: {
                        legend: { display: false },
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

            charts.push({
                chart,
                updateTheme: () => {
                    chart.data.datasets[0].borderColor = cssColor('--clr-card');
                },
            });
        }
    }

    const gradeCanvas = document.getElementById('studentGradeChart');
    const gradeData = readChartData('studentGradeChartData');

    if (gradeCanvas && gradeData) {
        const total = gradeData.values.reduce((sum, value) => sum + value, 0);

        if (total === 0) {
            showEmptyState(gradeCanvas, '[data-student-grade-chart-empty]');
        } else {
            const chart = new Chart(gradeCanvas, {
                type: 'bar',
                data: {
                    labels: gradeData.labels,
                    datasets: [{
                        data: gradeData.values,
                        backgroundColor: '#35B4D6',
                        hoverBackgroundColor: '#249DBF',
                        borderRadius: 5,
                        borderSkipped: false,
                        maxBarThickness: 28,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: reducedMotion ? 0 : 650 },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (context) => ` ${Number(context.raw).toLocaleString('th-TH')} คน`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                color: cssColor('--clr-muted'),
                                precision: 0,
                            },
                            grid: { color: cssColor('--clr-border') },
                            border: { display: false },
                        },
                        y: {
                            ticks: {
                                color: cssColor('--clr-text'),
                                font: { family: 'Sarabun', size: 13, weight: 600 },
                            },
                            grid: { display: false },
                            border: { display: false },
                        },
                    },
                },
            });

            charts.push({
                chart,
                updateTheme: () => {
                    chart.options.scales.x.ticks.color = cssColor('--clr-muted');
                    chart.options.scales.x.grid.color = cssColor('--clr-border');
                    chart.options.scales.y.ticks.color = cssColor('--clr-text');
                },
            });
        }
    }

    if (charts.length === 0) return;

    new MutationObserver(() => {
        charts.forEach(({ chart, updateTheme }) => {
            updateTheme();
            chart.update('none');
        });
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
});
