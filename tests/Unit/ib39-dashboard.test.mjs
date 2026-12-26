import assert from 'node:assert/strict';
import test from 'node:test';
import { Chart } from 'chart.js';
import { initIb39Dashboard } from '../../resources/js/ib39.js';

function chartCanvas(key) {
    const canvas = { dataset: { ib39Chart: key }, width: 640, height: 200 };
    const context = new Proxy({
        canvas,
        measureText: text => ({ width: String(text).length * 8 }),
        getLineDash: () => [],
    }, {
        get: (target, property) => target[property] ?? (() => {}),
    });
    canvas.getContext = () => context;

    return canvas;
}

test('CDR renders stacked monthly history and FEA retains its horizontal status snapshot', () => {
    const cdr = chartCanvas('cdr');
    const fea = chartCanvas('fea');
    const canvases = [cdr, fea];
    const payload = {
        cdr: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr'],
            monthLabels: ['January 2026', 'February 2026', 'March 2026', 'April 2026'],
            series: { Pending: [1, 1, 0, null], Ongoing: [0, 1, 0, null], Completed: [0, 0, 2, null] },
            period: 'As of 2026',
        },
        fea: {
            labels: ['Pending', 'Ready for Processing', 'Processing', 'For Compliance', 'Completed', 'Not Applicable'],
            counts: [1, 0, 4, 0, 0, 0],
            period: 'As of 2026',
        },
    };
    globalThis.document = {
        getElementById: () => ({ textContent: JSON.stringify(payload) }),
        querySelectorAll: () => canvases,
    };

    try {
        initIb39Dashboard();
        const cdrChart = Chart.getChart(cdr);
        const feaChart = Chart.getChart(fea);
        initIb39Dashboard();
        assert.equal(Chart.getChart(cdr), cdrChart);
        assert.equal(Chart.getChart(fea), feaChart);
        assert.equal(Object.keys(Chart.instances).length, 2);

        assert.equal(cdrChart.config.type, 'bar');
        assert.equal(cdrChart.options.indexAxis, 'x');
        assert.equal(cdrChart.options.responsive, true);
        assert.equal(cdrChart.options.maintainAspectRatio, false);
        assert.equal(cdrChart.options.scales.x.stacked, true);
        assert.equal(cdrChart.options.scales.y.stacked, true);
        assert.equal(cdrChart.options.scales.y.beginAtZero, true);
        assert.equal(cdrChart.options.scales.y.ticks.precision, 0);
        assert.equal(cdrChart.options.scales.x.title.text, 'Month');
        assert.equal(cdrChart.options.scales.y.title.text, 'Number of Custodial Debriefing Reports');
        assert.equal(cdrChart.options.plugins.legend.display, true);
        assert.deepEqual(cdrChart.data.labels, payload.cdr.labels);
        assert.deepEqual(cdrChart.data.datasets.map(dataset => dataset.label), Object.keys(payload.cdr.series));
        assert.deepEqual(cdrChart.data.datasets.map(dataset => [...dataset.data]), Object.values(payload.cdr.series));
        assert.deepEqual(cdrChart.data.datasets.map(dataset => dataset.backgroundColor), ['#F59E0B', '#0B4DA2', '#059669']);
        assert.deepEqual(cdrChart.data.datasets.map(dataset => dataset.borderColor), ['#B45309', '#002858', '#047857']);

        assert.equal(feaChart.config.type, 'bar');
        assert.equal(feaChart.options.indexAxis, 'y');
        assert.equal(feaChart.options.responsive, true);
        assert.equal(feaChart.options.maintainAspectRatio, false);
        assert.equal(feaChart.options.scales.x.beginAtZero, true);
        assert.equal(feaChart.options.scales.x.ticks.precision, 0);
        assert.equal(feaChart.options.scales.x.title.text, 'Number of Cases');
        assert.equal(feaChart.options.scales.y.title.text, 'Processing Status');
        assert.equal(feaChart.options.plugins.legend.display, false);
        assert.equal(feaChart.data.datasets.length, 1);
        assert.deepEqual(feaChart.data.labels, payload.fea.labels);
        assert.deepEqual([...feaChart.data.datasets[0].data], payload.fea.counts);
        assert.deepEqual(feaChart.data.datasets[0].backgroundColor, ['#F59E0B', '#57C7D4', '#3B82F6', '#EF4444', '#059669', '#94A3B8']);
        assert.deepEqual(feaChart.data.datasets[0].borderColor, ['#B45309', '#0369A1', '#1D4ED8', '#B91C1C', '#047857', '#64748B']);

        const cdrTooltip = cdrChart.options.plugins.tooltip.callbacks;
        const feaTooltip = feaChart.options.plugins.tooltip.callbacks;
        assert.equal(cdrTooltip.title(), '');
        assert.equal(cdrTooltip.label({ dataIndex: 0, dataset: cdrChart.data.datasets[0], raw: 1 }), 'January 2026 — Pending: 1 report');
        assert.equal(cdrTooltip.label({ dataIndex: 2, dataset: cdrChart.data.datasets[2], raw: 2 }), 'March 2026 — Completed: 2 reports');
        assert.equal(feaTooltip.title([{ label: 'Processing', chart: feaChart }]), 'Processing');
        assert.deepEqual(feaTooltip.label({ dataIndex: 2 }), ['As of 2026', '4 Cases']);
        assert.deepEqual(feaTooltip.label({ dataIndex: 0 }), ['As of 2026', '1 Case']);
    } finally {
        for (const canvas of canvases) Chart.getChart(canvas)?.destroy();
        delete globalThis.document;
    }
});

