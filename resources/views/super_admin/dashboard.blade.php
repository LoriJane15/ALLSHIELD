@extends('layouts.skydash-v')
@section('title', 'Super Admin Dashboard')
@section('heading', 'Super Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
@endpush

@section('content')
@php
    $totalRcsp = $rcsp['total'] ?? 0;
    $notStartedPercent = $totalRcsp > 0 ? round(($rcsp['not_started'] / $totalRcsp) * 100) : 0;
    $ongoingPercent = $totalRcsp > 0 ? round(($rcsp['ongoing'] / $totalRcsp) * 100) : 0;
    $completedPercent = $totalRcsp > 0 ? round(($rcsp['completed'] / $totalRcsp) * 100) : 0;

    $formTotal = $formStats['total'] ?? 0;
    $formApproved = $formStats['approved'] ?? 0;
    $formPending = $formStats['pending'] ?? 0;
    $formDisapproved = $formStats['disapproved'] ?? 0;
    $approvalRate = $formTotal > 0 ? round(($formApproved / $formTotal) * 100) : 0;

    $activeUsersPercent = ($systemUsersCount ?? 0) > 0 ? round((($activeUsersCount ?? 0) / $systemUsersCount) * 100) : 0;
@endphp

<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    {{-- Executive Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">Good Day, {{ $userFullname }}</h1>
            <p class="sa-hero-subtitle">Executive summary of Retooled Community Support Program implementation, document verifications, and reintegration coverage</p>
        </div>
        <div class="sa-header-chips">
            <a href="{{ route('super_admin.users.index') }}" class="sa-header-chip">
                <i class="mdi mdi-account-multiple-outline"></i>
                <strong>{{ $activeUsersCount ?? 0 }}/{{ $systemUsersCount ?? 0 }}</strong>
                <span>Active Users</span>
            </a>
            <a href="{{ route('super_admin.agencies.index') }}" class="sa-header-chip">
                <i class="mdi mdi-domain"></i>
                <strong>{{ $govAgenciesCount ?? 0 }}</strong>
                <span>Agencies</span>
            </a>
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <span>{{ now()->format('M d, Y') }}</span>
            </span>
        </div>
    </div>

    {{-- Top Executive Report KPIs (4 Core Pillars) --}}
    <div class="sa-stat-grid" data-allshield-summary-grid>
        {{-- Report 1: RCSP Barangay Progress --}}
        <div class="sa-stat-card" data-allshield-summary="blue">
            <div class="sa-stat-header" data-summary-header>
                <div class="sa-stat-icon-wrap" data-summary-icon aria-hidden="true">
                    <i class="mdi mdi-home-map-marker"></i>
                </div>
                <span class="sa-stat-badge" data-summary-badge="green">{{ $completedPercent }}% completed</span>
            </div>
            <div class="sa-stat-title" data-summary-label>Retooled Community Support Program Barangays</div>
            <div class="sa-stat-number" data-summary-value>{{ $totalRcsp }}</div>
            <div class="sa-stat-hint" data-summary-note>{{ $rcsp['ongoing'] }} ongoing &middot; {{ $rcsp['not_started'] }} pending</div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill" data-summary-progress="green" style="width: {{ $completedPercent }}%;"></div>
            </div>
        </div>

        {{-- Report 2: Document Verification Status --}}
        <div class="sa-stat-card" data-allshield-summary="blue">
            <div class="sa-stat-header" data-summary-header>
                <div class="sa-stat-icon-wrap" data-summary-icon aria-hidden="true">
                    <i class="mdi mdi-file-check-outline"></i>
                </div>
                <span class="sa-stat-badge" data-summary-badge="amber">{{ $formPending }} pending</span>
            </div>
            <div class="sa-stat-title" data-summary-label>Retooled Community Support Program Submissions</div>
            <div class="sa-stat-number" data-summary-value>{{ $formTotal }}</div>
            <div class="sa-stat-hint" data-summary-note>{{ $formApproved }} approved &middot; {{ $formDisapproved }} returned</div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill" data-summary-progress="green" style="width: {{ $approvalRate }}%;"></div>
            </div>
        </div>

        {{-- Report 3: Former Rebels & IMPLAN Coverage --}}
        <div class="sa-stat-card" data-allshield-summary="blue">
            <div class="sa-stat-header" data-summary-header>
                <div class="sa-stat-icon-wrap" data-summary-icon aria-hidden="true">
                    <i class="mdi mdi-account-group-outline"></i>
                </div>
                <span class="sa-stat-badge" data-summary-badge="blue">{{ $implanStats['plans'] ?? 0 }} Implementation Plans</span>
            </div>
            <div class="sa-stat-title" data-summary-label>Former Rebels Registry</div>
            <div class="sa-stat-number" data-summary-value>{{ $formerRebelsCount ?? 0 }}</div>
            <div class="sa-stat-hint" data-summary-note>{{ $surfacedFrsCount ?? 0 }} surfaced &middot; {{ $implanStats['for_verification'] ?? 0 }} Implementation Plans pending</div>
        </div>

        {{-- Report 4: System Governance & Coverage --}}
        <div class="sa-stat-card" data-allshield-summary="blue">
            <div class="sa-stat-header" data-summary-header>
                <div class="sa-stat-icon-wrap" data-summary-icon aria-hidden="true">
                    <i class="mdi mdi-shield-account-outline"></i>
                </div>
                <span class="sa-stat-badge" data-summary-badge="green">{{ $activeUsersPercent }}% active</span>
            </div>
            <div class="sa-stat-title" data-summary-label>System Accounts</div>
            <div class="sa-stat-number" data-summary-value>{{ $systemUsersCount ?? 0 }}</div>
            <div class="sa-stat-hint" data-summary-note>{{ $govAgenciesCount ?? 0 }} agencies &middot; {{ $totalMunicipalitiesCount ?? 0 }} Local Government Units</div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill" data-summary-progress="green" style="width: {{ $activeUsersPercent }}%;"></div>
            </div>
        </div>
    </div>

    {{-- Balanced Row 1: Municipal RCSP Progress Report & Cross-Workflow Pending Queue --}}
    <div class="sa-analytics-grid">
        {{-- Left: Municipal RCSP Progress Report --}}
        <div class="sa-card">
            <div class="sa-card-header">
                <div class="sa-card-header-left">
                    <div class="sa-card-header-icon">
                        <i class="mdi mdi-chart-bar"></i>
                    </div>
                    <div>
                        <h3 class="sa-card-title">Municipal Retooled Community Support Program Progress Report</h3>
                        <p class="sa-card-subtitle">Completion status across {{ $totalMunicipalitiesCount ?? $rcspByMunicipality->count() }} covered municipalities</p>
                    </div>
                </div>
                <div class="sa-chart-legend">
                    <span class="sa-chart-legend-item"><span class="sa-breakdown-dot" style="background: #002858;"></span>Completed</span>
                    <span class="sa-chart-legend-item"><span class="sa-breakdown-dot" style="background: #f8a000;"></span>On-Going</span>
                    <span class="sa-chart-legend-item"><span class="sa-breakdown-dot" style="background: #7c96b8;"></span>Not Started</span>
                </div>
            </div>
            <div class="sa-card-body">
                <div class="sa-chart-container">
                    @if ($rcspMunicipalReport->isNotEmpty())
                        <canvas id="rcspBarChart"></canvas>
                    @else
                        <div class="sa-empty-state">
                            <div class="sa-empty-icon">
                                <i class="mdi mdi-chart-bar"></i>
                            </div>
                            <div class="sa-empty-title">No Municipal Data Yet</div>
                            <p class="sa-empty-subtitle">Municipal progress will appear here once Retooled Community Support Program barangays are enrolled.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right: Cross-Workflow Pending Queue --}}
        <div class="sa-card">
            <div class="sa-card-header">
                <div class="sa-card-header-left">
                    <div class="sa-card-header-icon" style="background: var(--sa-amber-light); color: var(--sa-amber); border-color: rgba(248, 160, 0, 0.24);">
                        <i class="mdi mdi-layers-triple-outline"></i>
                    </div>
                    <div>
                        <h3 class="sa-card-title">Cross-Workflow Pending Queue</h3>
                        <p class="sa-card-subtitle">Active review &amp; processing items across all modules</p>
                    </div>
                </div>
                <span class="sa-stat-badge sa-badge-amber">
                    {{ collect($workflowQueue)->sum('pending') }} active
                </span>
            </div>
            <div class="sa-card-body">
                <div class="sa-queue-list">
                    @foreach ($workflowQueue as $queueItem)
                        <div class="sa-queue-row">
                            <div class="sa-queue-left">
                                <span class="sa-queue-icon sa-tone-{{ $queueItem['tone'] }}">
                                    <i class="mdi {{ $queueItem['icon'] }}"></i>
                                </span>
                                <div class="min-width-0" style="min-width: 0;">
                                    <div class="sa-queue-title">{{ $queueItem['module'] }}</div>
                                    <div class="sa-queue-detail">{{ $queueItem['detail'] }}</div>
                                </div>
                            </div>
                            <span class="sa-queue-count-pill {{ $queueItem['pending'] > 0 ? 'has-pending' : 'is-clear' }}">
                                {{ $queueItem['pending'] > 0 ? $queueItem['pending'].' pending' : 'Clear' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Balanced Row 2: Governance Coverage & System Audit Trail --}}
    <div class="sa-reports-grid mb-0">
        {{-- Left: Account Role Distribution & Coverage Gaps --}}
        <div class="sa-card">
            <div class="sa-card-header">
                <div class="sa-card-header-left">
                    <div class="sa-card-header-icon" style="background: var(--sa-primary-light); color: var(--sa-primary); border-color: rgba(0, 40, 88, 0.16);">
                        <i class="mdi mdi-account-settings"></i>
                    </div>
                    <div>
                        <h3 class="sa-card-title">Role Distribution &amp; Coverage Gaps</h3>
                        <p class="sa-card-subtitle">Active vs. total accounts and unassigned jurisdictions</p>
                    </div>
                </div>
                <a href="{{ route('super_admin.users.index') }}" class="sa-stat-badge sa-badge-primary text-decoration-none">
                    Manage Users
                </a>
            </div>
            <div class="sa-card-body">
                <div class="sa-role-grid">
                    @foreach ($roleBreakdown as $roleItem)
                        @php
                            $roleActivePct = $roleItem['total'] > 0 ? round(($roleItem['active'] / $roleItem['total']) * 100) : 0;
                        @endphp
                        <div class="sa-role-stat-item">
                            <div class="sa-role-stat-top">
                                <span class="sa-role-stat-name" title="{{ $roleItem['label'] }}">{{ $roleItem['label'] }}</span>
                                <span class="sa-role-stat-count">{{ $roleItem['active'] }}/{{ $roleItem['total'] }}</span>
                            </div>
                            <div class="sa-role-bar-track">
                                <div class="sa-role-bar-fill" style="width: {{ $roleActivePct }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @php
                    $hasCoverageGaps = $missingLguMunicipalities->isNotEmpty() || $agenciesWithoutActiveUsers->isNotEmpty();
                @endphp
                <div class="sa-coverage-box {{ $hasCoverageGaps ? 'has-gaps' : '' }}">
                    <div class="sa-coverage-heading">
                        <span>
                            <i class="mdi {{ $hasCoverageGaps ? 'mdi-alert-outline text-warning' : 'mdi-check-decagram text-primary' }} me-1"></i>
                            Coverage Alerts
                        </span>
                        <span class="text-muted" style="font-weight: 600;">
                            {{ $missingLguMunicipalities->count() + $agenciesWithoutActiveUsers->count() }} gap(s)
                        </span>
                    </div>
                    <div class="sa-coverage-chips">
                        @if (! $hasCoverageGaps)
                            <span class="sa-gap-chip is-ok">
                                <i class="mdi mdi-check-circle-outline"></i>
                                All Davao del Sur Local Government Units &amp; agencies have active accounts
                            </span>
                        @else
                            @foreach ($missingLguMunicipalities as $lguName)
                                <span class="sa-gap-chip">No active Local Government Unit: {{ $lguName }}</span>
                            @endforeach
                            @foreach ($agenciesWithoutActiveUsers->take(4) as $agency)
                                <span class="sa-gap-chip">No active user: {{ $agency->name }}</span>
                            @endforeach
                            @if ($agenciesWithoutActiveUsers->count() > 4)
                                <span class="sa-gap-chip">+{{ $agenciesWithoutActiveUsers->count() - 4 }} more agencies</span>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: System Audit Trail --}}
        <div class="sa-card">
            <div class="sa-card-header">
                <div class="sa-card-header-left">
                    <div class="sa-card-header-icon" style="background: var(--sa-amber-light); color: var(--sa-amber); border-color: rgba(248, 160, 0, 0.24);">
                        <i class="mdi mdi-history"></i>
                    </div>
                    <div>
                        <h3 class="sa-card-title">System Audit Trail</h3>
                        <p class="sa-card-subtitle">Latest recorded operational &amp; compliance actions</p>
                    </div>
                </div>
                <span class="sa-stat-badge sa-badge-primary">{{ $recentAuditLogs->count() }} latest</span>
            </div>
            <div class="sa-card-body">
                @if ($recentAuditLogs->isNotEmpty())
                    <div class="sa-audit-list">
                        @foreach ($recentAuditLogs as $log)
                            <div class="sa-audit-row">
                                <div class="min-width-0" style="min-width: 0;">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <span class="sa-audit-ref">{{ $log->eventReference() }}</span>
                                        <span class="sa-stat-badge sa-badge-royal" style="padding: 0.14rem 0.5rem; font-size: 0.68rem;">
                                            {{ $log->moduleLabel() }}
                                        </span>
                                    </div>
                                    <div class="sa-audit-title">
                                        {{ ucfirst(str_replace('_', ' ', (string) $log->action)) }} &mdash; {{ $log->entityLabel() }}
                                    </div>
                                    <div class="sa-audit-sub">
                                        {{ $log->user?->name ?? 'System' }}
                                        @if ($log->user)
                                            &middot; {{ $log->actorRoleLabel() }}@if ($log->actorContext()) ({{ $log->actorContext() }})@endif
                                        @endif
                                    </div>
                                </div>
                                <span class="sa-audit-time">{{ $log->created_at?->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="sa-empty-state">
                        <div class="sa-empty-icon"><i class="mdi mdi-history"></i></div>
                        <div class="sa-empty-title">No Audit Events Recorded</div>
                        <p class="sa-empty-subtitle">System and workflow audit events will appear here automatically.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
    // --------------------------------------------------------------------------
    // Municipal RCSP Progress Report (Stacked Bar Chart)
    // --------------------------------------------------------------------------
    const municipalData = @json($rcspMunicipalReport);
    const labels = Object.keys(municipalData);
    const completedSeries = labels.map(name => municipalData[name].completed || 0);
    const ongoingSeries = labels.map(name => municipalData[name].ongoing || 0);
    const notStartedSeries = labels.map(name => municipalData[name].not_started || 0);
    const chartCanvas = document.getElementById('rcspBarChart');

    if (chartCanvas && labels.length > 0) {
        const ctx = chartCanvas.getContext('2d');

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Completed',
                        data: completedSeries,
                        backgroundColor: '#002858',
                        hoverBackgroundColor: '#001c3d',
                        borderRadius: 6,
                        maxBarThickness: 40,
                        categoryPercentage: 0.55,
                        barPercentage: 0.72
                    },
                    {
                        label: 'On-Going',
                        data: ongoingSeries,
                        backgroundColor: '#f8a000',
                        hoverBackgroundColor: '#d98200',
                        borderRadius: 6,
                        maxBarThickness: 40,
                        categoryPercentage: 0.55,
                        barPercentage: 0.72
                    },
                    {
                        label: 'Not Started',
                        data: notStartedSeries,
                        backgroundColor: '#7c96b8',
                        hoverBackgroundColor: '#5e7a9e',
                        borderRadius: 6,
                        maxBarThickness: 40,
                        categoryPercentage: 0.55,
                        barPercentage: 0.72
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: '#002858',
                        titleColor: '#ffffff',
                        bodyColor: '#e2e8f0',
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            footer: function(items) {
                                const total = items.reduce((sum, item) => sum + (item.parsed.y || 0), 0);
                                return 'Total: ' + total + ' barangay(s)';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        title: { display: true, text: 'Municipality', color: '#475569', font: { size: 11 } },
                        stacked: true,
                        grid: { display: false, drawBorder: false },
                        ticks: {
                            color: '#475569',
                            font: { family: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto', size: 12, weight: '600' }
                        }
                    },
                    y: {
                        title: { display: true, text: 'Number of Barangays', color: '#475569', font: { size: 11 } },
                        stacked: true,
                        beginAtZero: true,
                        border: { display: false, dash: [4, 4] },
                        grid: {
                            color: 'rgba(148, 163, 184, 0.2)',
                            drawBorder: false
                        },
                        ticks: {
                            precision: 0,
                            color: '#94a3b8',
                            font: { size: 11 }
                        }
                    }
                }
            }
        });
    }
})();
</script>
@endpush
