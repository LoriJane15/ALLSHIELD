@extends('layouts.skydash-v')
@section('title', 'Dashboard')
@section('heading', 'DILG — LGU')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/lgu-dashboard.css') }}">
@endpush

@section('content')
<div class="lgu-dashboard-wrapper">
    {{-- Greeting Banner --}}
    <div class="lgu-welcome-header">
        <div class="lgu-welcome-content">
            <div class="lgu-welcome-avatar">
                <i class="mdi mdi-shield-account"></i>
            </div>
            <div>
                <h1 class="lgu-welcome-title">Good Day, <span class="user-name">{{ $userFullname }}</span></h1>
                <p class="lgu-welcome-subtitle">Strengthening Institutions and Empowering Localities Against Discrimination Programs for Former Rebels</p>
            </div>
        </div>
        <div class="lgu-date-pill">
            <i class="mdi mdi-calendar-clock"></i>
            <span>{{ now()->format('l, d F Y') }}</span>
        </div>
    </div>

    {{-- Top Metrics & Notifications Row --}}
    <div class="row g-4 mb-4">
        {{-- Left: Stats Grid --}}
        <div class="col-lg-8">
            <div class="row g-3">
                {{-- Total RCSP Barangays --}}
                <div class="col-12">
                    <div class="lgu-stat-card card-primary">
                        <div class="lgu-stat-header">
                            <div>
                                <div class="lgu-stat-label">Total RCSP Barangays</div>
                                <div class="lgu-stat-value text-primary">{{ $rcsp['total'] }}</div>
                            </div>
                            <div class="lgu-stat-icon-wrapper icon-bg-primary">
                                <i class="mdi mdi-home-city"></i>
                            </div>
                        </div>
                        <div class="lgu-stat-footer">
                            <span>Jurisdiction Coverage: <strong class="text-dark">{{ $municipalName }}</strong></span>
                            <span class="badge-sub text-primary bg-light">As of {{ now()->format('d M Y') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Not Started / Pending --}}
                <div class="col-md-4">
                    <div class="lgu-stat-card card-danger">
                        <div class="lgu-stat-header">
                            <div>
                                <div class="lgu-stat-label">Pending / Not Started</div>
                                <div class="lgu-stat-value text-danger">{{ $rcsp['not_started'] }}</div>
                            </div>
                            <div class="lgu-stat-icon-wrapper icon-bg-danger">
                                <i class="mdi mdi-alert-circle"></i>
                            </div>
                        </div>
                        <div class="lgu-stat-footer">
                            <span>Awaiting Phase 1</span>
                            <span class="badge-sub text-danger bg-light">Pending</span>
                        </div>
                    </div>
                </div>

                {{-- On-Going --}}
                <div class="col-md-4">
                    <div class="lgu-stat-card card-warning">
                        <div class="lgu-stat-header">
                            <div>
                                <div class="lgu-stat-label">On-Going Implementation</div>
                                <div class="lgu-stat-value text-warning">{{ $rcsp['ongoing'] }}</div>
                            </div>
                            <div class="lgu-stat-icon-wrapper icon-bg-warning">
                                <i class="mdi mdi-progress-clock"></i>
                            </div>
                        </div>
                        <div class="lgu-stat-footer">
                            <span>Active Phases</span>
                            <span class="badge-sub text-warning bg-light">In Progress</span>
                        </div>
                    </div>
                </div>

                {{-- Completed --}}
                <div class="col-md-4">
                    <div class="lgu-stat-card card-success">
                        <div class="lgu-stat-header">
                            <div>
                                <div class="lgu-stat-label">Fully Completed</div>
                                <div class="lgu-stat-value text-success">{{ $rcsp['completed'] }}</div>
                            </div>
                            <div class="lgu-stat-icon-wrapper icon-bg-success">
                                <i class="mdi mdi-check-decagram"></i>
                            </div>
                        </div>
                        <div class="lgu-stat-footer">
                            <span>All Phases Cleared</span>
                            <span class="badge-sub text-success bg-light">Completed</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Activity / Notifications Feed --}}
        <div class="col-lg-4">
            <div class="lgu-panel-card">
                <div class="lgu-panel-header">
                    <h5 class="lgu-panel-title">
                        <i class="mdi mdi-bell-ring-outline text-primary"></i>
                        <span>Recent Activity</span>
                    </h5>
                    <span class="badge badge-primary rounded-pill px-2 py-1" style="font-size: 0.72rem;">Live Feed</span>
                </div>
                <div class="lgu-panel-body">
                    @if($recentDocuments->isNotEmpty())
                        <div class="lgu-activity-list">
                            @foreach ($recentDocuments->take(4) as $doc)
                                <div class="lgu-activity-item">
                                    <div class="lgu-activity-icon">
                                        <i class="mdi mdi-file-document-box"></i>
                                    </div>
                                    <div class="lgu-activity-content">
                                        <div class="lgu-activity-title">{{ $doc->rcspBarangay?->barangay?->name ?? 'RCSP Barangay' }}</div>
                                        <div class="lgu-activity-desc">{{ $doc->phase?->name ?? 'Phase Submission' }}</div>
                                        <div class="lgu-activity-time">
                                            <i class="mdi mdi-clock-outline"></i>
                                            <span>{{ $doc->created_at?->diffForHumans() }}</span>
                                        </div>
                                    </div>
                                    <div>
                                        @php
                                            $badgeClass = match ($doc->status) {
                                                'approved' => 'badge-approved',
                                                'disapproved' => 'badge-disapproved',
                                                'submitted', 'updated' => 'badge-submitted',
                                                default => 'badge-pending',
                                            };
                                        @endphp
                                        <span class="lgu-badge-status {{ $badgeClass }}" style="font-size: 0.7rem;">
                                            {{ ucfirst($doc->status) }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="lgu-empty-state">
                            <div class="lgu-empty-icon"><i class="mdi mdi-bell-off-outline"></i></div>
                            <p class="mb-0 font-weight-bold text-dark">No Recent Activity</p>
                            <small class="text-muted">Submissions and reviews will appear here in real-time.</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- RCSP Analytics Chart --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="lgu-panel-card">
                <div class="lgu-panel-header">
                    <div>
                        <h5 class="lgu-panel-title">
                            <i class="mdi mdi-chart-bar text-primary"></i>
                            <span>RCSP Barangay Progress Distribution</span>
                        </h5>
                        <p class="text-muted small mb-0 mt-1">Status distribution of RCSP priority barangays in <strong>{{ $municipalName }}</strong>.</p>
                    </div>
                </div>
                <div class="lgu-panel-body">
                    <div style="height: 290px; position: relative;">
                        <canvas id="rcspBarChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Document Submissions Overview Table --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="lgu-panel-card">
                <div class="lgu-panel-header">
                    <div>
                        <h5 class="lgu-panel-title">
                            <i class="mdi mdi-file-document-box-multiple text-primary"></i>
                            <span>Recent RCSP Document Submissions</span>
                        </h5>
                        <p class="text-muted small mb-0 mt-1">Track and audit incoming forms, phase verification, and LGU uploads.</p>
                    </div>
                </div>
                <div class="p-0">
                    <div class="lgu-table-wrapper">
                        <table class="lgu-table">
                            <thead>
                                <tr>
                                    <th>Phase &amp; Document</th>
                                    <th>RCSP Barangay</th>
                                    <th>Date &amp; Timestamp</th>
                                    <th>Verification Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentDocuments as $doc)
                                    @php
                                        $badgeClass = match ($doc->status) {
                                            'approved' => 'badge-approved',
                                            'disapproved' => 'badge-disapproved',
                                            'submitted', 'updated' => 'badge-submitted',
                                            default => 'badge-pending',
                                        };
                                        $iconStatus = match ($doc->status) {
                                            'approved' => 'mdi-check-circle',
                                            'disapproved' => 'mdi-close-circle',
                                            'submitted', 'updated' => 'mdi-clock-alert',
                                            default => 'mdi-help-circle',
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="lgu-activity-icon" style="width: 32px; height: 32px; font-size: 1rem;">
                                                    <i class="mdi mdi-file-check"></i>
                                                </div>
                                                <div>
                                                    <strong class="text-dark d-block" style="font-size: 0.88rem;">{{ $doc->phase?->name ?? 'Phase Submission' }}</strong>
                                                    <small class="text-muted">Form verification</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="font-weight-bold text-dark">{{ $doc->rcspBarangay?->barangay?->name ?? '—' }}</span>
                                        </td>
                                        <td>
                                            <span class="text-muted small d-block">{{ $doc->created_at?->format('d F Y') }}</span>
                                            <span class="text-muted" style="font-size: 0.75rem;">{{ $doc->created_at?->format('h:i A') }}</span>
                                        </td>
                                        <td>
                                            <span class="lgu-badge-status {{ $badgeClass }}">
                                                <i class="mdi {{ $iconStatus }}"></i>
                                                {{ ucfirst($doc->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            <i class="mdi mdi-folder-open-outline d-block text-muted mb-1" style="font-size: 2rem;"></i>
                                            No document records found yet for this municipality.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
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
                        'rgba(239, 68, 68, 0.85)',   // Pending (Red/Coral)
                        'rgba(217, 119, 6, 0.85)',   // Ongoing (Amber)
                        'rgba(5, 150, 105, 0.85)'    // Completed (Emerald)
                    ],
                    borderColor: [
                        '#ef4444',
                        '#d97706',
                        '#059669'
                    ],
                    borderWidth: 1.5,
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 64,
                    categoryPercentage: 0.5,
                    barPercentage: 0.6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleFont: { size: 13, weight: 'bold' },
                        bodyFont: { size: 12 },
                        padding: 10,
                        cornerRadius: 8
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            font: { size: 12, weight: '600' },
                            color: '#64748b'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f1f5f9',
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

