@extends('layouts.skydash-v')
@section('title', 'PSWDO Dashboard')
@section('heading', 'PSWDO Enrollment')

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

    .pswdo-date-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.5rem 0.85rem;
        font-size: 0.8rem;
        font-weight: 700;
        color: #475569;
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

    .pswdo-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1.1rem;
        margin-bottom: 1.25rem;
    }

    .pswdo-kpi-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        padding: 1.2rem 1.35rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }

    .pswdo-kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3.5px;
    }

    .pswdo-kpi-card.accent-navy::before { background: linear-gradient(90deg, #002858, #0b4da2); }
    .pswdo-kpi-card.accent-gold::before { background: linear-gradient(90deg, #d98200, #f59e0b); }
    .pswdo-kpi-card.accent-emerald::before { background: linear-gradient(90deg, #059669, #10b981); }

    .pswdo-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.7rem;
    }

    .pswdo-kpi-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
    }

    .pswdo-kpi-title {
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #475569;
        margin-bottom: 0.25rem;
    }

    .pswdo-kpi-value {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1.1;
        margin-bottom: 0.3rem;
        letter-spacing: -0.02em;
    }

    .pswdo-kpi-hint {
        font-size: 0.79rem;
        color: #64748b;
    }

    .pswdo-charts-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr);
        gap: 1.25rem;
        margin-bottom: 1.25rem;
    }

    .pswdo-panel {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
    }

    .pswdo-panel-header {
        padding: 1rem 1.3rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-bottom: 1px solid #e2e8f0;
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
    }

    .pswdo-panel-title i {
        color: #0b4da2;
        font-size: 1.15rem;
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

    .pswdo-chart-box {
        position: relative;
        width: 100%;
        height: 245px;
    }

    .pswdo-doc-pills {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.65rem;
        margin-top: 1rem;
        padding-top: 0.9rem;
        border-top: 1px solid #e2e8f0;
    }

    .pswdo-doc-pill {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.6rem 0.75rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .pswdo-doc-pill-name {
        font-size: 0.76rem;
        font-weight: 700;
        color: #1e293b;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .pswdo-doc-pill-stat {
        font-size: 0.76rem;
        font-weight: 800;
        color: #002858;
        white-space: nowrap;
    }

    .pswdo-notif-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
        gap: 1.25rem;
    }

    .pswdo-attention-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
        padding: 0.85rem 1.2rem;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.15s ease;
    }

    .pswdo-attention-item:last-child { border-bottom: none; }
    .pswdo-attention-item:hover { background: #f8fafc; }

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

    .pswdo-notif-item {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.85rem 1.2rem;
        border-bottom: 1px solid #f1f5f9;
        text-decoration: none;
        color: inherit;
        transition: background 0.15s ease;
    }

    .pswdo-notif-item:last-child { border-bottom: none; }
    .pswdo-notif-item:hover { background: #f8fafc; text-decoration: none; }
    .pswdo-notif-item.is-unread { background: #f4f8fe; }

    .pswdo-empty-banner {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        padding: 2rem 1.5rem;
        text-align: center;
        margin-top: 1.25rem;
    }

    @media (max-width: 1100px) {
        .pswdo-charts-grid,
        .pswdo-notif-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767px) {
        .pswdo-kpi-grid,
        .pswdo-doc-pills {
            grid-template-columns: 1fr;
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
                <div class="pswdo-hero-eyebrow">PSWDO Enrollment Overview</div>
                <h1 class="pswdo-hero-title">Enrollment Dashboard</h1>
                <p class="pswdo-hero-sub">Eligible FR enrollment progress, required document completion, and monthly trend.</p>
            </div>
        </div>
        <div class="pswdo-hero-actions">
            <span class="pswdo-date-chip d-none d-sm-inline-flex">
                <i class="mdi mdi-calendar-today" style="color: #0b4da2;"></i>
                <span>{{ now()->format('M d, Y') }}</span>
            </span>
            <a class="pswdo-cta-btn" href="{{ route('pswdo.enrollments.index') }}">
                <i class="mdi mdi-clipboard-text-outline"></i>
                <span>FRs for Enrollment</span>
            </a>
        </div>
    </div>

    {{-- 3 Summary Cards --}}
    <div class="pswdo-kpi-grid">
        <div class="pswdo-kpi-card accent-navy">
            <div class="pswdo-kpi-top">
                <div class="pswdo-kpi-icon" style="background: #eef4fc; color: #002858;">
                    <i class="mdi mdi-account-multiple-check"></i>
                </div>
                <span class="badge" style="background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.22); font-weight: 750; font-size: 0.72rem; border-radius: 999px; padding: 0.25rem 0.65rem;">
                    Eligible Pool
                </span>
            </div>
            <div class="pswdo-kpi-title">Received for Enrollment</div>
            <div class="pswdo-kpi-value" style="color: #002858;">{{ number_format($total) }}</div>
            <div class="pswdo-kpi-hint">Eligible FR cases received by PSWDO</div>
        </div>

        <div class="pswdo-kpi-card accent-gold">
            <div class="pswdo-kpi-top">
                <div class="pswdo-kpi-icon" style="background: #fffbeb; color: #d98200;">
                    <i class="mdi mdi-clock-alert-outline"></i>
                </div>
                <span class="badge" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-weight: 750; font-size: 0.72rem; border-radius: 999px; padding: 0.25rem 0.65rem;">
                    Action Needed
                </span>
            </div>
            <div class="pswdo-kpi-title">Requiring Completion</div>
            <div class="pswdo-kpi-value" style="color: #d98200;">{{ number_format($requiringCompletion) }}</div>
            <div class="pswdo-kpi-hint">Cases missing one or more required final documents</div>
        </div>

        <div class="pswdo-kpi-card accent-emerald">
            <div class="pswdo-kpi-top">
                <div class="pswdo-kpi-icon" style="background: #ecfdf5; color: #059669;">
                    <i class="mdi mdi-checkbox-marked-circle-outline"></i>
                </div>
                <span class="badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-weight: 750; font-size: 0.72rem; border-radius: 999px; padding: 0.25rem 0.65rem;">
                    {{ now()->format('F Y') }}
                </span>
            </div>
            <div class="pswdo-kpi-title">Completed This Month</div>
            <div class="pswdo-kpi-value" style="color: #059669;">{{ number_format($completedThisMonth) }}</div>
            <div class="pswdo-kpi-hint">Complete PSWDO document sets finalized this month ({{ number_format($completed) }} total Completed)</div>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="pswdo-charts-grid">
        {{-- Required-document completion --}}
        <section class="pswdo-panel" aria-labelledby="doc-completion-heading">
            <div class="pswdo-panel-header">
                <div>
                    <h2 id="doc-completion-heading" class="pswdo-panel-title">
                        <i class="mdi mdi-chart-bar"></i>
                        <span>Required-Document Completion</span>
                    </h2>
                    <p class="pswdo-panel-sub">Completed final documents out of {{ number_format($total) }} eligible {{ $total === 1 ? 'case' : 'cases' }}.</p>
                </div>
            </div>
            <div class="pswdo-panel-body">
                <div class="pswdo-chart-box">
                    <canvas id="pswdoDocCompletionChart" aria-label="Required document completion bar chart" role="img"></canvas>
                </div>
                <div class="pswdo-doc-pills">
                    @foreach($documentCompletion as $doc)
                        <div class="pswdo-doc-pill">
                            <span class="pswdo-doc-pill-name" title="{{ $doc['label'] }}">{{ $doc['label'] }}</span>
                            <span class="pswdo-doc-pill-stat">{{ $doc['completed'] }}/{{ $doc['expected'] }} ({{ $doc['percentage'] }}%)</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Monthly received-versus-completed trend --}}
        <section class="pswdo-panel" aria-labelledby="monthly-trend-heading">
            <div class="pswdo-panel-header">
                <div>
                    <h2 id="monthly-trend-heading" class="pswdo-panel-title">
                        <i class="mdi mdi-chart-line"></i>
                        <span>Monthly Received vs. Completed Trend</span>
                    </h2>
                    <p class="pswdo-panel-sub">Eligible cases received and PSWDO enrollments completed over the last 12 months.</p>
                </div>
            </div>
            <div class="pswdo-panel-body">
                <div class="pswdo-chart-box" style="height: 315px;">
                    <canvas id="pswdoMonthlyTrendChart" aria-label="Monthly received versus completed line chart" role="img"></canvas>
                </div>
            </div>
        </section>
    </div>

    {{-- Notifications & Cases Requiring Attention --}}
    <section class="pswdo-panel" id="notifications-heading" aria-labelledby="pswdo-notif-title">
        <div class="pswdo-panel-header">
            <div>
                <h2 id="pswdo-notif-title" class="pswdo-panel-title">
                    <i class="mdi mdi-bell-ring-outline"></i>
                    <span>Notifications &amp; Cases Requiring Attention</span>
                </h2>
                <p class="pswdo-panel-sub">Pending enrollments missing required documents and recent account alerts.</p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('pswdo.enrollments.index', ['status' => 'pending']) }}" class="pswdo-review-btn">
                    <span>Pending Caseload</span>
                    <i class="mdi mdi-arrow-right"></i>
                </a>
                <a href="{{ route('notifications.index') }}" class="pswdo-cta-btn" style="padding: 0.38rem 0.85rem; font-size: 0.78rem;">
                    <i class="mdi mdi-bell-outline"></i>
                    <span>Manage All Notifications</span>
                </a>
            </div>
        </div>

        <div class="pswdo-notif-grid p-3">
            {{-- Left: Cases Requiring Attention --}}
            <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                <div class="px-3 py-2 d-flex align-items-center justify-content-between" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <span class="font-weight-bold" style="font-size: 0.82rem; color: #002858;">
                        <i class="mdi mdi-alert-circle-outline mr-1" style="color: #d98200;"></i>
                        Cases Requiring Attention
                    </span>
                    <span class="pswdo-att-badge">{{ $attentionCases->count() }} {{ $attentionCases->count() === 1 ? 'case' : 'cases' }}</span>
                </div>
                <div>
                    @forelse($attentionCases as $enrollment)
                        @php($fr = $enrollment->surfacedFormerRebel)
                        @php($doneDocs = $enrollment->completedDocumentCount())
                        <div class="pswdo-attention-item">
                            <div style="min-width: 0;">
                                <div class="font-weight-bold" style="font-size: 0.88rem; color: #002858;">
                                    {{ $fr->reference_number }}
                                </div>
                                <div class="small text-muted text-truncate">
                                    <i class="mdi mdi-map-marker-outline"></i>
                                    {{ $fr->barangay?->name ? $fr->barangay->name.', ' : '' }}{{ $fr->municipality?->name ?? 'Unassigned' }}
                                </div>
                            </div>
                            <div class="d-flex align-items-center" style="gap: 0.65rem; flex-shrink: 0;">
                                <span class="pswdo-att-badge">{{ $doneDocs }} / {{ $requiredDocuments }} docs</span>
                                <a href="{{ route('pswdo.enrollments.workspace', $enrollment) }}" class="pswdo-review-btn">
                                    <span>Review</span>
                                    <i class="mdi mdi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-center text-muted small">
                            <i class="mdi mdi-check-all d-block mb-1" style="font-size: 1.6rem; color: #059669;"></i>
                            Every eligible enrollment currently has all its required documents.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Right: Account Notifications --}}
            <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                <div class="px-3 py-2 d-flex align-items-center justify-content-between" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <span class="font-weight-bold" style="font-size: 0.82rem; color: #002858;">
                        <i class="mdi mdi-bell-outline mr-1" style="color: #0b4da2;"></i>
                        Account Notifications
                    </span>
                    <span class="small text-muted font-weight-bold">{{ $accountNotifications->count() }} recent</span>
                </div>
                <div>
                    @forelse($accountNotifications as $notif)
                        <a href="{{ $notif['open_url'] }}" class="pswdo-notif-item {{ $notif['is_unread'] ? 'is-unread' : '' }}">
                            <div style="min-width: 0;">
                                <div class="font-weight-bold" style="font-size: 0.83rem; color: #0f172a;">{{ $notif['title'] }}</div>
                                @if($notif['message'] !== '')
                                    <div class="small text-muted">{{ $notif['message'] }}</div>
                                @endif
                                <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                    <i class="mdi mdi-clock-outline mr-1"></i>{{ $notif['created_human'] }}
                                </div>
                            </div>
                            <span style="width: 8px; height: 8px; border-radius: 50%; margin-top: 6px; flex-shrink: 0; background: {{ $notif['is_unread'] ? '#0b4da2' : '#cbd5e1' }};"></span>
                        </a>
                    @empty
                        <div class="p-4 text-center text-muted small">
                            <i class="mdi mdi-bell-sleep-outline d-block mb-1" style="font-size: 1.6rem; color: #94a3b8;"></i>
                            No account notifications yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    @if($total === 0)
        <div class="pswdo-empty-banner">
            <i class="mdi mdi-shield-account-outline d-block mb-2" style="font-size: 2.2rem; color: #94a3b8;"></i>
            <h5 class="font-weight-bold mb-1" style="color: #002858;">No Eligible Surfaced FRs Available</h5>
            <p class="mb-0 text-muted mx-auto" style="max-width: 540px; font-size: 0.86rem;">
                No surfaced FR currently has both a completed final CDR and a completed final JAPIC certification.
            </p>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    var docData = @json($documentCompletion);
    var trendData = @json($monthlyTrend);

    var docCanvas = document.getElementById('pswdoDocCompletionChart');
    if (docCanvas) {
        if (window.__pswdoDocChart) window.__pswdoDocChart.destroy();
        window.__pswdoDocChart = new Chart(docCanvas.getContext('2d'), {
            type: 'horizontalBar',
            data: {
                labels: docData.map(function (d) { return d.label; }),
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
                        label: function (tooltipItem) {
                            var item = docData[tooltipItem.index];
                            if (!item) return tooltipItem.xLabel + '%';
                            return item.completed + ' / ' + item.expected + ' completed (' + item.percentage + '%)';
                        }
                    }
                },
                scales: {
                    xAxes: [{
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
                        ticks: { fontColor: '#0f172a', fontStyle: 'bold' },
                        gridLines: { display: false }
                    }]
                }
            }
        });
    }

    var trendCanvas = document.getElementById('pswdoMonthlyTrendChart');
    if (trendCanvas) {
        if (window.__pswdoTrendChart) window.__pswdoTrendChart.destroy();
        window.__pswdoTrendChart = new Chart(trendCanvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: trendData.labels,
                datasets: [
                    {
                        label: 'Eligible cases received',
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
                        label: 'PSWDO enrollments completed',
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
                tooltips: { mode: 'index', intersect: false },
                scales: {
                    xAxes: [{
                        ticks: { fontColor: '#64748b', maxRotation: 40, minRotation: 0 },
                        gridLines: { display: false }
                    }],
                    yAxes: [{
                        ticks: { beginAtZero: true, precision: 0, fontColor: '#64748b' },
                        gridLines: { color: '#f1f5f9' }
                    }]
                }
            }
        });
    }
});
</script>
@endpush
