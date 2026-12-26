@extends('layouts.skydash-v')
@section('title', 'Implementation Plan Monitoring')
@section('heading', 'Implementation Plan Monitoring')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/implan-monitoring.css') }}">
@endpush

@php
    $seals = [
        'Digos City' => 'digos.png',
        'Digos'      => 'digos.png',
        'Kiblawan'   => 'kiblawan.png',
        'Magsaysay'  => 'magsaysay.png',
        'Malalag'    => 'malalag.png',
        'Hagonoy'    => 'hagonoy.png',
        'Bansalan'   => 'bansalan.png',
        'Matanao'    => 'matanao.png',
        'Padada'     => 'padada.jpg',
        'Sulop'      => 'sulop.png',
        'Santa Cruz' => 'sta cruz.png',
        'Sta. Cruz'  => 'sta cruz.png',
        'Sta Cruz'   => 'sta cruz.png',
    ];

    $totalMunicipalities = $municipalities->count();
    $totalSubmittedRows  = $counts->sum();
    $activeLGUs          = $counts->filter(fn ($c) => $c > 0)->count();
    $pendingLGUs         = max(0, $totalMunicipalities - $activeLGUs);

    $activePct  = $totalMunicipalities > 0 ? round(($activeLGUs / $totalMunicipalities) * 100) : 0;
    $pendingPct = $totalMunicipalities > 0 ? round(($pendingLGUs / $totalMunicipalities) * 100) : 0;
