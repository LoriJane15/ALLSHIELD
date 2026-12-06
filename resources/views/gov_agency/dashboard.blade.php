@extends('layouts.skydash-v')
@section('title', 'Dashboard')
@section('heading', 'Government Agency')

@php
    $agencyLogo = $agency?->profile
        ? asset('assets/logoAgency/'.$agency->profile)
        : (auth()->user()->logo ? asset('assets/'.auth()->user()->logo) : asset('assets/img/kc-logo.svg'));
@endphp

@push('styles')
<style>
    .ga-dash {
        width: 100%;
        max-width: none;
        margin: 0;
        padding-bottom: 2rem;
    }

    .ga-hero {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 55%, #fff8eb 100%);
        border: 1.5px solid #cbd5e1;
        border-left: 4px solid #002858;
        border-radius: 16px;
        padding: 1.4rem 1.7rem;
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1.25rem;
        box-shadow: 0 2px 10px rgba(0, 40, 88, 0.05);
    }

    .ga-hero-left {
        display: flex;
        align-items: center;
        gap: 1.15rem;
        min-width: 0;
    }

    .ga-logo-frame {
        width: 68px;
        height: 68px;
        border-radius: 14px;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        padding: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
    }

    .ga-logo-frame img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .ga-eyebrow {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #d98200;
        margin-bottom: 0.2rem;
    }

    .ga-hero-title {
        font-size: 1.4rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        letter-spacing: -0.02em;
    }

    .ga-hero-agency {
        font-size: 0.88rem;
        font-weight: 700;
        color: #0b4da2;
        margin: 0.2rem 0 0.15rem;
    }

    .ga-hero-sub {
        font-size: 0.8rem;
        color: #64748b;
        margin: 0;
    }

    .ga-hero-actions {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
    }

    .ga-btn-navy {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #002858;
        color: #ffffff;
        border: 1.5px solid #002858;
        border-radius: 10px;
        padding: 0.56rem 1.15rem;
        font-size: 0.84rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .ga-btn-navy:hover {
        background: #0b4da2;
        border-color: #0b4da2;
        color: #ffffff;
        text-decoration: none;
    }

    .ga-btn-outline {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #ffffff;
        color: #002858;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.56rem 1rem;
        font-size: 0.84rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .ga-btn-outline:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
        text-decoration: none;
    }

    .ga-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
        margin-bottom: 1.25rem;
    }

    .ga-kpi-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        padding: 1.05rem 1.25rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }

    .ga-kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3.5px;
    }

    .ga-kpi-card.accent-navy::before { background: linear-gradient(90deg, #002858, #0b4da2); }
    .ga-kpi-card.accent-gold::before { background: linear-gradient(90deg, #d98200, #f59e0b); }
    .ga-kpi-card.accent-emerald::before { background: linear-gradient(90deg, #059669, #10b981); }
    .ga-kpi-card.accent-rose::before { background: linear-gradient(90deg, #be123c, #e11d48); }

    .ga-kpi-label {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 0.25rem;
    }

    .ga-kpi-value {
        font-size: 1.75rem;
        font-weight: 800;
        line-height: 1.1;
        color: #002858;
    }

    .ga-kpi-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .ga-panel {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }

    .ga-panel-header {
        padding: 1rem 1.35rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .ga-panel-title {
        font-size: 0.96rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .ga-panel-title i {
        color: #0b4da2;
        font-size: 1.15rem;
    }

    .ga-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1.5px solid #e2e8f0;
        padding: 0.9rem 1.2rem;
        white-space: nowrap;
    }

    .ga-table tbody td {
        padding: 1rem 1.2rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.86rem;
        color: #1e293b;
    }

    .ga-table tbody tr:hover {
        background: #f8fafc;
    }

    .ga-cell-text {
        max-width: 260px;
        white-space: normal;
        word-break: break-word;
        line-height: 1.45;
    }

    .implan-responsible-agencies {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem;
        max-width: 240px;
    }

    .implan-responsible-agency {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        border: 1.5px solid #e2e8f0;
        border-radius: 9px;
        background: #ffffff;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    }

    .implan-responsible-agency img {
        width: 26px;
        height: 26px;
        object-fit: contain;
    }

    .implan-responsible-agency-fallback {
        font-size: 0.64rem;
        font-weight: 800;
        line-height: 1;
        color: #002858;
    }

    .ga-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        border-radius: 999px;
        padding: 0.25rem 0.7rem;
        font-size: 0.74rem;
        font-weight: 800;
    }

    .ga-status-pill.is-accepted { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .ga-status-pill.is-pending { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .ga-status-pill.is-rejected { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }

    .ga-row-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #eef4fc;
        color: #002858;
        border: 1.5px solid rgba(11, 77, 162, 0.24);
        border-radius: 8px;
        padding: 0.4rem 0.85rem;
        font-size: 0.79rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .ga-row-btn:hover {
        background: #002858;
        border-color: #002858;
        color: #ffffff;
        text-decoration: none;
    }

    @media (max-width: 991px) {
        .ga-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575px) {
        .ga-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="ga-dash">
    {{-- Executive Agency Hero --}}
    <div class="ga-hero">
        <div class="ga-hero-left">
            <div class="ga-logo-frame">
                <img src="{{ $agencyLogo }}" alt="Logo"
                     onerror="this.onerror=null;this.src='{{ asset('assets/img/kc-logo.svg') }}'">
            </div>
            <div style="min-width: 0;">
                <div class="ga-eyebrow">Government Agency Portal</div>
                <h1 class="ga-hero-title">Welcome {{ $agency?->acronym ?? 'Agency' }}!</h1>
                @if($agency?->name)
                    <div class="ga-hero-agency">{{ $agency->name }}</div>
                @endif
                <p class="ga-hero-sub">Strengthening Institutions and Empowering Localities Against Discrimination Programs for Former Rebels</p>
            </div>
        </div>
        <div class="ga-hero-actions">
            <a href="{{ route('gov_agency.implan.monitoring') }}" class="ga-btn-outline">
                <i class="mdi mdi-monitor"></i>
                <span>Monitoring</span>
            </a>
            <a href="{{ route('gov_agency.implan.index') }}" class="ga-btn-navy">
                <i class="mdi mdi-file-document-box-outline"></i>
                <span>View Implan</span>
            </a>
        </div>
    </div>

    {{-- 4 KPI Summary Cards --}}
    <div class="ga-kpi-grid">
        <div class="ga-kpi-card accent-navy">
            <div>
                <div class="ga-kpi-label">Assigned IMPLANs</div>
                <div class="ga-kpi-value">{{ number_format($stats['assigned'] ?? 0) }}</div>
            </div>
            <div class="ga-kpi-icon" style="background: #eef4fc; color: #002858;">
                <i class="mdi mdi-file-document-box-multiple-outline"></i>
            </div>
        </div>
        <div class="ga-kpi-card accent-gold">
            <div>
                <div class="ga-kpi-label">Pending Review</div>
                <div class="ga-kpi-value" style="color: #d98200;">{{ number_format($stats['pending'] ?? 0) }}</div>
            </div>
            <div class="ga-kpi-icon" style="background: #fffbeb; color: #d98200;">
                <i class="mdi mdi-clock-alert-outline"></i>
            </div>
        </div>
        <div class="ga-kpi-card accent-emerald">
            <div>
                <div class="ga-kpi-label">Accepted</div>
                <div class="ga-kpi-value" style="color: #059669;">{{ number_format($stats['accepted'] ?? 0) }}</div>
            </div>
            <div class="ga-kpi-icon" style="background: #ecfdf5; color: #059669;">
                <i class="mdi mdi-check-circle-outline"></i>
            </div>
        </div>
        <div class="ga-kpi-card accent-rose">
            <div>
                <div class="ga-kpi-label">Rejected</div>
                <div class="ga-kpi-value" style="color: #be123c;">{{ number_format($stats['rejected'] ?? 0) }}</div>
            </div>
            <div class="ga-kpi-icon" style="background: #fff1f2; color: #be123c;">
                <i class="mdi mdi-close-circle-outline"></i>
            </div>
        </div>
    </div>

    {{-- Assigned Implementation Overview --}}
    <section class="ga-panel">
        <div class="ga-panel-header">
            <h2 class="ga-panel-title">
                <i class="mdi mdi-clipboard-check-outline"></i>
                <span>Assigned Implementation Overview</span>
            </h2>
            <span class="badge" style="background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.22); font-weight: 800; font-size: 0.76rem; border-radius: 999px; padding: 0.3rem 0.75rem;">
                {{ $accepted->count() }} Active {{ $accepted->count() === 1 ? 'Plan' : 'Plans' }}
            </span>
        </div>
        <div class="table-responsive">
            <table class="table ga-table mb-0">
                <thead>
                    <tr>
                        <th>Issues or Concern</th>
                        <th>Program</th>
                        <th>Responsible Agency</th>
                        <th>Status</th>
                        <th class="text-end">View Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accepted as $row)
                        @php
                            $respStatus = $responseStatuses[$row->id] ?? 'pending';
                            $pillClass = match ($respStatus) {
                                'accepted' => 'is-accepted',
                                'rejected' => 'is-rejected',
                                default => 'is-pending',
                            };
                        @endphp
                        <tr data-dashboard-implan="{{ $row->id }}">
                            <td><div class="ga-cell-text font-weight-bold" style="color: #0f172a;">{{ $row->issues ?: 'No issue specified' }}</div></td>
                            <td><div class="ga-cell-text text-muted">{{ $row->program ?: 'No program specified' }}</div></td>
                            <td>
                                <div class="implan-responsible-agencies">
                                    @forelse (($row->agencies ?? []) as $aid)
                                        @php $ag = $agenciesById[$aid] ?? null; @endphp
                                        @if ($ag)
                                            <div class="implan-responsible-agency"
                                                 data-responsible-agency="{{ $ag->id }}"
                                                 title="{{ $ag->name }} ({{ $ag->acronym }})"
                                                 aria-label="{{ $ag->name }} ({{ $ag->acronym }})">
                                                @if ($ag->profile)
                                                    <img src="{{ asset('assets/logoAgency/'.$ag->profile) }}"
                                                         alt="{{ $ag->name }} ({{ $ag->acronym }})"
                                                         title="{{ $ag->name }} ({{ $ag->acronym }})">
                                                @else
                                                    <span class="implan-responsible-agency-fallback" aria-hidden="true">
                                                        {{ Str::upper(Str::substr($ag->acronym ?: $ag->name, 0, 4)) }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </div>
                            </td>
                            <td>
                                <span class="ga-status-pill {{ $pillClass }}">
                                    {{ ucfirst($respStatus) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('gov_agency.implan.show', $row) }}" class="ga-row-btn">
                                    <span>View</span>
                                    <i class="mdi mdi-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="mdi mdi-folder-outline d-block mb-2" style="font-size: 2.2rem; color: #94a3b8;"></i>
                                <span class="font-weight-bold">No data available for this agency.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