test('the dashboard initializes all four charts safely for an empty reporting year', () => {
    const payload = {
        registrations: { labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] },
        cdr: { labels: ['Jan', 'Feb'], monthLabels: ['January 2026', 'February 2026'], series: { Pending: [0, null], Ongoing: [0, null], Completed: [0, null] } },
        fea: { labels: ['Pending', 'Ready for Processing', 'Processing', 'For Compliance', 'Completed', 'Not Applicable'] },
        geography: {
            labels: ['Konsolidado', 'Rekonsilido', 'Expansion', 'Recovery'],
            colors: ['red', 'orange', 'yellow', 'green'],
            ranges: ['20+', '15–19', '10–14', '0–9'],
        },
    };
    for (const data of Object.values(payload)) {
        if (!data.series) {
            data.counts = data.labels.map(() => 0);
            data.percentages = data.counts;
        }
        data.period = 'As of 2026';
    }
    const canvases = Object.keys(payload).map(chartCanvas);
    globalThis.document = {
        getElementById: () => ({ textContent: JSON.stringify(payload) }),
        querySelectorAll: () => canvases,
    };

    try {
        initIb39Dashboard();
        const charts = canvases.map(canvas => Chart.getChart(canvas));
        initIb39Dashboard();
        assert.deepEqual(canvases.map(canvas => Chart.getChart(canvas)), charts);
        assert.equal(Object.keys(Chart.instances).length, 4);
        for (const chart of charts) {
            const data = payload[chart.canvas.dataset.ib39Chart];
            const expected = data.series ? Object.values(data.series) : [data.counts];
            assert.deepEqual(chart.data.datasets.map(dataset => [...dataset.data]), expected);
        }
        const trend = charts[0];
        assert.equal(trend.config.type, 'line');
        assert.equal(trend.options.scales.x.title.text, 'Month');
        assert.equal(trend.options.scales.y.title.text, 'Number of Former Rebels');
        assert.equal(trend.options.plugins.tooltip.callbacks.label({ dataIndex: 11 }), '0 registration(s)');
        assert.equal(charts[3].options.plugins.tooltip.callbacks.label({ dataIndex: 0 })[1], '0 barangay(s) (0%)');
    } finally {
        for (const canvas of canvases) Chart.getChart(canvas)?.destroy();
        delete globalThis.document;
    }
});
