@extends('layouts.skydash-v')
@section('title', config('shield.roles.mblrc.label').' Dashboard')
@section('heading', config('shield.roles.mblrc.label').' Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/vendors/leaflet/leaflet.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendors/leaflet/MarkerCluster.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendors/leaflet/MarkerCluster.Default.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/mblrc-dashboard.css') }}">
@endpush

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield mblrc-dashboard-container mblrc-reporting-dashboard"
     style="--program-not-started: #64748b; --program-ongoing: var(--sa-amber); --program-completed: #059669; --program-not-completed: #b91c1c;">
    <div class="sa-page-header">
        <h1 class="sa-hero-title mb-1">{{ config('shield.roles.mblrc.label') }}</h1>
        <a class="sa-header-btn-primary" href="{{ route('mblrc.fr.index') }}">
            <i class="mdi mdi-account-group"></i>
            <span>Former Rebels</span>
        </a>
    </div>

    <form method="get" action="{{ route('mblrc.dashboard') }}" class="mblrc-year-filter" aria-label="Dashboard reporting year">
        <label for="mblrc-reporting-year">Reporting Year</label>
        <select class="form-select form-select-sm" id="mblrc-reporting-year" name="chart_year">
            @foreach ($reportingYears as $year)
                <option value="{{ $year }}" @selected($reportingYear === $year)>{{ $year }}</option>
            @endforeach
        </select>
        <button class="sa-header-btn-primary" type="submit">Apply</button>
    </form>

    <div class="sa-stat-grid" data-allshield-summary-grid>
        @foreach ([
            'registered' => ['Registered Former Rebels', 'mdi-account-group', 'blue'],
            'ongoing' => ['Ongoing Reintegration', 'mdi-school', 'purple'],
            'completed' => ['Completed 3 Months', 'mdi-check-circle-outline', 'green'],
            'not_completed' => ['Not Completed', 'mdi-alert-circle-outline', 'red'],
        ] as $key => [$label, $icon, $tone])
            <div class="sa-stat-card" data-summary="{{ $key }}" data-allshield-summary="{{ $tone }}">
                <div class="sa-stat-header" data-summary-header>
                    <div class="sa-stat-icon-wrap" data-summary-icon>
                        <i class="mdi {{ $icon }}" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="sa-stat-title" data-summary-label>{{ $label }}</div>
                <div class="sa-stat-number" data-summary-value>{{ $stats[$key] === null ? 'Unavailable' : number_format($stats[$key]) }}</div>
                <div data-summary-note>
                    <p class="mb-0">{{ $reportingPeriod }}</p>
                    @if ($key === 'ongoing' && $stats[$key] === null)
                        <p class="mb-0 mt-1">Historical statuses were not retained.</p>
                    @elseif (in_array($key, ['completed', 'not_completed'], true))
                        <p class="mb-0 mt-1">Latest recorded outcomes</p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <section class="sa-card mb-4" aria-labelledby="program-analytics-heading">
        <header class="sa-card-header mblrc-chart-header">
            <div>
                <h2 class="sa-card-title" id="program-analytics-heading">
                    <i class="mdi mdi-chart-timeline-variant" aria-hidden="true"></i>
                    <span>Program Status Analytics</span>
                </h2>
                <p class="mblrc-chart-period" id="program-chart-period">{{ $reportingPeriod }}</p>
            </div>
            <a class="mblrc-chart-link" href="{{ route('mblrc.fr.index') }}" aria-label="See More: Former Rebels">See More</a>
        </header>
        <div class="sa-card-body">
            <p class="text-muted small mb-2" id="program-chart-description">Latest recorded program statuses by month.</p>
            <p class="text-muted small mb-2" id="program-chart-message" role="status" hidden></p>
            <div class="mblrc-chart-wrapper">
                <canvas id="programChart" role="img" aria-labelledby="program-analytics-heading" aria-describedby="program-chart-period program-chart-description"></canvas>
            </div>
        </div>
    </section>

    {{-- Location Map Card --}}
    <section class="sa-card mb-4" aria-labelledby="former-rebels-map-heading">
        <div class="sa-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="sa-card-title mb-0" id="former-rebels-map-heading">
                <i class="mdi mdi-map-marker-multiple" aria-hidden="true"></i>
                <span>Former Rebels Location Map</span>
            </h2>
            <div class="mblrc-map-controls">
                <div class="sa-search-box">
                    <i class="mdi mdi-magnify" aria-hidden="true"></i>
                    <input type="text" id="mapSearch" class="form-control" placeholder="Search by name" aria-label="Search Former Rebels on the map">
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
    </section>

    <section class="sa-card mblrc-attention" aria-labelledby="program-attention-heading">
        <header class="sa-card-header">
            <h2 class="sa-card-title" id="program-attention-heading">Cases Requiring Attention</h2>
        </header>
        <div class="sa-card-body">
            @if ($attention->isEmpty())
                <p class="text-muted mb-0">No cases requiring attention.</p>
            @else
                <div class="table-responsive" tabindex="0" role="region" aria-labelledby="program-attention-heading">
                    <table class="sa-table">
                        <thead>
                            <tr>
                                <th scope="col">Former Rebel Reference</th>
                                <th scope="col">Reintegration Status</th>
                                <th scope="col">Timing</th>
                                <th scope="col">Required Attention</th>
                                <th scope="col"><span class="visually-hidden">Profile</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attention as $case)
                                <tr data-attention-case>
                                    <td>{{ $case['reference'] }}</td>
                                    <td>{{ $case['status'] }}</td>
                                    <td>{{ $case['timing'] }}</td>
                                    <td>{{ $case['message'] }}</td>
                                    <td><a href="{{ $case['profile_url'] }}" aria-label="View {{ $case['reference'] }}">View</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <div id="mblrcData" data-analytics="{{ route('mblrc.analytics', ['chart_year' => $reportingYear]) }}" hidden></div>
</div>
@endsection
