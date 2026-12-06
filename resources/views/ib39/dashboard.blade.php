@extends('layouts.skydash-v')
@section('title', '39th IB Dashboard')
@section('heading', '39th Infantry Battalion')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/vendors/leaflet/leaflet.css') }}" />
<link rel="stylesheet" href="{{ asset('assets/css/ib39-map.css') }}">
<style>
    .ib39-dash {
        max-width: 1520px;
        margin: 0 auto;
        padding-bottom: 2rem;
    }

    /* 1. Page Header */
    .ib39-dash-hero {
        background: linear-gradient(135deg, #ffffff 0%, #f8fbff 68%, #fffaf0 100%);
        border: 1.5px solid #cbd5e1;
        border-left: 4px solid #002858;
        border-radius: 16px;
        padding: 1.25rem 1.65rem;
        margin-bottom: 1.25rem;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .ib39-dash-hero-main {
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 0;
    }
    .ib39-dash-icon {
        width: 48px;
        height: 48px;
        flex: 0 0 48px;
        border-radius: 12px;
        background: #eef4fc;
        border: 1.5px solid rgba(11, 77, 162, 0.2);
        color: #002858;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }
    .ib39-dash-title {
        font-size: 1.3rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0 0 0.15rem;
        line-height: 1.2;
    }
    .ib39-dash-sub {
        font-size: 0.84rem;
        color: #475569;
        margin: 0;
        font-weight: 500;
    }
    .ib39-dash-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
    }
    .ib39-btn-primary {
        background: linear-gradient(135deg, #002858, #0b4da2);
        color: #ffffff !important;
        border: none;
        border-radius: 10px;
        padding: 0.5rem 1.05rem;
        font-size: 0.82rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        text-decoration: none !important;
        box-shadow: 0 4px 12px -4px rgba(0, 40, 88, 0.4);
        transition: all 0.16s ease;
    }
    .ib39-btn-primary:hover {
        filter: brightness(1.07);
        transform: translateY(-1px);
    }
    .ib39-btn-outline {
        background: #ffffff;
        color: #002858 !important;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.48rem 1rem;
        font-size: 0.82rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        text-decoration: none !important;
        transition: all 0.16s ease;
    }
    .ib39-btn-outline:hover {
        background: #eef4fc;
        border-color: #0b4da2;
    }

    /* 2. Summary Cards (4 authoritative cards) */
    .ib39-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    .ib39-kpi-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        padding: 1.1rem 1.2rem;
        box-shadow: 0 4px 14px -6px rgba(15, 23, 42, 0.06);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }
    .ib39-kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3.5px;
    }
    .ib39-kpi-navy::before { background: linear-gradient(90deg, #002858, #0b4da2); }
    .ib39-kpi-amber::before { background: #d98200; }
    .ib39-kpi-sky::before { background: #1a6fc4; }
    .ib39-kpi-red::before { background: #dc2626; }
    .ib39-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.55rem;
    }
    .ib39-kpi-label {
        font-size: 0.76rem;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0;
    }
    .ib39-kpi-ico {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    .ib39-kpi-navy .ib39-kpi-ico { background: #eef4fc; color: #002858; }
    .ib39-kpi-amber .ib39-kpi-ico { background: #fffbeb; color: #b45309; }
    .ib39-kpi-sky .ib39-kpi-ico { background: #eff6ff; color: #1a6fc4; }
    .ib39-kpi-red .ib39-kpi-ico { background: #fef2f2; color: #dc2626; }
    .ib39-kpi-val {
        font-size: 2rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.05;
        letter-spacing: -0.02em;
        margin-bottom: 0.25rem;
    }
    .ib39-kpi-meta {
        font-size: 0.76rem;
        color: #64748b;
        font-weight: 500;
        margin: 0;
    }

    /* Section Panels */
    .ib39-panel {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.06);
        overflow: hidden;
        margin-bottom: 1.25rem;
    }
    .ib39-panel-head {
        padding: 0.95rem 1.3rem;
        background: #f8fafc;
        border-bottom: 1px solid #cbd5e1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .ib39-panel-title {
        font-size: 0.96rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.01em;
    }
    .ib39-panel-sub {
        font-size: 0.76rem;
        color: #64748b;
        margin: 0.1rem 0 0;
        font-weight: 500;
    }
    .ib39-panel-body {
        padding: 1.15rem 1.3rem;
    }

    /* 3. E-CLIP Stage Chart */
    .ib39-stage-wrap {
        position: relative;
        height: 185px;
        width: 100%;
    }
    .ib39-stage-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 0.85rem;
        padding-top: 0.85rem;
        border-top: 1px solid #f1f5f9;
    }
    .ib39-stage-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.3rem 0.7rem;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        font-size: 0.76rem;
        font-weight: 700;
        color: #334155;
    }
    .ib39-stage-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    /* 4. Map + Classification Summary */
    .ib39-geo-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.9fr) minmax(280px, 1fr);
        gap: 1.25rem;
        margin-bottom: 1.25rem;
        align-items: stretch;
    }
    .ib39-geo-map-panel {
        margin-bottom: 0;
        display: flex;
        flex-direction: column;
    }
    .ib39-dash-map-wrap {
        height: 440px;
        min-height: 400px;
        border-radius: 0;
        border: 0;
        box-shadow: none;
    }
    .ib39-class-list {
        display: grid;
        gap: 0.6rem;
    }
    .ib39-class-btn {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.72rem 0.9rem;
        border-radius: 11px;
        border: 1.5px solid #e2e8f0;
        background: #f8fafc;
        text-align: left;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .ib39-class-btn:hover {
        background: #ffffff;
        border-color: #0b4da2;
    }
    .ib39-class-btn.is-active {
        background: #eef4fc;
        border-color: #002858;
        box-shadow: 0 0 0 2px rgba(11, 77, 162, 0.14);
    }
    .ib39-class-left {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        min-width: 0;
    }
    .ib39-class-swatch {
        width: 14px;
        height: 14px;
        border-radius: 4px;
        border: 1px solid rgba(15, 23, 42, 0.25);
        flex-shrink: 0;
    }
    .ib39-class-name {
        font-size: 0.85rem;
        font-weight: 750;
        color: #0f172a;
        display: block;
        line-height: 1.2;
    }
    .ib39-class-range {
        font-size: 0.72rem;
        color: #64748b;
        display: block;
    }
    .ib39-class-count {
        font-size: 1rem;
        font-weight: 800;
        color: #002858;
        white-space: nowrap;
    }
    .ib39-geo-meta {
        margin-top: 1rem;
        padding-top: 0.9rem;
        border-top: 1px solid #e2e8f0;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.65rem;
    }
    .ib39-geo-stat {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.6rem 0.75rem;
    }
    .ib39-geo-stat-lbl {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
    }
    .ib39-geo-stat-val {
        font-size: 1.1rem;
        font-weight: 800;
        color: #0f172a;
        margin-top: 0.15rem;
    }

    /* 5. Attention Table */
    .ib39-attn-table {
        width: 100%;
        margin: 0;
    }
    .ib39-attn-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.72rem;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.75rem 1.15rem;
        border-bottom: 1px solid #cbd5e1;
    }
    .ib39-attn-table tbody td {
        padding: 0.8rem 1.15rem;
        vertical-align: middle;
        font-size: 0.85rem;
        color: #1e293b;
        border-bottom: 1px solid #f1f5f9;
    }
    .ib39-attn-table tbody tr:hover td {
        background: #f8fbff;
    }
    .ib39-type-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.18rem 0.55rem;
        border-radius: 6px;
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .ib39-type-cdr { background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.22); }
    .ib39-type-fea { background: #fffbeb; color: #b45309; border: 1px solid rgba(217, 130, 0, 0.28); }
    .ib39-type-area { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
    .ib39-ref-link {
        color: #002858;
        font-weight: 750;
        text-decoration: none;
    }
    .ib39-ref-link:hover {
        color: #0b4da2;
        text-decoration: underline;
    }

    @media (max-width: 1199px) {
        .ib39-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ib39-geo-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 575px) {
        .ib39-kpi-grid { grid-template-columns: 1fr; }
        .ib39-dash-map-wrap { height: 340px; min-height: 320px; }
    }
</style>
@endpush

@section('content')
<div class="ib39-dash">
    {{-- 1. Header --}}
    <header class="ib39-dash-hero">
        <div class="ib39-dash-hero-main">
            <div class="ib39-dash-icon">
                <i class="mdi mdi-shield-account" aria-hidden="true"></i>
            </div>
            <div>
                <h1 class="ib39-dash-title">39th Infantry Battalion</h1>
                <p class="ib39-dash-sub">Surfaced FR case processing and RCSP geographic threat monitoring</p>
            </div>
        </div>
        <div class="ib39-dash-actions">
            <a href="{{ route('ib39.fr-profiles.create') }}" class="ib39-btn-primary">
                <i class="mdi mdi-account-plus"></i>
                <span>Record Surfaced FR</span>
            </a>
            <a href="{{ route('ib39.areas.index') }}" class="ib39-btn-outline">
                <i class="mdi mdi-map-marker-radius"></i>
                <span>RCSP Areas</span>
            </a>
        </div>
    </header>

    {{-- 2. Summary Cards (4 authoritative metrics) --}}
    <section class="ib39-kpi-grid" aria-label="39th IB summary metrics">
        <div class="ib39-kpi-card ib39-kpi-navy">
            <div class="ib39-kpi-top">
                <h2 class="ib39-kpi-label">Surfaced FR Profiles</h2>
                <span class="ib39-kpi-ico"><i class="mdi mdi-account-group-outline" aria-hidden="true"></i></span>
            </div>
            <div class="ib39-kpi-val">{{ number_format($stats['registered_frs']) }}</div>
            <p class="ib39-kpi-meta">Active registered cases</p>
        </div>

        <div class="ib39-kpi-card ib39-kpi-amber">
            <div class="ib39-kpi-top">
                <h2 class="ib39-kpi-label">CDR Pending</h2>
                <span class="ib39-kpi-ico"><i class="mdi mdi-file-document-edit-outline" aria-hidden="true"></i></span>
            </div>
            <div class="ib39-kpi-val">{{ number_format($stats['cdr_pending']) }}</div>
            <p class="ib39-kpi-meta">Not yet finalized</p>
        </div>

        <div class="ib39-kpi-card ib39-kpi-sky">
            <div class="ib39-kpi-top">
                <h2 class="ib39-kpi-label">Active FEA Processing</h2>
                <span class="ib39-kpi-ico"><i class="mdi mdi-file-document-box-outline" aria-hidden="true"></i></span>
            </div>
            <div class="ib39-kpi-val">{{ number_format($stats['active_fea']) }}</div>
            <p class="ib39-kpi-meta">Parallel firearms workflow</p>
        </div>

        <div class="ib39-kpi-card ib39-kpi-red">
            <div class="ib39-kpi-top">
                <h2 class="ib39-kpi-label">{{ $stats['highest_threat_status'] }} Barangays</h2>
                <span class="ib39-kpi-ico"><i class="mdi mdi-flag-variant" aria-hidden="true"></i></span>
            </div>
            <div class="ib39-kpi-val">{{ number_format($stats['highest_threat_count']) }}</div>
            <p class="ib39-kpi-meta">{{ number_format($stats['mapped']) }} classified barangays</p>
        </div>
    </section>

    {{-- 3. E-CLIP Primary Stage Chart --}}
    <section class="ib39-panel" aria-labelledby="eclip-stage-heading">
        <div class="ib39-panel-head">
            <div>
                <h2 class="ib39-panel-title" id="eclip-stage-heading">E-CLIP Case Stage</h2>
                <p class="ib39-panel-sub">Active cases by current sequential stage (FEA excluded; Reintegration not yet linked)</p>
            </div>
            @if ($stageChartData['pswdo_completed'] > 0)
                <span class="badge border" style="background: #ecfdf5; color: #047857; font-weight: 700; font-size: 0.74rem; padding: 0.35rem 0.65rem; border-radius: 8px;">
                    {{ number_format($stageChartData['pswdo_completed']) }} PSWDO Completed
                </span>
            @endif
        </div>
        <div class="ib39-panel-body">
            @if ($stageChartData['total'] === 0)
                <div class="text-center py-4 text-muted" style="font-size: 0.85rem;">
                    No active cases currently in CDR, JAPIC Certification, or PSWDO Enrollment.
                </div>
            @else
                <div class="ib39-stage-wrap">
                    <canvas id="ib39StageChart" role="img" aria-label="Horizontal bar chart of active E-CLIP cases across CDR, JAPIC Certification, and PSWDO Enrollment"></canvas>
                </div>
                <div class="ib39-stage-pills" aria-label="Stage counts">
                    @php $stageColors = ['#002858', '#0b4da2', '#1a6fc4']; @endphp
                    @foreach ($stageChartData['labels'] as $idx => $label)
                        <span class="ib39-stage-pill">
                            <span class="ib39-stage-dot" style="background: {{ $stageColors[$idx] }};"></span>
                            <span>{{ $label }}: <strong>{{ number_format($stageChartData['counts'][$idx]) }}</strong> ({{ $stageChartData['percentages'][$idx] }}%)</span>
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- 4. Geographic Threat Map & Compact Classification Summary --}}
    <section class="ib39-geo-grid" aria-label="Geographic threat monitoring">
        <div class="ib39-panel ib39-geo-map-panel">
            <div class="ib39-panel-head">
                <div>
                    <h2 class="ib39-panel-title">RCSP Geographic Threat Map</h2>
                    <p class="ib39-panel-sub">Manually maintained barangay classifications</p>
                </div>
                <a href="{{ route('ib39.map') }}" class="ib39-btn-outline" style="padding: 0.32rem 0.75rem; font-size: 0.76rem;">
                    <i class="mdi mdi-fullscreen"></i>
                    <span>Full Map</span>
                </a>
            </div>
            <div class="ib39-map-wrap ib39-dash-map-wrap">
                <div id="ib39FullMap"
                     data-geojson="{{ route('ib39.boundaries') }}"
                     data-areas="{{ route('ib39.area.data') }}"
                     data-detail="{{ route('ib39.barangay.data') }}"
                     data-update-template="{{ route('ib39.areas.update', ['area' => '__ID__']) }}"></div>

                <div class="ib39-detail" id="barangayDetail">
                    <div class="ib39-detail-content">
                        <div class="ib39-detail-header">
                            <h3>Barangay Details <span class="ib39-detail-close" onclick="closeIb39Sidebar()">&times;</span></h3>
                        </div>
                        <div class="detail-label">Province</div>
                        <div class="detail-value" id="province-value">—</div>
                        <div class="detail-label">Municipality</div>
                        <div class="detail-value" id="municipality-value">—</div>
                        <div class="detail-label">Barangay</div>
                        <div class="detail-value" id="barangay-value">—</div>
                        <div class="detail-label">Classification</div>
                        <div class="detail-value" id="status-value">—</div>
                        <div class="detail-label">Reported FR Count</div>
                        <div class="detail-value" id="fr-count-value">—</div>
                        <div class="color-indicator" id="infestation-color"></div>
                        <div class="ib39-detail-section">
                            <div class="detail-label">Effective History</div>
                            <div class="color-history"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <aside class="ib39-panel mb-0" aria-labelledby="classification-summary-heading">
            <div class="ib39-panel-head">
                <div>
                    <h2 class="ib39-panel-title" id="classification-summary-heading">Classification Summary</h2>
                    <p class="ib39-panel-sub">Click a status to highlight on map</p>
                </div>
            </div>
            <div class="ib39-panel-body">
                <div class="ib39-class-list">
                    @foreach ($classificationSummary as $item)
                        <button type="button"
                                class="ib39-class-btn"
                                data-map-classification="{{ $item['status'] }}"
                                aria-pressed="false">
                            <span class="ib39-class-left">
                                <span class="ib39-class-swatch" style="background-color: {{ $item['color'] }};"></span>
                                <span>
                                    <span class="ib39-class-name">{{ $item['status'] }}</span>
                                    @if ($item['label'])
                                        <span class="ib39-class-range">{{ $item['label'] }}</span>
                                    @endif
                                </span>
                            </span>
                            <span class="ib39-class-count">{{ number_format($item['count']) }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="ib39-geo-meta">
                    <div class="ib39-geo-stat">
                        <div class="ib39-geo-stat-lbl">Classified Areas</div>
                        <div class="ib39-geo-stat-val">{{ number_format($stats['mapped']) }}</div>
                    </div>
                    <div class="ib39-geo-stat">
                        <div class="ib39-geo-stat-lbl">Reported Area FRs</div>
                        <div class="ib39-geo-stat-val">{{ number_format($stats['total_frs']) }}</div>
                    </div>
                </div>
            </div>
        </aside>
    </section>

    {{-- 5. Attention Table (max 5 items, deterministic oldest first, no FR names) --}}
    <section class="ib39-panel mb-0" aria-labelledby="attention-table-heading">
        <div class="ib39-panel-head">
            <div>
                <h2 class="ib39-panel-title" id="attention-table-heading">Requires Attention</h2>
                <p class="ib39-panel-sub">Oldest pending CDR, FEA compliance, or geographic items (max 5)</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table ib39-attn-table">
                <thead>
                    <tr>
                        <th style="width: 7rem;">Type</th>
                        <th>Reference / Area</th>
                        <th>Concern</th>
                        <th style="width: 9rem;">Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($attentionItems as $item)
                        @php
                            $typeClass = match ($item['type']) {
                                'CDR' => 'ib39-type-cdr',
                                'FEA' => 'ib39-type-fea',
                                default => 'ib39-type-area',
                            };
                        @endphp
                        <tr>
                            <td><span class="ib39-type-pill {{ $typeClass }}">{{ $item['type'] }}</span></td>
                            <td>
                                <a href="{{ $item['url'] }}" class="ib39-ref-link">{{ $item['reference'] }}</a>
                            </td>
                            <td>{{ $item['concern'] }}</td>
                            <td class="text-muted">{{ $item['date'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">No pending items requiring attention.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- Success Modal for Record Surfaced FR --}}
@php
    $modalData = session('surfaced_fr_modal');
@endphp
@if ($modalData || (session('success') && str_contains(session('success'), 'was recorded successfully')))
    <div class="modal fade" id="recordSuccessModal" tabindex="-1" aria-labelledby="recordSuccessModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-body p-4 text-center">
                    <div class="mb-3 mx-auto d-flex align-items-center justify-content-center"
                         style="width: 64px; height: 64px; border-radius: 50%; background: #ecfdf5; color: #059669; font-size: 2rem;">
                        <i class="mdi mdi-check-circle-outline"></i>
                    </div>
                    <h3 class="h4 font-weight-bold text-dark mb-1" id="recordSuccessModalLabel">Surfaced FR Recorded</h3>
                    <p class="text-muted small mb-3">Profile registered with its assigned reference code.</p>

                    @if ($modalData)
                        <div class="p-3 mb-3 text-start" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px;">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="text-muted small font-weight-bold text-uppercase">Reference Code</span>
                                <span class="badge font-monospace" style="background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.24); font-size: 0.9rem; padding: 0.3rem 0.6rem;">
                                    {{ $modalData['reference_number'] }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted small">Name</span>
                                <span class="font-weight-bold text-dark small">{{ $modalData['name'] }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted small">Category</span>
                                <span class="text-dark small">{{ $modalData['category'] }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted small">Area</span>
                                <span class="text-dark small text-truncate" style="max-width: 220px;">{{ $modalData['area'] }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Firearms</span>
                                <span class="badge {{ ($modalData['firearms'] ?? false) ? 'bg-danger' : 'bg-secondary' }} text-white small px-2 py-0">
                                    {{ ($modalData['firearms'] ?? false) ? 'Yes' : 'No' }}
                                </span>
                            </div>
                        </div>
                    @endif

                    <div class="d-flex gap-2 justify-content-center">
                        @if ($modalData && !empty($modalData['id']))
                            <a href="{{ route('ib39.fr-profiles.show', $modalData['id']) }}" class="ib39-btn-primary">
                                <i class="mdi mdi-eye"></i> View Profile
                            </a>
                        @endif
                        <button type="button" class="ib39-btn-outline" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

<script type="application/json" id="ib39StageChartData">@json($stageChartData)</script>
@endsection

@push('scripts')
<script>
function closeIb39Sidebar() {
    document.getElementById('barangayDetail')?.classList.remove('active');
}

document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('recordSuccessModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(modalEl).show();
    }

    const canvas = document.getElementById('ib39StageChart');
    const dataEl = document.getElementById('ib39StageChartData');
    if (!canvas || !dataEl || typeof Chart === 'undefined') return;
    if (canvas.dataset.chartInitialized === 'true') return;

    const payload = JSON.parse(dataEl.textContent || '{}');
    const labels = Array.isArray(payload.labels) ? payload.labels : [];
    const counts = Array.isArray(payload.counts) ? payload.counts : [];
    const percentages = Array.isArray(payload.percentages) ? payload.percentages : [];

    canvas.dataset.chartInitialized = 'true';

    new Chart(canvas.getContext('2d'), {
        type: 'horizontalBar',
        data: {
            labels: labels,
            datasets: [{
                data: counts,
                backgroundColor: ['#002858', '#0b4da2', '#1a6fc4'],
                hoverBackgroundColor: ['#001d40', '#083a7d', '#15599e'],
                barThickness: 24,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: { display: false },
            tooltips: {
                backgroundColor: '#0f172a',
                titleFontColor: '#ffffff',
                bodyFontColor: '#e2e8f0',
                xPadding: 12,
                yPadding: 10,
                cornerRadius: 8,
                callbacks: {
                    label: function (item) {
                        const count = counts[item.index] ?? 0;
                        const pct = percentages[item.index] ?? 0;
                        return ' ' + count + ' case(s) (' + pct + '%)';
                    },
                },
            },
            scales: {
                xAxes: [{
                    ticks: {
                        beginAtZero: true,
                        precision: 0,
                        fontColor: '#475569',
                        fontSize: 12,
                    },
                    gridLines: {
                        color: 'rgba(203, 213, 225, 0.5)',
                        zeroLineColor: '#cbd5e1',
                    },
                }],
                yAxes: [{
                    ticks: {
                        fontColor: '#0f172a',
                        fontStyle: 'bold',
                        fontSize: 12,
                    },
                    gridLines: { display: false },
                }],
            },
        },
    });
});
</script>
@endpush