@endphp

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">Implementation Plan Monitoring &amp; Municipal Directory</h1>
            <p class="sa-hero-subtitle">Read-only official Implementation Plan (IMPLAN) submissions grouped by municipality across Davao del Sur</p>
        </div>
        <div class="sa-header-chips">
            <span class="sa-header-chip">
                <i class="mdi mdi-file-document-box-multiple-outline"></i>
                <strong>{{ number_format($totalSubmittedRows) }}</strong>
                <span>Submitted Rows</span>
            </span>
            <span class="sa-header-chip">
                <i class="mdi mdi-city-variant-outline"></i>
                <strong>{{ number_format($activeLGUs) }}/{{ number_format($totalMunicipalities) }}</strong>
                <span>Active Local Government Units</span>
            </span>
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <span>{{ now()->format('M d, Y') }}</span>
            </span>
        </div>
    </div>

    {{-- Top Executive KPI Summary Cards (4 Pillars) --}}
    <div class="sa-stat-grid">
        <div class="sa-stat-card sa-card-accent-primary">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-primary">
                        <i class="mdi mdi-city"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-primary">Davao del Sur</span>
                </div>
                <div class="sa-stat-title">Municipalities &amp; City</div>
                <div class="sa-stat-number" style="color: var(--sa-primary);">{{ number_format($totalMunicipalities) }}</div>
                <div class="sa-stat-hint">Covered local government units</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-primary" style="width: {{ $totalMunicipalities > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-royal">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-royal">
                        <i class="mdi mdi-file-document-box-multiple-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-royal">Official Sheet</span>
                </div>
                <div class="sa-stat-title">Total Submitted Rows</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ number_format($totalSubmittedRows) }}</div>
                <div class="sa-stat-hint">Submitted Implementation Plan line items</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-royal" style="width: {{ $totalSubmittedRows > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-sky">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-check-circle-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-sky">{{ $activePct }}% of Local Government Units</span>
                </div>
                <div class="sa-stat-title">Active Submissions</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ number_format($activeLGUs) }}</div>
                <div class="sa-stat-hint">Local Government Units with submitted Implementation Plans</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-sky" style="width: {{ $activePct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-amber">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-clock-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-amber">{{ $pendingPct }}% awaiting</span>
                </div>
                <div class="sa-stat-title">Pending Local Government Units</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ number_format($pendingLGUs) }}</div>
                <div class="sa-stat-hint">Without submitted Implementation Plan rows</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-amber" style="width: {{ $pendingPct }}%;"></div>
            </div>
        </div>
    </div>

    {{-- Main Directory Card --}}
    <div class="sa-card mb-0">
        <div class="sa-card-header">
            <div class="sa-card-header-left">
                <div class="sa-card-header-icon">
                    <i class="mdi mdi-city-variant-outline"></i>
                </div>
                <div>
                    <h3 class="sa-card-title">Municipality Implementation Plan Directory</h3>
                    <p class="sa-card-subtitle">Select a municipality or component city to view its official Implementation Plan sheet and supporting records</p>
                </div>
            </div>

            <div class="sa-search-box" style="width: 300px;">
                <i class="mdi mdi-magnify"></i>
                <input type="text" id="muniSearchInput" placeholder="Search municipality or city..." autocomplete="off">
            </div>
        </div>

        <div class="sa-card-body">
            @if ($municipalities->isNotEmpty())
                <div class="implan-muni-grid" id="muniGridContainer">
                    @foreach ($municipalities as $municipality)
                        @php
                            $name = trim($municipality->name);
                            $isCity = str_contains(strtolower($name), 'digos');
                            $rowCount = (int) ($counts[$municipality->id] ?? 0);
                            $sealImg = $seals[$name] ?? 'LGU.png';
                        @endphp
                        <div class="muni-grid-item" data-name="{{ strtolower($name) }}">
                            <div class="municipality-implan-card">
                                <div>
                                    <div class="muni-card-top">
                                        <div class="muni-seal-container" title="{{ $name }} Official Seal">
                                            <img src="{{ asset('assets/LGUS/' . $sealImg) }}"
                                                 alt="{{ $name }} Seal"
                                                 class="muni-seal-img"
                                                 onerror="this.onerror=null;this.src='{{ asset('assets/LGUS/LGU.png') }}';">
                                        </div>
                                        <div class="muni-info-wrap">
                                            <h3 class="muni-name">{{ $name }}</h3>
                                            <span class="muni-type-badge {{ $isCity ? 'city' : '' }}">
                                                <i class="mdi {{ $isCity ? 'mdi-domain' : 'mdi-city' }}"></i>
                                                <span>{{ $isCity ? 'Component City' : 'Municipality' }}</span>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="muni-metrics-bar">
                                        <span class="muni-metric-label">
                                            <i class="mdi mdi-table-large"></i> Submissions
                                        </span>
                                        <span class="muni-submission-pill {{ $rowCount > 0 ? 'active' : 'empty' }}">
                                            <span class="pill-dot"></span>
                                            <span>{{ $rowCount }} {{ Str::plural('Submitted Row', $rowCount) }}</span>
                                        </span>
                                    </div>
                                </div>

                                <a href="{{ route('admin.implan.municipality', $municipality) }}" class="muni-action-btn">
                                    <span>Open Official Implementation Plan</span>
                                    <i class="mdi mdi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="sa-empty-state d-none" id="muniNoMatchState">
                    <div class="sa-empty-icon"><i class="mdi mdi-magnify"></i></div>
                    <div class="sa-empty-title">No Matching Municipalities</div>
                    <p class="sa-empty-subtitle">No municipalities match your search keywords.</p>
                </div>
            @else
                <div class="sa-empty-state">
                    <div class="sa-empty-icon"><i class="mdi mdi-city"></i></div>
                    <div class="sa-empty-title">No Municipalities Found</div>
                    <p class="sa-empty-subtitle">There are currently no municipality records registered in the system.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('muniSearchInput');
        const muniItems = document.querySelectorAll('.muni-grid-item');
        const noMatchState = document.getElementById('muniNoMatchState');

        if (searchInput) {
            searchInput.addEventListener('input', function (e) {
                const term = e.target.value.toLowerCase().trim();
                let matchCount = 0;

                muniItems.forEach(function (item) {
                    const name = item.getAttribute('data-name') || '';
                    const match = !term || name.includes(term);
                    item.classList.toggle('d-none', !match);
                    if (match) matchCount++;
                });

                if (noMatchState) {
                    noMatchState.classList.toggle('d-none', !(matchCount === 0 && muniItems.length > 0));
                }
            });
        }
    });
</script>
@endpush
