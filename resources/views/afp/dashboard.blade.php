@extends('layouts.skydash-v')
@section('title', 'Dashboard')
@section('heading', 'Armed Forces of the Philippines')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    .afp-dash {
        width: 100%;
        max-width: none;
        margin: 0;
        padding-bottom: 2.25rem;
    }

    .afp-hero {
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

    .afp-hero-left {
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 0;
    }

    .afp-hero-icon {
        width: 50px;
        height: 50px;
        border-radius: 13px;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.22);
        color: #002858;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }

    .afp-eyebrow {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #d98200;
        margin-bottom: 0.15rem;
    }

    .afp-hero-title {
        font-size: 1.38rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        letter-spacing: -0.02em;
    }

    .afp-hero-sub {
        font-size: 0.83rem;
        color: #475569;
        margin: 0.2rem 0 0;
        max-width: 680px;
    }

    .afp-hero-actions {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
    }

    .afp-date-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.5rem 0.88rem;
        font-size: 0.8rem;
        font-weight: 700;
        color: #475569;
    }

    .afp-btn-navy {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #002858;
        color: #ffffff;
        border: 1.5px solid #002858;
        border-radius: 10px;
        padding: 0.54rem 1.15rem;
        font-size: 0.83rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .afp-btn-navy:hover {
        background: #0b4da2;
        border-color: #0b4da2;
        color: #ffffff;
        text-decoration: none;
    }

    .afp-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1.1rem;
        margin-bottom: 1.25rem;
    }

    .afp-kpi-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        padding: 1.1rem 1.3rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }

    .afp-kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3.5px;
    }

    .afp-kpi-card.accent-emerald::before { background: linear-gradient(90deg, #059669, #10b981); }
    .afp-kpi-card.accent-navy::before { background: linear-gradient(90deg, #002858, #0b4da2); }
    .afp-kpi-card.accent-gold::before { background: linear-gradient(90deg, #d98200, #f59e0b); }

    .afp-kpi-label {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 0.25rem;
    }

    .afp-kpi-value {
        font-size: 1.85rem;
        font-weight: 800;
        line-height: 1.1;
        color: #002858;
    }

    .afp-kpi-sub {
        font-size: 0.76rem;
        color: #64748b;
        margin-top: 0.2rem;
    }

    .afp-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        flex-shrink: 0;
    }

    .afp-panel {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .afp-panel-header {
        padding: 0.95rem 1.3rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.65rem;
    }

    .afp-panel-title {
        font-size: 0.95rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .afp-panel-title i {
        color: #0b4da2;
        font-size: 1.15rem;
    }

    .afp-muni-scroll {
        padding: 1rem;
        max-height: 580px;
        overflow-y: auto;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .afp-muni-card {
        background: #f8fafc;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.95rem;
        display: flex;
        align-items: center;
        gap: 0.8rem;
        transition: all 0.16s ease;
    }

    .afp-muni-card:hover {
        background: #ffffff;
        border-color: #0b4da2;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 40, 88, 0.08);
    }

    .afp-seal-frame {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        padding: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .afp-seal-frame img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: 50%;
    }

    .afp-muni-name {
        font-size: 0.88rem;
        font-weight: 800;
        color: #002858;
        margin-bottom: 0.15rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .afp-muni-count {
        font-size: 1.35rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
    }

    .afp-muni-label {
        font-size: 0.7rem;
        color: #64748b;
        margin-top: 0.1rem;
    }

    .afp-map-legend {
        display: flex;
        align-items: center;
        gap: 0.7rem;
        flex-wrap: wrap;
        font-size: 0.72rem;
        font-weight: 700;
        color: #475569;
    }

    .afp-legend-dot {
        display: inline-block;
        width: 9px;
        height: 9px;
        border-radius: 50%;
        margin-right: 4px;
    }

    .afp-map-wrap {
        position: relative;
        height: 580px;
        width: 100%;
        background: #e2e8f0;
    }

    #afpMap {
        width: 100%;
        height: 100%;
    }

    @media (max-width: 991px) {
        .afp-kpi-grid {
            grid-template-columns: 1fr;
        }
        .afp-muni-scroll {
            max-height: 420px;
        }
        .afp-map-wrap {
            height: 420px;
        }
    }

    @media (max-width: 575px) {
        .afp-muni-scroll {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@php
    $totalRecognized = $municipalities->sum('recognized');
    $totalMonitored = $municipalities->sum('total');
    $mappedCount = $frPoints->count();
@endphp

@section('content')
<div class="afp-dash">
    {{-- Executive Hero Header --}}
    <div class="afp-hero">
        <div class="afp-hero-left">
            <div class="afp-hero-icon">
                <i class="mdi mdi-shield-check"></i>
            </div>
            <div>
                <div class="afp-eyebrow">Armed Forces of the Philippines</div>
                <h1 class="afp-hero-title">AFP Operational Dashboard</h1>
                <p class="afp-hero-sub">Provincial RCSP barangay recognition overview and former rebel reintegration mapping.</p>
            </div>
        </div>
        <div class="afp-hero-actions">
            <span class="afp-date-chip d-none d-sm-inline-flex">
                <i class="mdi mdi-calendar-today" style="color: #0b4da2;"></i>
                <span>{{ now()->format('M d, Y') }}</span>
            </span>
            <a href="{{ route('afp.rcsp.index') }}" class="afp-btn-navy">
                <i class="mdi mdi-clipboard-check-outline"></i>
                <span>RCSP Monitoring</span>
            </a>
        </div>
    </div>

    {{-- 3 KPI Summary Cards --}}
    <div class="afp-kpi-grid">
        <div class="afp-kpi-card accent-emerald">
            <div>
                <div class="afp-kpi-label">Recognized RCSP Barangays</div>
                <div class="afp-kpi-value" style="color: #059669;">{{ number_format($totalRecognized) }}</div>
                <div class="afp-kpi-sub">Completed RCSP evaluations province-wide</div>
            </div>
            <div class="afp-kpi-icon" style="background: #ecfdf5; color: #059669;">
                <i class="mdi mdi-check-decagram"></i>
            </div>
        </div>

        <div class="afp-kpi-card accent-navy">
            <div>
                <div class="afp-kpi-label">Monitored RCSP Barangays</div>
                <div class="afp-kpi-value">{{ number_format($totalMonitored) }}</div>
                <div class="afp-kpi-sub">Across {{ $municipalities->count() }} municipalities &amp; cities</div>
            </div>
            <div class="afp-kpi-icon" style="background: #eef4fc; color: #002858;">
                <i class="mdi mdi-map-marker-multiple"></i>
            </div>
        </div>

        <div class="afp-kpi-card accent-gold">
            <div>
                <div class="afp-kpi-label">Mapped FR Locations</div>
                <div class="afp-kpi-value" style="color: #d98200;">{{ number_format($mappedCount) }}</div>
                <div class="afp-kpi-sub">Geolocated reintegration records</div>
            </div>
            <div class="afp-kpi-icon" style="background: #fffbeb; color: #d98200;">
                <i class="mdi mdi-map-marker-radius"></i>
            </div>
        </div>
    </div>

    {{-- Operational Content Grid --}}
    <div class="row g-3">
        {{-- Municipality RCSP Seal Cards --}}
        <div class="col-lg-5">
            <section class="afp-panel">
                <div class="afp-panel-header">
                    <h2 class="afp-panel-title">
                        <i class="mdi mdi-city-variant-outline"></i>
                        <span>Municipalities &amp; Cities</span>
                    </h2>
                    <span class="badge" style="background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.22); border-radius: 999px; font-weight: 800; font-size: 0.74rem; padding: 0.25rem 0.65rem;">
                        {{ $municipalities->count() }} LGUs
                    </span>
                </div>
                <div class="afp-muni-scroll">
                    @foreach ($municipalities as $m)
                        @php($pct = $m['total'] > 0 ? round(($m['recognized'] / $m['total']) * 100) : 0)
                        <div class="afp-muni-card">
                            <div class="afp-seal-frame">
                                @if ($m['seal'])
                                    <img src="{{ asset('assets/LGUS/'.$m['seal']) }}" alt="{{ $m['name'] }}">
                                @else
                                    <i class="mdi mdi-shield-outline" style="font-size: 1.35rem; color: #64748b;"></i>
                                @endif
                            </div>
                            <div style="min-width: 0; flex: 1;">
                                <div class="afp-muni-name" title="{{ $m['name'] }}">{{ $m['name'] }}</div>
                                <div class="d-flex align-items-baseline gap-2">
                                    <span class="afp-muni-count">{{ $m['recognized'] }}</span>
                                    <span class="small text-muted font-weight-bold">/ {{ $m['total'] }}</span>
                                </div>
                                <div class="afp-muni-label">Recognized RCSP</div>
                                <div class="progress mt-1" style="height: 4px; background: #e2e8f0; border-radius: 999px;">
                                    <div class="progress-bar" style="width: {{ $pct }}%; background: {{ $pct === 100 ? '#059669' : '#0b4da2' }}; border-radius: 999px;"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Operational Map --}}
        <div class="col-lg-7">
            <section class="afp-panel">
                <div class="afp-panel-header">
                    <h2 class="afp-panel-title">
                        <i class="mdi mdi-map-outline"></i>
                        <span>Operational Map</span>
                    </h2>
                    <div class="afp-map-legend">
                        <span><span class="afp-legend-dot" style="background: #059669;"></span>Active</span>
                        <span><span class="afp-legend-dot" style="background: #0b4da2;"></span>Reintegrated</span>
                        <span><span class="afp-legend-dot" style="background: #d98200;"></span>Under Review</span>
                        <span><span class="afp-legend-dot" style="background: #94a3b8;"></span>Inactive</span>
                    </div>
                </div>
                <div class="afp-map-wrap">
                    <div id="afpMap"></div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const map = L.map('afpMap', { zoomControl: false }).setView([6.7497, 125.3572], 10);
    L.control.zoom({ position: 'bottomright' }).addTo(map);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
    setTimeout(() => map.invalidateSize(), 200);
    const points = @json($frPoints);
    const colors = { Active: '#059669', Reintegrated: '#0b4da2', Inactive: '#94a3b8', 'Under Review': '#d98200' };
    const bounds = [];
    points.forEach(p => {
        const c = colors[p.status] || '#64748b';
        L.circleMarker([p.lat, p.lng], { radius: 7, color: '#ffffff', fillColor: c, fillOpacity: 0.9, weight: 2 })
            .bindPopup('<strong style="color:#002858;">' + p.name + '</strong><br><span style="font-weight:700;color:' + c + ';">' + p.status + '</span><br>' + (p.address || ''))
            .addTo(map);
        bounds.push([p.lat, p.lng]);
    });
    if (bounds.length) map.fitBounds(bounds, { padding: [40, 40] });
})();
</script>
@endpush
