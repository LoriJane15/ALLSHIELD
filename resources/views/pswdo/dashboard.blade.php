@extends('layouts.skydash-v')
@section('title', 'Provincial Social Welfare and Development Office Dashboard')
@section('heading', 'Provincial Social Welfare and Development Office Enrollment')

@push('styles')
<style>
    .pswdo-dash {
        width: 100%;
        max-width: none;
        margin: 0;
        padding-bottom: 2rem;
    }

    .pswdo-hero {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 55%, #fff8eb 100%);
        border: 1.5px solid #cbd5e1;
        border-left: 4px solid #002858;
        border-radius: 16px;
        padding: 1.35rem 1.65rem;
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        box-shadow: 0 2px 10px rgba(0, 40, 88, 0.05);
    }

    .pswdo-hero-left {
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .pswdo-hero-icon {
        width: 48px;
        height: 48px;
        border-radius: 13px;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.22);
        color: #002858;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        flex-shrink: 0;
    }

    .pswdo-hero-eyebrow {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #d98200;
        margin-bottom: 0.15rem;
    }

    .pswdo-hero-title {
        font-size: 1.38rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        letter-spacing: -0.02em;
    }

    .pswdo-hero-sub {
        font-size: 0.84rem;
        color: #475569;
        margin: 0.2rem 0 0;
    }

    .pswdo-hero-actions {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
    }

    .pswdo-cta-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #002858;
        color: #ffffff;
        border: 1.5px solid #002858;
        border-radius: 10px;
        padding: 0.55rem 1.15rem;
        font-size: 0.84rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .pswdo-cta-btn:hover {
        background: #0b4da2;
        border-color: #0b4da2;
        color: #ffffff;
        text-decoration: none;
    }

    .pswdo-year-filter {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem .75rem;
        margin-bottom: 1.25rem;
        color: #334155;
        font-size: .8125rem;
        font-weight: 700;
    }

    .pswdo-year-filter .form-select {
        width: auto;
        min-width: 6rem;
        border-color: #cbd5e1;
        border-radius: .5rem;
    }

    .pswdo-year-filter .pswdo-cta-btn { padding: .375rem .8rem; }
    .pswdo-dash :is(a, button, select):focus-visible {
        outline: 2px solid #0b4da2;
        outline-offset: 2px;
    }

    .pswdo-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1.1rem;
        margin-bottom: 1.25rem;
    }

    .pswdo-charts-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.25rem;
        margin-bottom: 1.25rem;
    }

    .pswdo-panel {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        min-width: 0;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
    }

    .pswdo-panel-header {
        padding: 1rem 1.3rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-bottom: 1px solid #e2e8f0;
        border-radius: 14px 14px 0 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.65rem;
    }

    .pswdo-panel-title {
        font-size: 0.96rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.45rem;
        overflow-wrap: anywhere;
    }

    .pswdo-panel-title i {
        color: #0b4da2;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .pswdo-panel-sub {
        font-size: 0.78rem;
        color: #64748b;
        margin: 0.15rem 0 0;
    }

    .pswdo-panel-body {
        padding: 1.15rem 1.3rem;
        flex: 1;
    }

    .pswdo-chart-header {
        align-items: flex-start;
        gap: .5rem .75rem;
    }

    .pswdo-chart-header > div {
        flex: 1 1 10rem;
        min-width: 0;
    }

    .pswdo-chart-header .pswdo-chart-link,
    .pswdo-chart-header .pswdo-chart-link:hover {
        margin-inline-start: auto;
        padding: .3rem .65rem;
        border: 1px solid #0b4da2;
        border-radius: .5rem;
        background: #fff;
        color: #0b4da2;
        font-size: .8125rem;
        font-weight: 600;
        text-align: center;
        white-space: nowrap;
    }

    .pswdo-chart-box {
        position: relative;
        min-width: 0;
        width: 100%;
        height: clamp(18rem, 25vw, 21rem);
    }

    .pswdo-attention-item {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
        padding: 0.85rem 1.2rem;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.15s ease;
    }

    .pswdo-attention-item:last-child { border-bottom: none; }
    .pswdo-attention-item:hover { background: #f8fafc; }

    .pswdo-attention-details {
        flex: 1 1 12rem;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .pswdo-att-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
        border-radius: 999px;
        padding: 0.18rem 0.55rem;
        font-size: 0.72rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .pswdo-review-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #eef4fc;
        color: #002858;
        border: 1.5px solid rgba(11, 77, 162, 0.24);
        border-radius: 8px;
        padding: 0.38rem 0.8rem;
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .pswdo-review-btn:hover {
        background: #002858;
        border-color: #002858;
        color: #ffffff;
        text-decoration: none;
    }

    @media (max-width: 1100px) {
        .pswdo-charts-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767px) {
        .pswdo-kpi-grid {
            grid-template-columns: 1fr;
        }
        .pswdo-hero, .pswdo-panel-header, .pswdo-panel-body, .pswdo-attention-item {
            padding-inline: .75rem;
        }
    }
</style>
@endpush

@section('content')
<div class="pswdo-dash">
    {{-- Executive Page Header --}}
    <div class="pswdo-hero">
        <div class="pswdo-hero-left">
            <div class="pswdo-hero-icon">
                <i class="mdi mdi-clipboard-account-outline"></i>
            </div>
            <div>
                <div class="pswdo-hero-eyebrow">Provincial Social Welfare and Development Office Enrollment Overview</div>
                <h1 class="pswdo-hero-title">Enrollment Dashboard</h1>
                <p class="pswdo-hero-sub">Eligible Former Rebel enrollment progress, required document completion, and monthly trend.</p>
            </div>
        </div>
        <div class="pswdo-hero-actions">
            <a class="pswdo-cta-btn" href="{{ route('pswdo.enrollments.index') }}">
                <i class="mdi mdi-clipboard-text-outline"></i>
                <span>Former Rebels for Enrollment</span>
            </a>
        </div>
    </div>

    <form method="get" action="{{ route('pswdo.dashboard') }}" class="pswdo-year-filter" aria-label="Dashboard reporting year">
        <label class="mb-0" for="pswdo-reporting-year">Reporting Year</label>
        <select class="form-select form-select-sm" id="pswdo-reporting-year" name="chart_year">
            @foreach ($reportingYears as $year)
                <option value="{{ $year }}" @selected($reportingYear === $year)>{{ $year }}</option>
            @endforeach
        </select>
        <button class="pswdo-cta-btn" type="submit">Apply</button>
    </form>

    {{-- 3 Summary Cards --}}
    <div class="pswdo-kpi-grid" data-allshield-summary-grid>
        <div class="pswdo-kpi-card" data-allshield-summary="blue">
            <div class="pswdo-kpi-top" data-summary-header>
                <div class="pswdo-kpi-icon" data-summary-icon aria-hidden="true">
                    <i class="mdi mdi-account-multiple-check"></i>
                </div>
                <span class="badge" data-summary-badge="blue">
                    Eligible Pool
                </span>
            </div>
            <div class="pswdo-kpi-title" data-summary-label>Received for Enrollment</div>
            <div class="pswdo-kpi-value" data-summary-value>{{ number_format($received) }}</div>
            <p data-summary-note>{{ $reportingPeriod }}</p>
        </div>

        <div class="pswdo-kpi-card" data-allshield-summary="amber">
            <div class="pswdo-kpi-top" data-summary-header>
                <div class="pswdo-kpi-icon" data-summary-icon aria-hidden="true">
                    <i class="mdi mdi-clock-alert-outline"></i>
                </div>
                <span class="badge" data-summary-badge="amber">
                    Action Needed
                </span>
            </div>
            <div class="pswdo-kpi-title" data-summary-label>Requiring Completion</div>
            <div class="pswdo-kpi-value" data-summary-value>{{ number_format($requiringCompletion) }}</div>
            <p data-summary-note>{{ $reportingPeriod }}</p>
        </div>

        <div class="pswdo-kpi-card" data-allshield-summary="green">
            <div class="pswdo-kpi-top" data-summary-header>
                <div class="pswdo-kpi-icon" data-summary-icon aria-hidden="true">
                    <i class="mdi mdi-checkbox-marked-circle-outline"></i>
                </div>
            </div>
            <div class="pswdo-kpi-title" data-summary-label>Completed Enrollments</div>
            <div class="pswdo-kpi-value" data-summary-value>{{ number_format($completed) }}</div>
            <p data-summary-note>{{ $reportingPeriod }}</p>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="pswdo-charts-grid">
        {{-- Required-document completion --}}
        <section class="pswdo-panel" aria-labelledby="doc-completion-heading">
            <header class="pswdo-panel-header pswdo-chart-header">
                <div>
                    <h2 id="doc-completion-heading" class="pswdo-panel-title">
                        <i class="mdi mdi-chart-bar" aria-hidden="true"></i>
                        <span>Required-Document Completion</span>
                    </h2>
                    <p class="pswdo-panel-sub" id="doc-completion-period">{{ $reportingPeriod }}</p>
                </div>
                <a class="pswdo-chart-link" href="{{ route('pswdo.enrollments.index') }}"
                   aria-label="See More: Former Rebels for Enrollment">See More</a>
            </header>
            <div class="pswdo-panel-body">
                <div class="pswdo-chart-box">
                    <canvas id="pswdoDocCompletionChart" aria-labelledby="doc-completion-heading" aria-describedby="doc-completion-period doc-completion-values" role="img"></canvas>
                </div>
                <ul class="visually-hidden" id="doc-completion-values">
                    @foreach($documentCompletion as $doc)
                        <li>{{ $doc['label'] }}: {{ $doc['completed'] }} of {{ $doc['expected'] }} ({{ $doc['percentage'] }}%)</li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Monthly received-versus-completed trend --}}
        <section class="pswdo-panel" aria-labelledby="monthly-trend-heading">
            <header class="pswdo-panel-header pswdo-chart-header">
                <div>
                    <h2 id="monthly-trend-heading" class="pswdo-panel-title">
                        <i class="mdi mdi-chart-line" aria-hidden="true"></i>
                        <span>Monthly Received vs. Completed Trend</span>
                    </h2>
                    <p class="pswdo-panel-sub" id="monthly-trend-period">{{ $reportingPeriod }}</p>
                </div>
                <a class="pswdo-chart-link" href="{{ route('pswdo.enrollments.index') }}"
                   aria-label="See More: Former Rebels for Enrollment">See More</a>
            </header>
            <div class="pswdo-panel-body">
                <div class="pswdo-chart-box">
                    <canvas id="pswdoMonthlyTrendChart" aria-labelledby="monthly-trend-heading" aria-describedby="monthly-trend-period" role="img"></canvas>
                </div>
            </div>
        </section>
    </div>

    <section class="pswdo-panel" aria-labelledby="pswdo-attention-heading">
        <header class="pswdo-panel-header">
            <div>
                <h2 id="pswdo-attention-heading" class="pswdo-panel-title">
                    <i class="mdi mdi-alert-circle-outline" aria-hidden="true"></i>
                    <span>Cases Requiring Attention</span>
                </h2>
                <p class="pswdo-panel-sub">Current enrollments missing required documents</p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="pswdo-att-badge">{{ $attentionCases->count() }} {{ $attentionCases->count() === 1 ? 'case' : 'cases' }}</span>
                <a href="{{ route('pswdo.enrollments.index', ['status' => 'pending']) }}" class="pswdo-review-btn">
                    <span>Pending Caseload</span>
                    <i class="mdi mdi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </header>
        @forelse ($attentionCases as $enrollment)
            @php($fr = $enrollment->surfacedFormerRebel)
            <div class="pswdo-attention-item">
                <div class="pswdo-attention-details">
                    <div class="font-weight-bold">{{ $fr->reference_number }}</div>
                    <div class="small text-muted">
                        <i class="mdi mdi-map-marker-outline" aria-hidden="true"></i>
                        {{ $fr->barangay?->name ? $fr->barangay->name.', ' : '' }}{{ $fr->municipality?->name ?? 'Unassigned' }}
                    </div>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="pswdo-att-badge">{{ $enrollment->completedDocumentCount() }} / {{ $requiredDocuments }} documents</span>
                    <a href="{{ route('pswdo.enrollments.workspace', $enrollment) }}" class="pswdo-review-btn"
                       aria-label="Review enrollment {{ $fr->reference_number }}">
                        <span>Review</span>
                        <i class="mdi mdi-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        @empty
            <p class="p-4 mb-0 text-center text-muted small">
                @if ($hasEligibleEnrollments)
                    Every eligible enrollment currently has all its required documents.
                @else
                    No surfaced Former Rebel currently has an eligible enrollment available.
                @endif
            </p>
        @endforelse
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    const docData = @json($documentCompletion);
    const trendData = @json($monthlyTrend);

    const docCanvas = document.getElementById('pswdoDocCompletionChart');
    if (docCanvas && docCanvas.dataset.chartInitialized !== 'true') {
        new Chart(docCanvas.getContext('2d'), {
            type: 'horizontalBar',
            data: {
                labels: docData.map(function (document) {
                    return document.label.match(/.{1,20}(?:\s|$)|\S+/g).map(function (line) { return line.trim(); });
                }),
                datasets: [{
                    label: 'Completion (%)',
                    data: docData.map(function (d) { return d.percentage; }),
                    backgroundColor: ['#002858', '#0b4da2', '#1a6fc4', '#059669'],
                    borderRadius: 6,
                    barThickness: 22
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                tooltips: {
                    callbacks: {
                        title: function (items) {
                            return docData[items[0].index].label;
                        },
                        label: function (tooltipItem) {
                            const item = docData[tooltipItem.index];
                            if (!item.expected) return 'No eligible enrollments';
                            return item.completed + ' of ' + item.expected + ' enrollments (' + item.percentage + '%)';
                        }
                    }
                },
                scales: {
                    xAxes: [{
                        scaleLabel: { display: true, labelString: 'Enrollments (%)', fontColor: '#475569', fontSize: 11 },
                        ticks: {
                            beginAtZero: true,
                            max: 100,
                            stepSize: 25,
                            callback: function (v) { return v + '%'; },
                            fontColor: '#64748b'
                        },
                        gridLines: { color: '#f1f5f9' }
                    }],
                    yAxes: [{
                        scaleLabel: { display: true, labelString: 'Required Document', fontColor: '#475569', fontSize: 11 },
                        ticks: { fontColor: '#0f172a', fontStyle: 'bold', autoSkip: false },
                        gridLines: { display: false }
                    }]
                }
            }
        });
        docCanvas.dataset.chartInitialized = 'true';
    }

    const trendCanvas = document.getElementById('pswdoMonthlyTrendChart');
    if (trendCanvas && trendCanvas.dataset.chartInitialized !== 'true') {
        new Chart(trendCanvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: trendData.labels,
                datasets: [
                    {
                        label: 'Received for Enrollment',
                        data: trendData.received,
                        borderColor: '#0b4da2',
                        backgroundColor: 'rgba(11, 77, 162, 0.10)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        pointBackgroundColor: '#0b4da2',
                        fill: true,
                        lineTension: 0.28
                    },
                    {
                        label: 'Completed Enrollments',
                        data: trendData.completed,
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.08)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        pointBackgroundColor: '#059669',
                        fill: true,
                        lineTension: 0.28
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, fontColor: '#334155', padding: 14 }
                },
                spanGaps: false,
                tooltips: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        title: function (items) { return trendData.monthLabels[items[0].index]; }
                    }
                },
                scales: {
                    xAxes: [{
                        scaleLabel: { display: true, labelString: 'Month', fontColor: '#475569', fontSize: 11 },
                        ticks: { fontColor: '#64748b', maxRotation: 40, minRotation: 0 },
                        gridLines: { display: false }
                    }],
                    yAxes: [{
                        scaleLabel: { display: true, labelString: 'Number of Enrollments', fontColor: '#475569', fontSize: 11 },
                        ticks: { beginAtZero: true, precision: 0, fontColor: '#64748b' },
                        gridLines: { color: '#f1f5f9' }
                    }]
                }
            }
        });
        trendCanvas.dataset.chartInitialized = 'true';
    }
});
</script>
@endpush
