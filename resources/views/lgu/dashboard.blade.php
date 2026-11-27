@extends('layouts.skydash-v')
@section('title', 'Dashboard')
@section('heading', 'DILG — LGU')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/lgu-dashboard.css') }}">
@endpush

@section('content')
@php
    $totalRcsp = (int) ($rcsp['total'] ?? 0);
    $notStartedCount = (int) ($rcsp['not_started'] ?? 0);
    $ongoingCount = (int) ($rcsp['ongoing'] ?? 0);
    $completedCount = (int) ($rcsp['completed'] ?? 0);

    $notStartedPct = $totalRcsp > 0 ? round(($notStartedCount / $totalRcsp) * 100) : 0;
    $ongoingPct = $totalRcsp > 0 ? round(($ongoingCount / $totalRcsp) * 100) : 0;
    $completedPct = $totalRcsp > 0 ? round(($completedCount / $totalRcsp) * 100) : 0;
@endphp

<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">Good Day, {{ $userFullname }}</h1>
            <p class="sa-hero-subtitle">Executive summary of RCSP barangay implementation and document submissions in {{ $municipalName }}</p>
        </div>
        <div class="sa-header-chips">
            <a href="{{ route('lgu.rcsp.index') }}" class="sa-header-chip">
                <i class="mdi mdi-map"></i>
                <strong>{{ $totalRcsp }}</strong>
                <span>RCSP Barangays</span>
            </a>
            <a href="{{ route('lgu.implan.index') }}" class="sa-header-chip">
                <i class="mdi mdi-file-document-box-outline"></i>
                <span>IMPLAN</span>
            </a>
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <span>{{ now()->format('M d, Y') }}</span>
            </span>
        </div>
    </div>

    {{-- Top Executive KPI Cards (4 Balanced Pillars) --}}
    <div class="sa-stat-grid">
        <div class="sa-stat-card sa-card-accent-primary">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-primary">
                        <i class="mdi mdi-home-map-marker"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-primary">{{ $municipalName }}</span>
                </div>
                <div class="sa-stat-title">Total RCSP Barangays</div>
                <div class="sa-stat-number" style="color: var(--sa-primary);">{{ $totalRcsp }}</div>
                <div class="sa-stat-hint">Priority jurisdiction barangays</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-primary" style="width: {{ $totalRcsp > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-sky">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-alert-circle-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-sky">{{ $notStartedPct }}% pending</span>
                </div>
                <div class="sa-stat-title">Pending / Not Started</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ $notStartedCount }}</div>
                <div class="sa-stat-hint">Awaiting Phase 1 initiation</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-sky" style="width: {{ $notStartedPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-amber">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-progress-clock"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-amber">{{ $ongoingPct }}% active</span>
                </div>
                <div class="sa-stat-title">On-Going Implementation</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ $ongoingCount }}</div>
                <div class="sa-stat-hint">Active RCSP phases</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-amber" style="width: {{ $ongoingPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-royal">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-royal">
                        <i class="mdi mdi-check-decagram"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-royal">{{ $completedPct }}% completed</span>
                </div>
                <div class="sa-stat-title">Fully Completed</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ $completedCount }}</div>
                <div class="sa-stat-hint">All phases cleared</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-royal" style="width: {{ $completedPct }}%;"></div>
            </div>
        </div>
    </div>

    {{-- Balanced Row 1: RCSP Progress Distribution & Recent Activity --}}
    <div class="sa-analytics-grid">
        {{-- Left: RCSP Barangay Progress Distribution --}}
        <div class="sa-card">
            <div class="sa-card-header">
                <div class="sa-card-header-left">
                    <div class="sa-card-header-icon">
                        <i class="mdi mdi-chart-bar"></i>
                    </div>
                    <div>
                        <h3 class="sa-card-title">RCSP Barangay Progress Distribution</h3>
                        <p class="sa-card-subtitle">Status breakdown across {{ $totalRcsp }} priority barangays in {{ $municipalName }}</p>
                    </div>
                </div>
                <div class="sa-chart-legend">
                    <span class="sa-chart-legend-item"><span class="sa-breakdown-dot" style="background: #7c96b8;"></span>Pending</span>
                    <span class="sa-chart-legend-item"><span class="sa-breakdown-dot" style="background: #f8a000;"></span>Ongoing</span>
                    <span class="sa-chart-legend-item"><span class="sa-breakdown-dot" style="background: #002858;"></span>Completed</span>
                </div>
            </div>
            <div class="sa-card-body">
                <div class="lgu-chart-box">
                    <canvas id="rcspBarChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Right: Recent Activity --}}
        <div class="sa-card">
            <div class="sa-card-header">
                <div class="sa-card-header-left">
                    <div class="sa-card-header-icon" style="background: var(--sa-amber-light); color: var(--sa-amber); border-color: rgba(248, 160, 0, 0.24);">
                        <i class="mdi mdi-bell-outline"></i>
                    </div>
                    <div>
                        <h3 class="sa-card-title">Recent Activity</h3>
                        <p class="sa-card-subtitle">Latest submissions and review updates</p>
                    </div>
                </div>
                <span class="sa-stat-badge sa-badge-primary">Live Feed</span>
            </div>
            <div class="sa-card-body">
                @if ($recentDocuments->isNotEmpty())
                    <div class="lgu-activity-list">
                        @foreach ($recentDocuments->take(5) as $doc)
                            @php
                                $pillClass = match ($doc->status) {
                                    'approved' => 'approved',
                                    'disapproved' => 'disapproved',
                                    'submitted', 'updated' => 'submitted',
                                    default => 'pending',
                                };
                            @endphp
                            <div class="lgu-activity-row">
                                <div class="lgu-activity-left">
                                    <div class="lgu-activity-icon">
                                        <i class="mdi mdi-file-check-outline"></i>
                                    </div>
                                    <div style="min-width: 0;">
                                        <div class="lgu-activity-title">{{ $doc->rcspBarangay?->barangay?->name ?? 'RCSP Barangay' }}</div>
                                        <div class="lgu-activity-meta">
                                            <span>{{ $doc->phase?->name ?? 'Phase Submission' }}</span>
                                            <span>&middot;</span>
                                            <span><i class="mdi mdi-clock-outline"></i> {{ $doc->created_at?->diffForHumans() }}</span>
                                        </div>
                                    </div>
                                </div>
                                <span class="sa-status-pill {{ $pillClass }}">
                                    <span class="sa-status-dot"></span>
                                    <span>{{ ucfirst($doc->status) }}</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="sa-empty-state">
                        <div class="sa-empty-icon"><i class="mdi mdi-bell-off-outline"></i></div>
                        <div class="sa-empty-title">No Recent Activity</div>
                        <p class="sa-empty-subtitle">Submissions and reviews will appear here in real-time.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Row 2: Document Submissions Overview Table --}}
    <div class="sa-card mb-0">
        <div class="sa-card-header">
            <div class="sa-card-header-left">
                <div class="sa-card-header-icon">
                    <i class="mdi mdi-file-document-box-multiple-outline"></i>
                </div>
                <div>
                    <h3 class="sa-card-title">Recent RCSP Document Submissions</h3>
                    <p class="sa-card-subtitle">Track incoming forms, phase verification, and LGU uploads</p>
                </div>
            </div>
            <span class="sa-stat-badge sa-badge-primary">{{ $recentDocuments->count() }} latest</span>
        </div>

        <div class="sa-card-body">
            @if ($recentDocuments->isNotEmpty())
                <div class="table-responsive">
                    <table class="sa-table">
                        <thead>
                            <tr>
                                <th>Phase &amp; Document</th>
                                <th>RCSP Barangay</th>
                                <th>Date &amp; Timestamp</th>
                                <th class="text-end">Verification Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentDocuments as $doc)
                                @php
                                    $pillClass = match ($doc->status) {
                                        'approved' => 'approved',
                                        'disapproved' => 'disapproved',
                                        'submitted', 'updated' => 'submitted',
                                        default => 'pending',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div class="sa-doc-title-cell">
                                            <span class="sa-doc-dot-icon">
                                                <i class="mdi mdi-file-check-outline"></i>
                                            </span>
                                            <div>
                                                <div class="fw-bold text-dark" style="font-size: 0.85rem;">{{ $doc->phase?->name ?? 'Phase Submission' }}</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">Form verification</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $doc->rcspBarangay?->barangay?->name ?? '—' }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark" style="font-size: 0.82rem;">{{ $doc->created_at?->format('d F Y') }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $doc->created_at?->format('h:i A') }}</div>
                                    </td>
                                    <td class="text-end">
                                        <span class="sa-status-pill {{ $pillClass }}">
                                            <span class="sa-status-dot"></span>
                                            <span>{{ ucfirst($doc->status) }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="sa-empty-state">
                    <div class="sa-empty-icon"><i class="mdi mdi-folder-outline"></i></div>
                    <div class="sa-empty-title">No Document Submissions Yet</div>
                    <p class="sa-empty-subtitle">No document records found yet for {{ $municipalName }}.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
    const labels = @json($statusChart->keys());
    const values = @json($statusChart->values());
    const ctx = document.getElementById('rcspBarChart');

    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'RCSP Barangays',
                    data: values,
                    backgroundColor: [
                        '#7c96b8', // Pending
                        '#f8a000', // Ongoing (Shield Gold)
                        '#002858'  // Completed (Shield Navy)
                    ],
                    hoverBackgroundColor: [
                        '#5e7a9e',
                        '#d98200',
                        '#0b4da2'
                    ],
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 48,
                    categoryPercentage: 0.55,
                    barPercentage: 0.65
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#002858',
                        titleColor: '#ffffff',
                        bodyColor: '#e2e8f0',
                        padding: 10,
                        cornerRadius: 8
                    }
                },
                scales: {
                    x: {
                        grid: { display: false, drawBorder: false },
                        ticks: {
                            font: { size: 12, weight: '600' },
                            color: '#475569'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false, dash: [4, 4] },
                        grid: {
                            color: 'rgba(148, 163, 184, 0.2)',
                            drawBorder: false
                        },
                        ticks: {
                            stepSize: 1,
                            precision: 0,
                            font: { size: 11 },
                            color: '#94a3b8'
                        }
                    }
                }
            }
        });
    }
})();
</script>
@endpush
