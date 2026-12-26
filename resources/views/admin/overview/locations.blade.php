@extends('layouts.skydash-v')
@section('title', 'Locations')
@section('heading', 'Retooled Community Support Program Locations & Geographic Information System Coverage')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/vendors/leaflet/leaflet.css') }}" />
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/locations-overview.css') }}">
@endpush

@php
    $totalMunicipalities = count($municipalities);
    $totalBarangays = $municipalities->sum(fn ($m) => $m['barangays']->count());
    $totalBeneficiaries = count($frPoints);

    $statusCounts = [
        'Active' => 0,
        'Reintegrated' => 0,
        'Under Review' => 0,
        'Inactive' => 0,
    ];

    foreach ($frPoints as $p) {
        $st = $p['status'] ?? 'Active';
        if (isset($statusCounts[$st])) {
            $statusCounts[$st]++;
        } else {
            $statusCounts['Active']++;
        }
    }

    $activeReintegrated = $statusCounts['Active'] + $statusCounts['Reintegrated'];
    $activePct = $totalBeneficiaries > 0 ? round(($activeReintegrated / $totalBeneficiaries) * 100) : 0;

    $allBarangays = $municipalities->flatMap(fn ($m) => $m['barangays']);
    $avgOverallProgress = $allBarangays->isNotEmpty() ? round($allBarangays->avg('progress')) : 0;

    $seals = [
        'Digos City' => 'digos.png',
        'Digos' => 'digos.png',
        'Kiblawan' => 'kiblawan.png',
        'Magsaysay' => 'magsaysay.png',
        'Malalag' => 'malalag.png',
        'Hagonoy' => 'hagonoy.png',
        'Bansalan' => 'bansalan.png',
        'Matanao' => 'matanao.png',
        'Padada' => 'padada.jpg',
        'Sulop' => 'sulop.png',
        'Santa Cruz' => 'sta cruz.png',
        'Sta. Cruz' => 'sta cruz.png',
        'Sta Cruz' => 'sta cruz.png',
    ];
