@extends('layouts.skydash-v')
@section('title', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Dashboard')
@section('heading', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification')

@push('styles')
<style>
    .japic-dash {
        width: 100%;
        max-width: 1520px;
        margin: 0 auto;
        padding-bottom: 2rem;
    }

    /* Executive Header */
    .japic-hero {
        background: linear-gradient(135deg, #ffffff 0%, #f8fbff 68%, #fffaf0 100%);
        border: 1.5px solid #cbd5e1;
        border-left: 4px solid #002858;
        border-radius: 16px;
        padding: 1.25rem 1.65rem;
        margin-bottom: 1.25rem;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .japic-hero-main {
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 0;
    }
    .japic-hero-icon {
        width: 48px;
        height: 48px;
        flex: 0 0 48px;
        border-radius: 12px;
        background: #eef4fc;
        border: 1.5px solid rgba(11, 77, 162, 0.2);
        color: #002858;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }
    .japic-hero-title {
        font-size: 1.32rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0 0 0.15rem;
        line-height: 1.2;
    }
    .japic-hero-sub {
        font-size: 0.84rem;
        color: #475569;
        margin: 0;
        font-weight: 500;
    }
    .japic-btn-primary {
        background: linear-gradient(135deg, #002858, #0b4da2);
        color: #ffffff !important;
        border: none;
        border-radius: 10px;
        padding: 0.52rem 1.15rem;
        font-size: 0.82rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        text-decoration: none !important;
        box-shadow: 0 4px 12px -4px rgba(0, 40, 88, 0.4);
        transition: all 0.16s ease;
    }
    .japic-btn-primary:hover {
        filter: brightness(1.07);
        transform: translateY(-1px);
    }
    .japic-year-filter {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .5rem;
        margin-bottom: 1rem;
        color: #002858;
        font-size: .82rem;
        font-weight: 700;
    }
    .japic-year-filter .form-select {
        width: auto;
        border-color: #cbd5e1;
        border-radius: 10px;
        color: #002858;
    }
    .japic-year-filter .japic-btn-primary { padding: .375rem .8rem; }
    .japic-year-filter :focus-visible {
        outline: 2px solid #0b4da2;
        outline-offset: 2px;
    }

    /* 4 KPI Cards */
    .japic-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    /* Panels */
    .japic-panel {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.06);
        overflow: hidden;
        height: 100%;
    }
    .japic-panel-head {
        padding: 0.95rem 1.3rem;
        background: #f8fafc;
        border-bottom: 1px solid #cbd5e1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .japic-panel-title {
        font-size: 0.95rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.01em;
    }
    .japic-panel-sub {
        font-size: 0.75rem;
        color: #64748b;
        margin: 0.1rem 0 0;
        font-weight: 500;
    }
    .japic-panel-body {
        padding: 1.2rem 1.3rem;
    }

    /* Charts */
    .japic-charts-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.25rem;
        margin-bottom: 1.25rem;
    }
    .japic-chart-box {
        position: relative;
        height: 278px;
        width: 100%;
    }
    .japic-chart-head {
        align-items: flex-start;
        gap: .5rem .75rem;
    }
    .japic-chart-head > div {
        flex: 1 1 10rem;
        min-width: 0;
        overflow-wrap: anywhere;
    }
    .japic-chart-head .japic-chart-link,
    .japic-chart-head .japic-chart-link:hover {
        background: #fff;
        border: 1px solid #0b4da2;
        border-radius: .5rem;
        color: #0b4da2;
        font-size: .8125rem;
        font-weight: 600;
        margin-inline-start: auto;
        padding: .3rem .65rem;
        text-align: center;
        white-space: nowrap;
    }
    .japic-chart-head .japic-chart-link:focus-visible {
        outline: 2px solid #0b4da2;
        outline-offset: 2px;
    }
    .japic-feed-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
        padding: 0.75rem 0.95rem;
        border-radius: 11px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        margin-bottom: 0.6rem;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }
    .japic-feed-item:last-child { margin-bottom: 0; }
    .japic-feed-item:hover {
        background: #ffffff;
        border-color: #0b4da2;
        box-shadow: 0 4px 12px -6px rgba(0, 40, 88, 0.16);
    }
    .japic-feed-ref {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-weight: 800;
        font-size: 0.84rem;
        color: #002858;
    }
    .japic-feed-sub {
        font-size: 0.74rem;
        color: #64748b;
        margin-top: 0.12rem;
    }
    .japic-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.2rem 0.58rem;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 750;
        white-space: nowrap;
    }
    .japic-pill-overdue { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .japic-pill-warn { background: #fffbeb; color: #b45309; border: 1px solid rgba(217, 130, 0, 0.28); }

    @media (max-width: 1199px) {
        .japic-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .japic-charts-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 575px) {
        .japic-kpi-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
@php
    $receivedTotal = (int) ($stats->total ?? 0);
    $requiringAction = (int) ($stats->requiring_action ?? 0);
    $overdueCount = (int) ($stats->overdue ?? 0);
    $completedCount = (int) ($stats->completed ?? 0);
    $cancelledCount = (int) ($stats->cancelled ?? 0);
@endphp
<div class="japic-dash">
    {{-- 1. Executive Header --}}
    <header class="japic-hero">
        <div class="japic-hero-main">
            <div class="japic-hero-icon">
                <i class="mdi mdi-certificate" aria-hidden="true"></i>
            </div>
            <div>
                <h1 class="japic-hero-title">Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification Dashboard</h1>
                <p class="japic-hero-sub">Certification caseload and stage progress</p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if ($cancelledCount > 0)
                <span class="badge border" style="background: #f1f5f9; color: #475569; font-weight: 700; font-size: 0.74rem; padding: 0.38rem 0.7rem; border-radius: 8px;">
                    Cancelled: {{ number_format($cancelledCount) }}
                </span>
            @endif
            <a class="japic-btn-primary" href="{{ route('japic.certifications.index') }}">
                <i class="mdi mdi-format-list-bulleted"></i>
                <span>Former Rebels for Certification</span>
            </a>
        </div>
    </header>

    <form method="get" action="{{ route('japic.dashboard') }}" class="japic-year-filter" aria-label="Dashboard reporting year">
        <label class="mb-0" for="japic-reporting-year">Reporting Year</label>
        <select class="form-select form-select-sm" id="japic-reporting-year" name="chart_year">
            @foreach ($reportingYears as $year)
                <option value="{{ $year }}" @selected($reportingYear === $year)>{{ $year }}</option>
            @endforeach
        </select>
        <button class="japic-btn-primary" type="submit">Apply</button>
    </form>

    {{-- 2. Four Summary Cards --}}
    <section class="japic-kpi-grid" data-allshield-summary-grid aria-label="Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee certification summary">
        <div class="japic-kpi-card" data-allshield-summary="blue">
            <div class="japic-kpi-top" data-summary-header>
                <span class="japic-kpi-ico" data-summary-icon aria-hidden="true"><i class="mdi mdi-inbox-arrow-down"></i></span>
            </div>
            <h2 class="japic-kpi-label" data-summary-label>Received for Certification</h2>
            <div class="japic-kpi-val" data-summary-value>{{ number_format($receivedTotal) }}</div>
            <p class="japic-kpi-meta" data-summary-note>{{ $reportingPeriod }}</p>
        </div>

        <div class="japic-kpi-card" data-allshield-summary="amber">
            <div class="japic-kpi-top" data-summary-header>
                <span class="japic-kpi-ico" data-summary-icon aria-hidden="true"><i class="mdi mdi-clipboard-alert-outline"></i></span>
            </div>
            <h2 class="japic-kpi-label" data-summary-label>Requiring Action</h2>
            <div class="japic-kpi-val" data-summary-value>{{ number_format($requiringAction) }}</div>
            <p class="japic-kpi-meta" data-summary-note>{{ $reportingPeriod }}</p>
        </div>

        <div class="japic-kpi-card" data-allshield-summary="red">
            <div class="japic-kpi-top" data-summary-header>
                <span class="japic-kpi-ico" data-summary-icon aria-hidden="true"><i class="mdi mdi-alert-circle-outline"></i></span>
            </div>
            <h2 class="japic-kpi-label" data-summary-label>Overdue</h2>
            <div class="japic-kpi-val" data-summary-value>{{ number_format($overdueCount) }}</div>
            <p class="japic-kpi-meta" data-summary-note>{{ $reportingPeriod }}</p>
        </div>

        <div class="japic-kpi-card" data-allshield-summary="green">
            <div class="japic-kpi-top" data-summary-header>
                <span class="japic-kpi-ico" data-summary-icon aria-hidden="true"><i class="mdi mdi-check-circle-outline"></i></span>
            </div>
            <h2 class="japic-kpi-label" data-summary-label>Completed Certifications</h2>
            <div class="japic-kpi-val" data-summary-value>{{ number_format($completedCount) }}</div>
            <p class="japic-kpi-meta" data-summary-note>{{ $reportingPeriod }}</p>
        </div>
    </section>

    {{-- 3. Analytics Charts --}}
    <section class="japic-charts-grid" aria-label="Certification analytics">
        {{-- Certification-Stage Distribution --}}
        <div class="japic-panel">
            <header class="japic-panel-head japic-chart-head">
                <div>
                    <h2 class="japic-panel-title" id="status-heading">Monthly Certification-Stage Distribution</h2>
                    <p class="japic-panel-sub" id="japic-stage-period">{{ $reportingPeriod }}</p>
                </div>
                <a href="{{ route('japic.certifications.index') }}" class="japic-chart-link"
                   aria-label="See More: Former Rebels for Certification">See More</a>
            </header>
            <div class="japic-panel-body">
                @if ($stageChartData['total'] === 0)
                    <div class="text-center py-5 text-muted" style="font-size: 0.85rem;">
                        No certification records available
                    </div>
                @else
                    <div class="japic-chart-box">
                        <canvas id="japicStageChart" role="img" aria-labelledby="status-heading" aria-describedby="japic-stage-period"></canvas>
                    </div>
                @endif
            </div>
        </div>

        {{-- Monthly Received vs Completed Trend --}}
        <div class="japic-panel">
            <header class="japic-panel-head japic-chart-head">
                <div>
                    <h2 class="japic-panel-title" id="trend-heading">Monthly Received vs. Completed Trend</h2>
                    <p class="japic-panel-sub" id="japic-trend-period">{{ $reportingPeriod }}</p>
                </div>
                <a href="{{ route('japic.certifications.index') }}" class="japic-chart-link"
                   aria-label="See More: Former Rebels for Certification">See More</a>
            </header>
            <div class="japic-panel-body">
                <div class="japic-chart-box">
                    <canvas id="japicTrendChart" role="img" aria-labelledby="trend-heading" aria-describedby="japic-trend-period"></canvas>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. Cases Requiring Attention --}}
    <section class="japic-panel" aria-labelledby="attention-heading">
        <div class="japic-panel-head">
            <div>
                <h2 class="japic-panel-title" id="attention-heading">Cases Requiring Attention ({{ $attentionCases->count() }})</h2>
                <p class="japic-panel-sub">Active cases due soon or overdue</p>
            </div>
        </div>
        <div class="japic-panel-body">
            @forelse ($attentionCases as $case)
                @php
                    $isOverdue = $case->due_at && $case->due_at->copy()->startOfDay()->lt(today());
                @endphp
                <a href="{{ route('japic.certifications.show', $case) }}" class="japic-feed-item">
                    <div>
                        <div class="japic-feed-ref">{{ $case->surfacedFormerRebel?->reference_number ?? 'Case #'.$case->id }}</div>
                        <div class="japic-feed-sub">
                            {{ $case->status->value }} &middot; Due {{ $case->due_at?->format('M d, Y') ?? '—' }}
                        </div>
                    </div>
                    <span class="japic-pill {{ $isOverdue ? 'japic-pill-overdue' : 'japic-pill-warn' }}">
                        {{ $isOverdue ? 'Overdue' : $case->deadline_label }}
                    </span>
                </a>
            @empty
                <div class="text-center py-4 text-muted" style="font-size: 0.83rem; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px;">
                    No active cases currently requiring attention.
                </div>
            @endforelse
        </div>
    </section>
</div>

<script type="application/json" id="japicStageChartData">@json($stageChartData)</script>
<script type="application/json" id="japicTrendChartData">@json($monthlyTrendData)</script>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    const stageCanvas = document.getElementById('japicStageChart');
    const stageDataEl = document.getElementById('japicStageChartData');
    const stage = stageCanvas && stageDataEl ? JSON.parse(stageDataEl.textContent) : null;
    if (stage?.total > 0 && stageCanvas.dataset.chartInitialized !== 'true') {
        const stageColors = {
            Pending: '#64748b',
            Drafting: '#1a6fc4',
            'For Signing': '#d98200',
            'Awaiting Final Upload': '#0b4da2',
            Completed: '#059669',
        };
        new Chart(stageCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: stage.labels,
                datasets: Object.entries(stage.series).map(([label, counts]) => ({
                    label,
                    data: counts,
                    backgroundColor: stageColors[label],
                    maxBarThickness: 22,
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { position: 'top', labels: { boxWidth: 12, fontSize: 11, padding: 8 } },
                tooltips: {
                    backgroundColor: '#0f172a',
                    xPadding: 10,
                    yPadding: 8,
                    cornerRadius: 8,
                    callbacks: {
                        title: function () { return ''; },
                        label: function (item, data) {
                            const dataset = data.datasets[item.datasetIndex];
                            const count = dataset.data[item.index];
                            return stage.monthLabels[item.index] + ' — ' + dataset.label + ': ' + count + (count === 1 ? ' case' : ' cases');
                        },
                    },
                },
                scales: {
                    xAxes: [{
                        stacked: true,
                        scaleLabel: { display: true, labelString: 'Month', fontColor: '#475569', fontSize: 11 },
                        ticks: { fontColor: '#475569', fontSize: 11, maxRotation: 0 },
                        gridLines: { display: false },
                    }],
                    yAxes: [{
                        stacked: true,
                        scaleLabel: { display: true, labelString: 'Number of Certification Cases', fontColor: '#475569', fontSize: 11 },
                        ticks: { beginAtZero: true, precision: 0, fontColor: '#475569', fontSize: 11 },
                        gridLines: { color: 'rgba(203, 213, 225, 0.5)', zeroLineColor: '#cbd5e1' },
                    }],
                },
            },
        });
        stageCanvas.dataset.chartInitialized = 'true';
    }

    const trendCanvas = document.getElementById('japicTrendChart');
    const trendDataEl = document.getElementById('japicTrendChartData');
    if (trendCanvas && trendDataEl && trendCanvas.dataset.chartInitialized !== 'true') {
        const trend = JSON.parse(trendDataEl.textContent || '{}');
        trendCanvas.dataset.chartInitialized = 'true';

        new Chart(trendCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: trend.labels || [],
                datasets: [
                    {
                        type: 'bar',
                        label: 'Cases received for certification',
                        data: trend.received || [],
                        backgroundColor: 'rgba(11, 77, 162, 0.78)',
                        hoverBackgroundColor: '#002858',
                        maxBarThickness: 22,
                    },
                    {
                        type: 'line',
                        label: 'Certifications completed',
                        data: trend.completed || [],
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.12)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        pointBackgroundColor: '#059669',
                        fill: false,
                        lineTension: 0.25,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    position: 'top',
                    labels: { fontColor: '#334155', fontSize: 11, fontStyle: 'bold', usePointStyle: true },
                },
                tooltips: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: '#0f172a',
                    xPadding: 10,
                    yPadding: 8,
                    cornerRadius: 8,
                },
                scales: {
                    xAxes: [{
                        scaleLabel: { display: true, labelString: 'Month', fontColor: '#475569', fontSize: 11 },
                        ticks: { fontColor: '#475569', fontSize: 11 },
                        gridLines: { display: false },
                    }],
                    yAxes: [{
                        scaleLabel: { display: true, labelString: 'Number of Certification Cases', fontColor: '#475569', fontSize: 11 },
                        ticks: { beginAtZero: true, precision: 0, fontColor: '#475569', fontSize: 11 },
                        gridLines: { color: 'rgba(203, 213, 225, 0.5)', zeroLineColor: '#cbd5e1' },
                    }],
                },
            },
        });
    }
});
</script>
@endpush
