(() => {
    const dataElement = document.getElementById('statistics-chart-data');

    if (!(dataElement instanceof HTMLScriptElement) || typeof window.Chart === 'undefined') {
        return;
    }

    let chartData = {};

    try {
        chartData = JSON.parse(dataElement.textContent || '{}');
    } catch (error) {
        return;
    }

    const css = getComputedStyle(document.documentElement);
    const color = (name, fallback) => (css.getPropertyValue(name).trim() || fallback);
    const palette = [
        color('--accent', '#26735b'),
        color('--edit-border', '#75a4df'),
        color('--warning-border', '#d8991f'),
        color('--export-border', '#4fa4bd'),
        color('--print-border', '#8f82d8'),
        color('--success-border', '#93cfa8'),
    ];
    const textColor = color('--text', '#202124');
    const mutedColor = color('--muted', '#58625d');
    const lineColor = color('--line', '#cdd8d0');

    window.Chart.defaults.color = mutedColor;
    window.Chart.defaults.font.family = 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';

    const hasLabels = (labels) => Array.isArray(labels) && labels.length > 0;

    const chartOptions = (legend = false) => ({
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: legend,
                labels: {
                    color: textColor,
                    boxWidth: 14,
                    boxHeight: 14,
                },
            },
            tooltip: {
                displayColors: false,
            },
        },
        scales: legend ? {} : {
            x: {
                ticks: {
                    color: mutedColor,
                },
                grid: {
                    color: lineColor,
                },
            },
            y: {
                beginAtZero: true,
                ticks: {
                    color: mutedColor,
                    precision: 0,
                },
                grid: {
                    color: lineColor,
                },
            },
        },
    });

    document.querySelectorAll('[data-statistics-chart]').forEach((canvas) => {
        if (!(canvas instanceof HTMLCanvasElement)) {
            return;
        }

        const key = canvas.dataset.statisticsChart || '';
        const chart = chartData[key];

        if (!chart || !hasLabels(chart.labels) || !Array.isArray(chart.values)) {
            const card = canvas.closest('.statistics-chart-card');

            if (card instanceof HTMLElement) {
                card.classList.add('is-empty');
            }

            return;
        }

        const isDoughnut = key === 'status' || key === 'warranty';
        const card = canvas.closest('.statistics-chart-card');

        if (card instanceof HTMLElement) {
            card.classList.remove('is-empty');
        }

        const dataset = {
            label: chart.label || '',
            data: chart.values,
            backgroundColor: isDoughnut
                ? chart.values.map((value, index) => palette[index % palette.length])
                : color('--accent', '#26735b'),
            borderColor: isDoughnut
                ? color('--panel', '#ffffff')
                : color('--accent-strong', '#1d5e49'),
            borderWidth: isDoughnut ? 2 : 1,
            borderRadius: isDoughnut ? 0 : 6,
        };

        new window.Chart(canvas, {
            type: isDoughnut ? 'doughnut' : 'bar',
            data: {
                labels: chart.labels,
                datasets: [dataset],
            },
            options: chartOptions(isDoughnut),
        });
    });
})();
