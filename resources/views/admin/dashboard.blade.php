@extends('layouts.skydash-v')
@section('title', 'Katuparan Center Dashboard')
@section('heading', 'Katuparan Center')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/katuparan-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/leaflet/leaflet.css') }}" />
@endpush

@section('content')
@php
    $totalRcsp = $rcspSummary['total'] ?? ($stats['rcsp_barangays'] ?? 0);
    $completedRcsp = $rcspSummary['completed'] ?? 0;
    $inProgressRcsp = $rcspSummary['in_progress'] ?? 0;
    $completedPercent = $totalRcsp > 0 ? round(($completedRcsp / $totalRcsp) * 100) : 0;

    $formTotal = $formStats['total'] ?? 0;
    $formApproved = $formStats['approved'] ?? 0;
    $formPending = $formStats['pending'] ?? ($stats['pending_forms'] ?? 0);
    $formDisapproved = $formStats['disapproved'] ?? 0;
    $formApprovalRate = $formTotal > 0 ? round(($formApproved / $formTotal) * 100) : 0;

    $implanTotal = $implanStats['total'] ?? 0;
    $implanVerified = $implanStats['verified'] ?? 0;
    $implanForVerification = $implanStats['for_verification'] ?? ($stats['for_verification'] ?? 0);
    $implanVerifiedRate = $implanTotal > 0 ? round(($implanVerified / $implanTotal) * 100) : 0;

    $userFullname = auth()->user()->name;
@endphp

