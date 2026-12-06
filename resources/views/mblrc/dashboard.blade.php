@extends('layouts.skydash-v')
@section('title', 'MBLRC Dashboard')
@section('heading', 'MBLRC Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/vendors/leaflet/leaflet.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendors/leaflet/MarkerCluster.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendors/leaflet/MarkerCluster.Default.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/mblrc-dashboard.css') }}">
@endpush

@php
    $registeredCount = (int) ($stats['registered'] ?? 0);
    $activeCount = (int) ($stats['active'] ?? 0);
    $completedCount = (int) ($stats['completed'] ?? 0);
    $reintegratedCount = (int) ($stats['reintegrated'] ?? 0);
    $notStartedCount = (int) ($stats['not_started'] ?? 0);
    $ongoingCount = (int) ($stats['ongoing'] ?? 0);
@endphp

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield mblrc-dashboard-container">
    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title mb-1">Welcome Mindanao Baptist Rural Learning Center</h1>
            <p class="sa-hero-subtitle">
                You have <strong>{{ $notStartedCount }}</strong> not-started {{ \Illuminate\Support\Str::plural('program', $notStartedCount) }}.
            </p>
        </div>

        <div class="sa-header-chips">
            <div class="dropdown mblrc-period-dropdown">
                <button class="mblrc-hero-btn-outline dropdown-toggle"
                        type="button"
                        id="dropdownMenuDate2"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                    <i class="mdi mdi-calendar"></i>
                    <span>Today ({{ now()->format('d M Y') }})</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownMenuDate2">
                    <a class="dropdown-item" href="#">January - March</a>
                    <a class="dropdown-item" href="#">March - June</a>
                    <a class="dropdown-item" href="#">June - August</a>
                    <a class="dropdown-item" href="#">August - November</a>
                </div>
            </div>
            <a class="sa-header-btn-primary" href="{{ route('mblrc.fr.index') }}">
                <i class="mdi mdi-account-group"></i>
                <span>Former Rebels</span>
            </a>
        </div>
    </div>

    {{-- Top 4 Headline KPI Cards --}}
    <div class="sa-stat-grid">
        <div class="sa-stat-card sa-card-accent-primary">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-primary">
                        <i class="mdi mdi-account-group"></i>
                    </div>
                </div>
                <div class="sa-stat-title">Total Registered Former Rebels</div>
                <div class="sa-stat-number" style="color: var(--sa-primary);">{{ number_format($registeredCount) }}</div>
                <div class="sa-stat-hint">As of {{ $asOf['registered'] }}</div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-amber">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-school"></i>
                    </div>
                </div>
                <div class="sa-stat-title">Total Enrolled in Program</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ number_format($activeCount) }}</div>
                <div class="sa-stat-hint">As of {{ $asOf['enrolled'] }}</div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-sky">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-trophy-outline"></i>
                    </div>
                </div>
                <div class="sa-stat-title">Total Completed 3-Month Program</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ number_format($completedCount) }}</div>
                <div class="sa-stat-hint">As of {{ $asOf['completed'] }}</div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-royal">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-royal">
                        <i class="mdi mdi-home-outline"></i>
                    </div>
                </div>
                <div class="sa-stat-title">Total Former Rebels Reintegrated</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ number_format($reintegratedCount) }}</div>
                <div class="sa-stat-hint">As of {{ $asOf['reintegrated'] }}</div>
            </div>
        </div>
    </div>

    {{-- Secondary Program Status Strip --}}
    <div class="mblrc-strip-grid">
        <div class="sa-stat-card sa-card-accent-sky mblrc-compact-card">
            <div class="mblrc-compact-row">
                <div>
                    <div class="sa-stat-title">Not-Started Program</div>
                    <div class="sa-stat-number mb-0" style="color: var(--sa-sky);">{{ number_format($notStartedCount) }}</div>
                </div>
                <div class="sa-stat-icon-wrap sa-icon-sky">
                    <i class="mdi mdi-pause-circle-outline"></i>
                </div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-amber mblrc-compact-card">
            <div class="mblrc-compact-row">
                <div>
                    <div class="sa-stat-title">On-going Program</div>
                    <div class="sa-stat-number mb-0" style="color: var(--sa-amber);">{{ number_format($ongoingCount) }}</div>
                </div>
                <div class="sa-stat-icon-wrap sa-icon-amber">
                    <i class="mdi mdi-play-circle-outline"></i>
                </div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-primary mblrc-compact-card">
            <div class="mblrc-compact-row">
                <div>
                    <div class="sa-stat-title mb-2">Quick Actions</div>
                    <a href="{{ route('mblrc.fr.index') }}" class="mblrc-quick-btn">
                        <i class="mdi mdi-eye-outline"></i>
                        <span>View All</span>
                    </a>
                </div>
                <div class="sa-stat-icon-wrap sa-icon-primary">
                    <i class="mdi mdi-flash-outline"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Analytics Charts --}}
    <div class="mblrc-charts-grid">
        <div class="sa-card h-100">
            <div class="sa-card-header">
                <h2 class="sa-card-title">
                    <i class="mdi mdi-chart-timeline-variant"></i>
                    <span>Program Status Analytics</span>
                </h2>
            </div>
            <div class="sa-card-body">
                <div class="mblrc-chart-wrapper">
                    <canvas id="programChart"></canvas>
                </div>
            </div>
        </div>

        <div class="sa-card h-100">
            <div class="sa-card-header">
                <h2 class="sa-card-title">
                    <i class="mdi mdi-chart-areaspline"></i>
                    <span>Overall Statistics</span>
                </h2>
            </div>
            <div class="sa-card-body">
                <div class="mblrc-chart-wrapper">
                    <canvas id="overallChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Location Map Card --}}
    <div class="sa-card">
        <div class="sa-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="sa-card-title mb-0">
                <i class="mdi mdi-map-marker-multiple"></i>
                <span>Former Rebels Location Map</span>
            </h2>
            <div class="mblrc-map-controls">
                <div class="sa-search-box">
                    <i class="mdi mdi-magnify"></i>
                    <input type="text" id="mapSearch" class="form-control" placeholder="Search rebel name..." aria-label="Search former rebel on map">
                </div>
                <select id="mapStatusFilter" class="form-select mblrc-map-filter-select" aria-label="Filter map pins by status">
                    <option value="">All Statuses</option>
                    <option value="Not-Started">Not-Started</option>
                    <option value="On-going">On-going</option>
                    <option value="Completed">Completed</option>
                </select>
            </div>
        </div>
        <div class="sa-card-body">
            <div id="frMap" data-locations="{{ route('mblrc.fr.locations') }}"></div>
        </div>
    </div>

    <div id="mblrcData" data-analytics="{{ route('mblrc.analytics') }}" hidden></div>
</div>
@endsection
