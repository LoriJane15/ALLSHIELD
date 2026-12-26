@extends('layouts.skydash-v')
@section('title', 'Tactical Area Conflict Map')
@section('heading', 'Operational Tactical Map')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/vendors/leaflet/leaflet.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/ib39-map.css') }}">
    <style>
        .map-hero {
            background: linear-gradient(135deg, #ffffff 0%, #f8fbff 68%, #fffaf0 100%) !important;
            border: 1.5px solid #cbd5e1 !important;
            border-left: 4px solid #002858 !important;
            border-radius: 16px !important;
            color: #0f172a !important;
            padding: 1.35rem 1.75rem !important;
            margin-bottom: 1.35rem !important;
            box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08) !important;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.25rem;
            position: relative !important;
            overflow: hidden !important;
        }
        .map-hero::after {
            display: none;
        }
        .map-hero .hero-main {
            display: flex;
            align-items: center;
            gap: 1.15rem;
            min-width: 0;
            position: relative;
            z-index: 1;
        }
        .map-hero .hero-icon-box {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 52px;
            height: 52px;
            flex: 0 0 52px;
            border-radius: 14px;
            background: #eef4fc;
            border: 1.5px solid rgba(11, 77, 162, 0.2);
            color: #002858;
            font-size: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 40, 88, 0.08);
        }
        .map-hero .hero-eyebrow {
            color: #d98200;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 0.2rem;
        }
        .map-hero h2 {
            color: #0f172a !important;
            font-size: 1.35rem !important;
            font-weight: 800 !important;
            letter-spacing: -0.02em !important;
            margin: 0 0 0.2rem 0 !important;
            line-height: 1.25 !important;
        }
        .map-hero p {
            font-size: 0.85rem !important;
            color: #475569 !important;
            margin: 0 !important;
            font-weight: 500 !important;
        }
        .map-hero .hero-btn-primary {
            background: linear-gradient(135deg, #002858, #0b4da2) !important;
            color: #ffffff !important;
            border: none !important;
            box-shadow: 0 4px 12px -4px rgba(0, 40, 88, 0.42) !important;
            font-weight: 700 !important;
            font-size: 0.84rem !important;
            border-radius: 10px !important;
            min-height: 40px !important;
            padding: 0.5rem 1.15rem !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 0.45rem !important;
            text-decoration: none !important;
            transition: all 0.18s ease !important;
        }
        .map-hero .hero-btn-primary i {
            color: #ffffff !important;
            font-size: 1.12rem !important;
        }
        .map-hero .hero-btn-primary:hover {
            filter: brightness(1.07);
            color: #ffffff !important;
            transform: translateY(-1px);
            box-shadow: 0 8px 18px -6px rgba(0, 40, 88, 0.5) !important;
        }
        .map-hero .hero-btn-glass {
            background: #ffffff !important;
            color: #002858 !important;
            border: 1.5px solid #cbd5e1 !important;
            font-weight: 700 !important;
            font-size: 0.84rem !important;
            border-radius: 10px !important;
            min-height: 40px !important;
            padding: 0.5rem 1.15rem !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 0.45rem !important;
            text-decoration: none !important;
            transition: all 0.18s ease !important;
        }
        .map-hero .hero-btn-glass i {
            color: #0b4da2 !important;
        }
        .map-hero .hero-btn-glass:hover {
            background: #eef4fc !important;
            color: #002858 !important;
            border-color: #0b4da2 !important;
            transform: translateY(-1px);
        }
    </style>
@endpush

@section('content')
    {{-- Executive Map Hero Header --}}
    <header class="map-hero">
        <div class="hero-main">
            <div class="hero-icon-box">
                <i class="mdi mdi-crosshairs-gps" aria-hidden="true"></i>
            </div>
            <div>
                <div class="hero-eyebrow">Geographic Intelligence · 39th Infantry Battalion</div>
                <h2 class="mb-1">Area Conflict & Retooled Community Support Program Deployment Map</h2>
                <p class="mb-0">Interactive geographic intelligence, conflict monitoring, and barangay status records.</p>
            </div>
        </div>
        <div class="d-inline-flex flex-wrap gap-2">
            <a href="{{ route('ib39.areas.index') }}" class="hero-btn-glass">
                <i class="mdi mdi-format-list-bulleted"></i>
                <span>View Area List</span>
            </a>
            <a href="{{ route('ib39.fr-profiles.create') }}" class="hero-btn-primary">
                <i class="mdi mdi-account-plus"></i>
                <span>Record Surfaced Former Rebel</span>
            </a>
        </div>
    </header>

    {{-- Port of the legacy accounts/39th-IB/final_mapping/ module: Google
         Satellite basemap, the Davao del Sur barangay polygons drawn on top,
         and a slide-in detail panel with the colour history. --}}
    <div class="ib39-map-wrap">
        <div class="ib39-map-topbar">
            <div class="ib39-map-badge">
                <span class="pulse-dot"></span>
                <span>Tactical Operational Grid</span>
            </div>
            <div class="ib39-map-legend-dock" role="group" aria-label="Filter map by classification">
                @foreach (\App\Models\MapBarangay::legend() as $item)
                    <button type="button"
                            class="ib39-map-legend-chip"
                            data-map-classification="{{ $item['status'] }}"
                            aria-pressed="false"
                            title="{{ $item['label'] ?? $item['status'] }}">
                        <span class="ib39-map-legend-dot" style="background-color: {{ $item['color'] }};"></span>
                        <span>{{ $item['status'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div id="ib39FullMap"
             data-geojson="{{ route('ib39.boundaries') }}"
             data-areas="{{ route('ib39.area.data') }}"
             data-detail="{{ route('ib39.barangay.data') }}"
             data-update-template="{{ route('ib39.areas.update', ['area' => '__ID__']) }}"></div>

        <div class="ib39-detail" id="barangayDetail">
            <div class="ib39-detail-content">
                <div class="ib39-detail-header">
                    <h3>History Barangay Details: <span class="ib39-detail-close" onclick="closeIb39Sidebar()">&times;</span></h3>
                </div>

                <div class="detail-label">Status Color Indicator:</div>
                <div class="color-indicator" id="infestation-color"></div>

                <div class="detail-label">Province:</div>
                <div class="detail-value" id="province-value"></div>

                <div class="detail-label">Municipality:</div>
                <div class="detail-value" id="municipality-value"></div>

                <div class="detail-label">Barangay:</div>
                <div class="detail-value" id="barangay-value"></div>

                <div class="detail-label">Status:</div>
                <div class="detail-value" id="status-value"></div>

                <div class="detail-label">Number of Former Rebels:</div>
                <div class="detail-value" id="fr-count-value"></div>

                <div class="ib39-detail-section">
                    <div class="detail-label">Color History:</div>
                    <div class="color-history"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function closeIb39Sidebar() {
            document.getElementById('barangayDetail')?.classList.remove('active');
        }
    </script>
@endpush
