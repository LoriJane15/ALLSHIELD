import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const pending = { fill: '#F59E0B', border: '#B45309' };
const completed = { fill: '#059669', border: '#047857' };
const statusColors = {
    cdr: {
        Pending: pending,
        Ongoing: { fill: '#0B4DA2', border: '#002858' },
        Completed: completed,
    },
    fea: {
        Pending: pending,
        'Ready for Processing': { fill: '#57C7D4', border: '#0369A1' },
        Processing: { fill: '#3B82F6', border: '#1D4ED8' },
        'For Compliance': { fill: '#EF4444', border: '#B91C1C' },
        Completed: completed,
        'Not Applicable': { fill: '#94A3B8', border: '#64748B' },
    },
};

export function initIb39Dashboard() {
    const payload = document.getElementById('ib39ChartData');
    if (!payload) return;

    const charts = JSON.parse(payload.textContent);
    const integerTicks = { precision: 0, maxTicksLimit: 6 };

    for (const canvas of document.querySelectorAll('[data-ib39-chart]')) {
        const key = canvas.dataset.ib39Chart;
        const data = charts[key];
        if (!data?.labels?.length || Chart.getChart(canvas)) continue;

        const trend = key === 'registrations';
        const geography = key === 'geography';
        const palette = statusColors[key];
        const coloredBars = geography || Boolean(palette);
        const fill = geography ? data.colors : palette && data.labels.map(label => palette[label]?.fill);
        const border = geography ? data.colors : palette && data.labels.map(label => palette[label]?.border);
        const valueScale = { beginAtZero: true, suggestedMax: 1, ticks: integerTicks };
        const labelScale = {
            grid: { display: false },
            ticks: { autoSkip: trend, maxRotation: 0 },
        };

        new Chart(canvas, {
            type: trend ? 'line' : 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    data: data.counts,
                    backgroundColor: coloredBars ? fill : '#0b4da2',
                    borderColor: coloredBars ? border : '#0b4da2',
                    ...(coloredBars && { borderWidth: 1, hoverBackgroundColor: fill, hoverBorderColor: border }),
                    borderRadius: 4,
                    maxBarThickness: geography ? 24 : 38,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    tension: 0,
                }],
            },
            options: {
                indexAxis: trend ? 'x' : 'y',
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', axis: trend ? 'x' : 'y', intersect: false },
                scales: { x: trend ? labelScale : valueScale, y: trend ? valueScale : labelScale },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        displayColors: coloredBars,
                        callbacks: {
                            label({ dataIndex }) {
                                const count = data.counts[dataIndex];
                                if (geography) {
                                    return [data.ranges[dataIndex], `${count} barangay(s) (${data.percentages[dataIndex]}%)`].filter(Boolean);
                                }
                                return trend ? `${count} registration(s)` : `${count} case(s) (${data.percentages[dataIndex]}%)`;
                            },
                        },
                    },
                },
            },
        });
    }
}