@endphp

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">Retooled Community Support Program Locations &amp; Geographic Information System Coverage</h1>
            <p class="sa-hero-subtitle">Spatial distribution of geotagged Former Rebels and Retooled Community Support Program priority barangays across Davao del Sur</p>
        </div>
        <div class="sa-header-chips">
            <span class="sa-header-chip">
                <i class="mdi mdi-city-variant-outline"></i>
                <strong>{{ number_format($totalMunicipalities) }}</strong>
                <span>Municipalities</span>
            </span>
            <span class="sa-header-chip">
                <i class="mdi mdi-map-marker-multiple"></i>
                <strong>{{ number_format($totalBarangays) }}</strong>
                <span>Barangays</span>
            </span>
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <span>{{ number_format($totalBeneficiaries) }} Geotagged</span>
            </span>
        </div>
    </div>

    {{-- Top Operational Metrics (4 Pillars) --}}
    <div class="sa-stat-grid">
        <div class="sa-stat-card sa-card-accent-primary">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-primary">
                        <i class="mdi mdi-city"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-primary">Davao del Sur</span>
                </div>
                <div class="sa-stat-title">Municipalities</div>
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
                        <i class="mdi mdi-map-marker-multiple"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-royal">{{ $avgOverallProgress }}% avg</span>
                </div>
                <div class="sa-stat-title">Retooled Community Support Program Priority Barangays</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ number_format($totalBarangays) }}</div>
                <div class="sa-stat-hint">Average phase completion across Local Government Units</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-royal" style="width: {{ $avgOverallProgress }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-sky">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-account-group"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-sky">Geographic Information System Markers</span>
                </div>
                <div class="sa-stat-title">Mapped Beneficiaries</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ number_format($totalBeneficiaries) }}</div>
                <div class="sa-stat-hint">With recorded placement coordinates</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-sky" style="width: {{ $totalBeneficiaries > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-amber">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-shield-check-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-amber">{{ $activePct }}% of mapped</span>
                </div>
                <div class="sa-stat-title">Active &amp; Reintegrated</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ number_format($activeReintegrated) }}</div>
                <div class="sa-stat-hint">{{ $statusCounts['Active'] }} active &middot; {{ $statusCounts['Reintegrated'] }} reintegrated</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-amber" style="width: {{ $activePct }}%;"></div>
            </div>
        </div>
    </div>

    {{-- GIS Operational Map Card --}}
    <div class="sa-card">
        <div class="sa-card-header">
            <div class="sa-card-header-left">
                <div class="sa-card-header-icon">
                    <i class="mdi mdi-crosshairs-gps"></i>
                </div>
                <div>
                    <h3 class="sa-card-title">Geographic Information System (GIS) Monitoring</h3>
                    <p class="sa-card-subtitle">Live spatial distribution of geotagged Former Rebels and operational areas</p>
                </div>
            </div>
            <button type="button" class="sa-btn-clear" id="btnResetMap">
                <i class="mdi mdi-refresh"></i>
                <span>Reset View</span>
            </button>
        </div>
        <div class="sa-card-body">
            <div class="gis-map-canvas-wrap">
                <div id="locationsMap"></div>

                {{-- Floating Map Legend --}}
                <div class="map-floating-legend">
                    <div class="gis-legend-item">
                        <span class="gis-legend-dot dot-active"></span>
                        <span>Active ({{ $statusCounts['Active'] }})</span>
                    </div>
                    <div class="gis-legend-item">
                        <span class="gis-legend-dot dot-reintegrated"></span>
                        <span>Reintegrated ({{ $statusCounts['Reintegrated'] }})</span>
                    </div>
                    <div class="gis-legend-item">
                        <span class="gis-legend-dot dot-review"></span>
                        <span>Under Review ({{ $statusCounts['Under Review'] }})</span>
                    </div>
                    <div class="gis-legend-item">
                        <span class="gis-legend-dot dot-inactive"></span>
                        <span>Inactive ({{ $statusCounts['Inactive'] }})</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Municipality & RCSP Barangay Directory Card --}}
    <div class="sa-card mb-0">
        <div class="sa-card-header">
            <div class="sa-card-header-left">
                <div class="sa-card-header-icon" style="background: var(--sa-amber-light); color: var(--sa-amber); border-color: rgba(248, 160, 0, 0.24);">
                    <i class="mdi mdi-home-map-marker"></i>
                </div>
                <div>
                    <h3 class="sa-card-title">Municipality &amp; Priority Barangay Coverage</h3>
                    <p class="sa-card-subtitle">Operational implementation phase progress across covered local government units</p>
                </div>
            </div>
            <div class="sa-search-box" style="width: 300px;">
                <i class="mdi mdi-magnify"></i>
                <input type="text" id="muniFilterInput" placeholder="Filter municipality or barangay..." autocomplete="off">
            </div>
        </div>

        <div class="sa-card-body">
            <div class="loc-muni-list" id="muniCardsContainer">
                @forelse ($municipalities as $m)
                    @php
                        $bCount = $m['barangays']->count();
                        $avgProgress = $bCount > 0 ? round($m['barangays']->avg('progress')) : 0;
                        $sealFile = $seals[$m['name']] ?? null;
                    @endphp
                    <div class="loc-muni-block muni-search-item" data-search-text="{{ strtolower($m['name'] . ' ' . $m['barangays']->pluck('barangay.name')->implode(' ')) }}">
                        <div class="loc-muni-header">
                            <div class="loc-muni-name-wrap">
                                <div class="loc-muni-seal">
                                    @if ($sealFile)
                                        <img src="{{ asset('assets/LGUS/'.$sealFile) }}"
                                             alt="{{ $m['name'] }}"
                                             onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'mdi mdi-city-variant-outline\'></i>';">
                                    @else
                                        <i class="mdi mdi-city-variant-outline"></i>
                                    @endif
                                </div>
                                <div>
                                    <h4 class="loc-muni-title">{{ $m['name'] }}</h4>
                                    <div class="loc-muni-sub">Davao del Sur &middot; {{ $bCount }} Priority {{ Str::plural('Barangay', $bCount) }}</div>
                                </div>
                            </div>
                            <div class="loc-muni-progress-wrap">
                                <div class="loc-muni-avg-box d-none d-sm-block">
                                    <div class="loc-muni-avg-label">{{ $avgProgress }}% Average Completion</div>
                                    <div class="sa-mini-progress-track">
                                        <div class="sa-mini-progress-fill" style="width: {{ $avgProgress }}%;"></div>
                                    </div>
                                </div>
                                <span class="sa-stat-badge sa-badge-primary">{{ $bCount }} {{ Str::plural('Barangay', $bCount) }}</span>
                            </div>
                        </div>

                        <div class="loc-barangays-grid">
                            @foreach ($m['barangays'] as $b)
                                @php
                                    $bName = $b->barangay?->name ?? 'Barangay #'.$b->barangay_id;
                                    $phase = $b->current_phase ?? 0;
                                    $progress = $b->progress ?? 0;
                                    $phaseLabel = match((int)$phase) {
                                        0 => 'P0 · Immersion',
                                        1 => 'P1 · Assessment',
                                        2 => 'P2 · Formulation',
                                        3 => 'P3 · Implementation',
                                        4 => 'P4 · Monitoring',
                                        5 => 'P5 · Completed',
                                        default => 'P'.$phase,
                                    };
                                    $phaseClass = 'phase-p' . min(5, max(0, (int)$phase));
                                @endphp
                                <a href="{{ route('admin.rcsp.show', $b->id) }}" class="barangay-node-card">
                                    <div class="barangay-node-top">
                                        <h5 class="barangay-node-name">{{ $bName }}</h5>
                                        <span class="barangay-phase-badge {{ $phaseClass }}">{{ $phaseLabel }}</span>
                                    </div>
                                    <div>
                                        <div class="sa-mini-progress-track">
                                            <div class="sa-mini-progress-fill" style="width: {{ $progress }}%;"></div>
                                        </div>
                                        <div class="barangay-progress-label">
                                            <span>Phase {{ $phase }}/5</span>
                                            <span>{{ $progress }}% Complete</span>
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="sa-empty-state">
                        <div class="sa-empty-icon"><i class="mdi mdi-map-marker-off"></i></div>
                        <div class="sa-empty-title">No Retooled Community Support Program Locations Assigned</div>
                        <p class="sa-empty-subtitle">No Retooled Community Support Program priority barangays are currently registered in the system.</p>
                    </div>
                @endforelse
            </div>

            <div class="sa-empty-state d-none" id="muniEmptyState">
                <div class="sa-empty-icon"><i class="mdi mdi-magnify"></i></div>
                <div class="sa-empty-title">No Matching Municipalities or Barangays</div>
                <p class="sa-empty-subtitle">Try another municipality or barangay name.</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    if (typeof L === 'undefined') return;

    const map = L.map('locationsMap', { zoomControl: false }).setView([6.7497, 125.3572], 10);
    L.control.zoom({ position: 'bottomright' }).addTo(map);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    setTimeout(() => map.invalidateSize(), 250);

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const points = @json($frPoints);
    const colors = {
        'Active': '#002858',
        'Reintegrated': '#0b4da2',
        'Under Review': '#f8a000',
        'Inactive': '#64748b'
    };

    const badgeClasses = {
        'Active': 'badge-active',
        'Reintegrated': 'badge-reintegrated',
        'Under Review': 'badge-review',
        'Inactive': 'badge-inactive'
    };

    const bounds = [];

    points.forEach(p => {
        const st = p.status || 'Active';
        const c = colors[st] || '#002858';
        const badgeCls = badgeClasses[st] || 'badge-active';

        const marker = L.circleMarker([p.lat, p.lng], {
            radius: 7,
            color: '#ffffff',
            fillColor: c,
            fillOpacity: 0.92,
            weight: 2
        });

        const popupContent = `
            <div class="gis-popup-card">
                <div class="gis-popup-header">
                    <span class="gis-popup-name">${escapeHtml(p.name)}</span>
                    <span class="gis-popup-badge ${badgeCls}">${escapeHtml(st)}</span>
                </div>
                <p class="gis-popup-address">
                    <i class="mdi mdi-map-marker" style="color: #0b4da2; font-size: 1rem;"></i>
                    <span>${escapeHtml(p.address || 'Location Coordinates Logged')}</span>
                </p>
                <div class="gis-popup-coords">
                    Lat: ${Number(p.lat).toFixed(5)} &bull; Lng: ${Number(p.lng).toFixed(5)}
                </div>
            </div>
        `;

        marker.bindPopup(popupContent).addTo(map);
        bounds.push([p.lat, p.lng]);
    });

    if (bounds.length) {
        map.fitBounds(bounds, { padding: [50, 50] });
    }

    const btnReset = document.getElementById('btnResetMap');
    if (btnReset) {
        btnReset.addEventListener('click', () => {
            if (bounds.length) {
                map.fitBounds(bounds, { padding: [50, 50] });
            } else {
                map.setView([6.7497, 125.3572], 10);
            }
        });
    }

    const filterInput = document.getElementById('muniFilterInput');
    const searchItems = document.querySelectorAll('.muni-search-item');
    const emptyState = document.getElementById('muniEmptyState');

    if (filterInput) {
        filterInput.addEventListener('input', function (e) {
            const term = e.target.value.toLowerCase().trim();
            let visible = 0;

            searchItems.forEach(function (item) {
                const text = item.getAttribute('data-search-text') || '';
                const match = !term || text.includes(term);
                item.classList.toggle('d-none', !match);
                if (match) visible++;
            });

            if (emptyState) {
                emptyState.classList.toggle('d-none', visible > 0 || searchItems.length === 0);
            }
        });
    }
})();
</script>
@endpush
