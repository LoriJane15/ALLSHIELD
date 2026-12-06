@extends('layouts.skydash-v')
@section('title', 'JAPIC Dashboard')
@section('heading', 'JAPIC Certification')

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

    /* 4 KPI Cards */
    .japic-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    .japic-kpi-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        padding: 1.15rem 1.25rem;
        box-shadow: 0 4px 14px -6px rgba(15, 23, 42, 0.06);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }
    .japic-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px -6px rgba(0, 40, 88, 0.12);
    }
    .japic-kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3.5px;
    }
    .japic-kpi-navy::before { background: linear-gradient(90deg, #002858, #0b4da2); }
    .japic-kpi-amber::before { background: #d98200; }
    .japic-kpi-red::before { background: #dc2626; }
    .japic-kpi-emerald::before { background: #059669; }
    .japic-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.55rem;
    }
    .japic-kpi-label {
        font-size: 0.74rem;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0;
    }
    .japic-kpi-ico {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .japic-kpi-navy .japic-kpi-ico { background: #eef4fc; color: #002858; }
    .japic-kpi-amber .japic-kpi-ico { background: #fffbeb; color: #b45309; }
    .japic-kpi-red .japic-kpi-ico { background: #fef2f2; color: #dc2626; }
    .japic-kpi-emerald .japic-kpi-ico { background: #ecfdf5; color: #059669; }
    .japic-kpi-val {
        font-size: 2rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.05;
        letter-spacing: -0.02em;
        margin-bottom: 0.25rem;
    }
    .japic-kpi-meta {
        font-size: 0.76rem;
        color: #64748b;
        font-weight: 500;
        margin: 0;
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
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr);
        gap: 1.25rem;
        margin-bottom: 1.25rem;
    }
    .japic-chart-box {
        position: relative;
        height: 240px;
        width: 100%;
    }
    .japic-stage-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        margin-top: 0.9rem;
        padding-top: 0.85rem;
        border-top: 1px solid #f1f5f9;
    }
    .japic-stage-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.26rem 0.65rem;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        font-size: 0.74rem;
        font-weight: 700;
        color: #334155;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }
    .japic-stage-pill:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
    }
    .japic-stage-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    /* Notifications & Attention Split */
    .japic-notif-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
        gap: 1.25rem;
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
    .japic-pill-active { background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.22); }
    .japic-pill-warn { background: #fffbeb; color: #b45309; border: 1px solid rgba(217, 130, 0, 0.28); }
    .japic-pill-unread { background: #0b4da2; color: #ffffff; }

    @media (max-width: 1199px) {
        .japic-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .japic-charts-grid, .japic-notif-grid { grid-template-columns: 1fr; }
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
    $completedThisMonth = (int) ($stats->completed_this_month ?? 0);
    $cancelledCount = (int) ($stats->cancelled ?? 0);
    $stageColors = ['#64748b', '#1a6fc4', '#d98200', '#0b4da2', '#059669'];
@endphp
<div class="japic-dash">
    {{-- 1. Executive Header --}}
    <header class="japic-hero">
        <div class="japic-hero-main">
            <div class="japic-hero-icon">
                <i class="mdi mdi-certificate" aria-hidden="true"></i>
            </div>
            <div>
                <h1 class="japic-hero-title">JAPIC Certification Dashboard</h1>
                <p class="japic-hero-sub">Certification caseload, stage progress, and intake notifications</p>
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
                <span>FRs for Certification</span>
            </a>
        </div>
    </header>

    {{-- 2. Four Summary Cards --}}
    <section class="japic-kpi-grid" aria-label="JAPIC certification summary">
        <div class="japic-kpi-card japic-kpi-navy">
            <div class="japic-kpi-top">
                <h2 class="japic-kpi-label">Received for Certification</h2>
                <span class="japic-kpi-ico"><i class="mdi mdi-inbox-arrow-down" aria-hidden="true"></i></span>
            </div>
            <div class="japic-kpi-val">{{ number_format($receivedTotal) }}</div>
            <p class="japic-kpi-meta">Eligible cases from completed CDR</p>
        </div>

        <div class="japic-kpi-card japic-kpi-amber">
            <div class="japic-kpi-top">
                <h2 class="japic-kpi-label">Requiring Action</h2>
                <span class="japic-kpi-ico"><i class="mdi mdi-clipboard-alert-outline" aria-hidden="true"></i></span>
            </div>
            <div class="japic-kpi-val">{{ number_format($requiringAction) }}</div>
            <p class="japic-kpi-meta">Certifications not yet completed</p>
        </div>

        <div class="japic-kpi-card japic-kpi-red">
            <div class="japic-kpi-top">
                <h2 class="japic-kpi-label">Overdue</h2>
                <span class="japic-kpi-ico"><i class="mdi mdi-alert-circle-outline" aria-hidden="true"></i></span>
            </div>
            <div class="japic-kpi-val">{{ number_format($overdueCount) }}</div>
            <p class="japic-kpi-meta">Exceeding certification due date</p>
        </div>

        <div class="japic-kpi-card japic-kpi-emerald">
            <div class="japic-kpi-top">
                <h2 class="japic-kpi-label">Completed This Month</h2>
                <span class="japic-kpi-ico"><i class="mdi mdi-check-circle-outline" aria-hidden="true"></i></span>
            </div>
            <div class="japic-kpi-val">{{ number_format($completedThisMonth) }}</div>
            <p class="japic-kpi-meta">Final certifications in {{ now()->format('F Y') }}</p>
        </div>
    </section>

    {{-- 3. Analytics Charts --}}
    <section class="japic-charts-grid" aria-label="Certification analytics">
        {{-- Certification-Stage Distribution --}}
        <div class="japic-panel">
            <div class="japic-panel-head">
                <div>
                    <h2 class="japic-panel-title" id="status-heading">Certification-Stage Distribution</h2>
                    <p class="japic-panel-sub">Cases by current certification stage</p>
                </div>
            </div>
            <div class="japic-panel-body">
                @if ($receivedTotal === 0)
                    <div class="text-center py-5 text-muted" style="font-size: 0.85rem;">
                        No certification tasks are currently available.
                    </div>
                @else
                    <div class="japic-chart-box">
                        <canvas id="japicStageChart" role="img" aria-label="Horizontal bar chart of certification cases across Pending, Drafting, For Signing, Awaiting Final Upload, and Completed"></canvas>
                    </div>
                    <div class="japic-stage-pills">
                        @foreach ($stageChartData['labels'] as $idx => $label)
                            <a href="{{ route('japic.certifications.index', ['status' => $label]) }}" class="japic-stage-pill">
                                <span class="japic-stage-dot" style="background: {{ $stageColors[$idx] }};"></span>
                                <span>{{ $label }}: <strong>{{ number_format($stageChartData['counts'][$idx]) }}</strong></span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Monthly Received vs Completed Trend (Last 12 Months) --}}
        <div class="japic-panel">
            <div class="japic-panel-head">
                <div>
                    <h2 class="japic-panel-title" id="trend-heading">Monthly Received vs. Completed Trend</h2>
                    <p class="japic-panel-sub">Last 12 months</p>
                </div>
            </div>
            <div class="japic-panel-body">
                <div class="japic-chart-box" style="height: 278px;">
                    <canvas id="japicTrendChart" role="img" aria-label="Combined chart comparing cases received for certification and certifications completed over the last 12 months"></canvas>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. Notifications & Cases Requiring Attention --}}
    <section class="japic-panel" aria-labelledby="notifications-heading">
        <div class="japic-panel-head">
            <div>
                <h2 class="japic-panel-title" id="notifications-heading">Notifications &amp; Cases Requiring Attention</h2>
                <p class="japic-panel-sub">Active cases due soon or overdue, plus recent intake alerts</p>
            </div>
            @if ($notifications->whereNull('read_at')->isNotEmpty())
                <form method="POST" action="{{ route('notifications.mark-all-read') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm" style="background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.22); border-radius: 8px; font-weight: 700; font-size: 0.76rem;">
                        <i class="mdi mdi-check-all mr-1"></i> Mark all read
                    </button>
                </form>
            @endif
        </div>
        <div class="japic-panel-body">
            <div class="japic-notif-grid">
                {{-- Left: Cases Requiring Attention --}}
                <div>
                    <div class="small font-weight-bold text-uppercase mb-2" style="color: #475569; letter-spacing: 0.05em;">
                        Cases Requiring Attention ({{ $attentionCases->count() }})
                    </div>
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

                {{-- Right: Intake Notifications --}}
                <div>
                    <div class="small font-weight-bold text-uppercase mb-2" style="color: #475569; letter-spacing: 0.05em;">
                        Intake Notifications ({{ $notifications->count() }})
                    </div>
                    @forelse ($notifications as $notification)
                        @php
                            $processingId = (int) ($notification->data['processing_id'] ?? 0);
                            $ref = $notification->data['fr_reference'] ?? ('Case #'.$processingId);
                            $dueStr = $notification->data['due_date'] ?? null;
                            $isUnread = is_null($notification->read_at);
                        @endphp
                        <a href="{{ route('japic.certifications.show', $processingId) }}" class="japic-feed-item">
                            <div>
                                <div class="japic-feed-ref">{{ $ref }}</div>
                                <div class="japic-feed-sub">
                                    Received for certification
                                    @if ($dueStr)
                                        &middot; Due {{ \Carbon\Carbon::parse($dueStr)->format('M d, Y') }}
                                    @endif
                                </div>
                            </div>
                            <span class="japic-pill {{ $isUnread ? 'japic-pill-unread' : 'japic-pill-active' }}">
                                {{ $isUnread ? 'New' : 'Viewed' }}
                            </span>
                        </a>
                    @empty
                        <div class="text-center py-4 text-muted" style="font-size: 0.83rem; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px;">
                            No intake notifications are available.
                        </div>
                    @endforelse
                </div>
            </div>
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
    if (stageCanvas && stageDataEl && stageCanvas.dataset.chartInitialized !== 'true') {
        const stage = JSON.parse(stageDataEl.textContent || '{}');
        stageCanvas.dataset.chartInitialized = 'true';

        new Chart(stageCanvas.getContext('2d'), {
            type: 'horizontalBar',
            data: {
                labels: stage.labels || [],
                datasets: [{
                    data: stage.counts || [],
                    backgroundColor: ['#64748b', '#1a6fc4', '#d98200', '#0b4da2', '#059669'],
                    barThickness: 20,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                tooltips: {
                    backgroundColor: '#0f172a',
                    xPadding: 10,
                    yPadding: 8,
                    cornerRadius: 8,
                    callbacks: {
                        label: function (item) {
                            const count = (stage.counts || [])[item.index] ?? 0;
                            const pct = (stage.percentages || [])[item.index] ?? 0;
                            return ' ' + count + ' case(s) (' + pct + '%)';
                        },
                    },
                },
                scales: {
                    xAxes: [{
                        ticks: { beginAtZero: true, precision: 0, fontColor: '#475569', fontSize: 11 },
                        gridLines: { color: 'rgba(203, 213, 225, 0.5)', zeroLineColor: '#cbd5e1' },
                    }],
                    yAxes: [{
                        ticks: { fontColor: '#0f172a', fontStyle: 'bold', fontSize: 11 },
                        gridLines: { display: false },
                    }],
                },
            },
        });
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
                        ticks: { fontColor: '#475569', fontSize: 11 },
                        gridLines: { display: false },
                    }],
                    yAxes: [{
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