<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    {{-- Executive Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">Good Day, {{ $userFullname }}</h1>
            <p class="sa-hero-subtitle">Executive summary of RCSP implementation, IMPLAN monitoring, and Davao del Sur coverage</p>
        </div>
        <div class="sa-header-chips">
            <a href="{{ route('admin.rcsp.index') }}" class="sa-header-chip">
                <i class="mdi mdi-file-check-outline"></i>
                <strong>{{ $stats['pending_forms'] ?? 0 }}</strong>
                <span>Pending Forms</span>
            </a>
            <a href="{{ route('admin.implan.index') }}" class="sa-header-chip">
                <i class="mdi mdi-clipboard-check-outline"></i>
                <strong>{{ $stats['for_verification'] ?? 0 }}</strong>
                <span>For Verification</span>
            </a>
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <span>{{ now()->format('M d, Y') }}</span>
            </span>
        </div>
    </div>

    {{-- Top Executive Report KPIs (4 Core Pillars) --}}
    <div class="sa-stat-grid">
        {{-- Pillar 1: RCSP Barangays --}}
        <div class="sa-stat-card sa-card-accent-primary">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-primary">
                        <i class="mdi mdi-home-map-marker"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-primary">{{ $completedPercent }}% completed</span>
                </div>
                <div class="sa-stat-title">RCSP Barangays</div>
                <div class="sa-stat-number" style="color: var(--sa-primary);">{{ $totalRcsp }}</div>
                <div class="sa-stat-hint">{{ $completedRcsp }} completed &middot; {{ $inProgressRcsp }} in progress</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-primary" style="width: {{ $completedPercent }}%;"></div>
            </div>
        </div>

        {{-- Pillar 2: RCSP Submissions --}}
        <div class="sa-stat-card sa-card-accent-amber">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-file-check-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-amber">{{ $stats['pending_forms'] ?? 0 }} pending</span>
                </div>
                <div class="sa-stat-title">RCSP Submissions</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ $formTotal }}</div>
                <div class="sa-stat-hint">{{ $formApproved }} approved &middot; {{ $formDisapproved }} returned</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-amber" style="width: {{ $formApprovalRate }}%;"></div>
            </div>
        </div>

        {{-- Pillar 3: Former Rebels & IMPLAN Coverage --}}
        <div class="sa-stat-card sa-card-accent-royal">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-royal">
                        <i class="mdi mdi-account-group-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-royal">{{ $implanTotal }} IMPLANs</span>
                </div>
                <div class="sa-stat-title">Former Rebels Registry</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ $stats['former_rebels'] ?? 0 }}</div>
                <div class="sa-stat-hint">{{ $implanForVerification }} for verification &middot; {{ $implanVerified }} verified</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-royal" style="width: {{ $implanTotal > 0 ? $implanVerifiedRate : (($stats['former_rebels'] ?? 0) > 0 ? 100 : 0) }}%;"></div>
            </div>
        </div>

        {{-- Pillar 4: Partner Agencies & Municipalities --}}
        <div class="sa-stat-card sa-card-accent-sky">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-domain"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-sky">{{ $stats['municipalities'] ?? 0 }} LGUs</span>
                </div>
                <div class="sa-stat-title">Partner Agencies</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ $stats['agencies'] ?? 0 }}</div>
                <div class="sa-stat-hint">Across {{ $stats['municipalities'] ?? 0 }} Davao del Sur localities</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-sky" style="width: {{ ($stats['agencies'] ?? 0) > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>
    </div>

    {{-- Balanced Row 1: RCSP Implementation Progress Chart & Regional Coverage Map --}}
    <div class="sa-analytics-grid">
        {{-- Left: RCSP Implementation Progress --}}
        <div class="sa-card">
            <div class="sa-card-header">
                <div class="sa-card-header-left">
                    <div class="sa-card-header-icon">
                        <i class="mdi mdi-chart-bar"></i>
                    </div>
                    <div>
                        <h3 class="sa-card-title">RCSP Implementation Progress</h3>
                        <p class="sa-card-subtitle">Completed vs. in-progress RCSP programs across {{ $municipalities->count() }} municipalities</p>
                    </div>
                </div>
                <div class="sa-chart-legend">
                    <span class="sa-chart-legend-item"><span class="sa-breakdown-dot" style="background: #002858;"></span>Completed</span>
                    <span class="sa-chart-legend-item"><span class="sa-breakdown-dot" style="background: #f8a000;"></span>In Progress</span>
                </div>
            </div>
            <div class="sa-card-body">
                <div class="sa-chart-container">
                    <canvas id="rcspProgressChart"
                            data-labels='@json($municipalities->pluck("name"))'
                            data-completed='@json($municipalities->pluck("recognized"))'
                            data-inprogress='@json($municipalities->pluck("in_progress"))'></canvas>
                </div>
            </div>
        </div>

        {{-- Right: Regional Coverage Map --}}
        <div class="sa-card">
            <div class="sa-card-header">
                <div class="sa-card-header-left">
                    <div class="sa-card-header-icon" style="background: var(--sa-amber-light); color: var(--sa-amber); border-color: rgba(248, 160, 0, 0.24);">
                        <i class="mdi mdi-map-marker-radius"></i>
                    </div>
                    <div>
                        <h3 class="sa-card-title">Regional Coverage Map</h3>
                        <p class="sa-card-subtitle">Davao del Sur RCSP barangay boundaries</p>
                    </div>
                </div>
                <a href="{{ route('admin.locations.index') }}" class="sa-stat-badge sa-badge-primary text-decoration-none">
                    View Locations
                </a>
            </div>
            <div class="sa-card-body">
                <div id="heroMapSearchSlot" class="katuparan-map-search-slot"></div>
                <div class="katuparan-map-frame">
                    <div id="heroMap"
                         data-geojson="{{ route('admin.boundaries') }}"
                         data-areas="{{ route('admin.area.data') }}"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2: Municipality Overview --}}
    <div class="sa-card mb-0">
        <div class="sa-card-header">
            <div class="sa-card-header-left">
                <div class="sa-card-header-icon" style="background: var(--sa-primary-light); color: var(--sa-primary); border-color: rgba(0, 40, 88, 0.16);">
                    <i class="mdi mdi-city"></i>
                </div>
                <div>
                    <h3 class="sa-card-title">Municipality Overview</h3>
                    <p class="sa-card-subtitle">RCSP barangay implementation breakdown across {{ $municipalities->count() }} localities</p>
                </div>
            </div>
            <span class="sa-stat-badge sa-badge-primary">{{ $totalRcsp }} barangays</span>
        </div>
        <div class="sa-card-body">
            <div class="municipality-grid">
                @foreach ($municipalities as $m)
                    @php
                        $mTotal = $m['total'] ?? 0;
                        $mCompleted = $m['recognized'] ?? 0;
                        $mPct = $mTotal > 0 ? round(($mCompleted / $mTotal) * 100) : 0;
                    @endphp
                    <div class="municipality-card">
                        <div class="municipality-header">
                            <div class="municipality-seal-box">
                                <img src="{{ asset('assets/LGUS/'.($m['seal'] ?? 'LGU.png')) }}"
                                     alt="{{ $m['name'] }}" class="municipality-seal"
                                     onerror="this.onerror=null;this.src='{{ asset('assets/LGUS/LGU.png') }}';">
                            </div>
                            <div class="municipality-info">
                                <h3>{{ $m['name'] }}</h3>
                                <span class="municipality-kind-badge">{{ $m['kind'] }}</span>
                            </div>
                        </div>
                        <div class="municipality-stats">
                            <div>
                                <div class="rcsp-count">{{ $mTotal }}</div>
                                <div class="rcsp-label">RCSP Barangays</div>
                                <div class="municipality-meta">{{ $mCompleted }} completed &middot; {{ $m['in_progress'] ?? 0 }} in progress</div>
                            </div>
                            <span class="sa-stat-badge sa-badge-primary">{{ $mPct }}%</span>
                        </div>
                        <div class="sa-mini-progress-track mt-2">
                            <div class="sa-mini-progress-fill" style="width: {{ $mPct }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@endpush
