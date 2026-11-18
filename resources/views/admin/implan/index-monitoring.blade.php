@extends('layouts.skydash-h')
@section('title', 'IMPLAN Monitoring')
@section('heading', 'IMPLAN Monitoring')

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
@endphp

@section('content')
<div class="implan-monitoring-wrapper">
    {{-- Clean Executive Page Header --}}
    <div class="implan-page-header">
        <div class="implan-header-content">
            <div class="implan-header-icon">
                <i class="mdi mdi-city-variant-outline"></i>
            </div>
            <div>
                <h1 class="implan-title">IMPLAN Monitoring &amp; Municipal Directory</h1>
                <p class="implan-subtitle">
                    Read-only official Implementation Plan (IMPLAN) submissions grouped by municipality across Davao del Sur.
                </p>
            </div>
        </div>

        <div class="implan-search-wrap">
            <i class="mdi mdi-magnify"></i>
            <input type="text" id="muniSearchInput" class="implan-search-input" placeholder="Search municipality or city..." autocomplete="off">
        </div>
    </div>

    {{-- Top Executive KPI Summary Cards --}}
    <div class="row mb-4">
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="implan-stat-card stat-primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="implan-stat-value">{{ number_format($totalMunicipalities) }}</div>
                        <div class="implan-stat-label">Municipalities &amp; City</div>
                    </div>
                    <div class="implan-stat-icon-wrap icon-primary">
                        <i class="mdi mdi-city"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="implan-stat-card stat-indigo">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="implan-stat-value">{{ number_format($totalSubmittedRows) }}</div>
                        <div class="implan-stat-label">Total Submitted Rows</div>
                    </div>
                    <div class="implan-stat-icon-wrap icon-indigo">
                        <i class="mdi mdi-file-document-box-multiple"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="implan-stat-card stat-emerald">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="implan-stat-value">{{ number_format($activeLGUs) }}</div>
                        <div class="implan-stat-label">Active Submissions</div>
                    </div>
                    <div class="implan-stat-icon-wrap icon-emerald">
                        <i class="mdi mdi-check-circle-outline"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="implan-stat-card stat-amber">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="implan-stat-value">{{ number_format($pendingLGUs) }}</div>
                        <div class="implan-stat-label">Pending LGUs</div>
                    </div>
                    <div class="implan-stat-icon-wrap icon-amber">
                        <i class="mdi mdi-clock-outline"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Municipality Cards Grid --}}
    <div class="row" id="muniGridContainer">
        @forelse ($municipalities as $municipality)
            @php
                $name = trim($municipality->name);
                $isCity = str_contains(strtolower($name), 'digos');
                $rowCount = (int) ($counts[$municipality->id] ?? 0);
                $sealImg = $seals[$name] ?? 'LGU.png';
            @endphp
            <div class="col-md-6 col-xl-4 mb-4 muni-grid-item" data-name="{{ strtolower($name) }}">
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
                        <span>Open Official IMPLAN</span>
                        <i class="mdi mdi-arrow-right"></i>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="muni-empty-search">
                    <div class="muni-empty-icon">
                        <i class="mdi mdi-city"></i>
                    </div>
                    <h4 class="font-weight-bold text-dark mb-1">No Municipalities Found</h4>
                    <p class="text-muted small mb-0">There are currently no municipality records registered in the system.</p>
                </div>
            </div>
        @endforelse

        {{-- Dynamic Search Empty State --}}
        <div class="col-12 d-none" id="muniNoMatchState">
            <div class="muni-empty-search">
                <div class="muni-empty-icon">
                    <i class="mdi mdi-magnify-close"></i>
                </div>
                <h4 class="font-weight-bold text-dark mb-1">No Matching Municipalities</h4>
                <p class="text-muted small mb-0">No municipalities match your search keywords.</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/implan-monitoring.css') }}">
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('muniSearchInput');
        const muniItems = document.querySelectorAll('.muni-grid-item');
        const noMatchState = document.getElementById('muniNoMatchState');

        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                const term = e.target.value.toLowerCase().trim();
                let matchCount = 0;

                muniItems.forEach(function(item) {
                    const name = item.getAttribute('data-name') || '';
                    if (!term || name.includes(term)) {
                        item.style.display = '';
                        matchCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });

                if (noMatchState) {
                    if (matchCount === 0 && muniItems.length > 0) {
                        noMatchState.classList.remove('d-none');
                    } else {
                        noMatchState.classList.add('d-none');
                    }
                }
            });
        }
    });
</script>
@endpush
