@extends('layouts.skydash-v')
@section('title', $cluster['name'])
@section('heading', $cluster['name'].' Cluster')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/clusters-overview.css') }}">
@endpush

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    {{-- Executive Cluster Header --}}
    <div class="sa-page-header">
        <div class="cluster-profile-hero">
            <div class="cluster-profile-emblem">
                <img src="{{ asset('assets/img/cluster/'.$cluster['logo']) }}" alt="{{ $cluster['name'] }}">
            </div>
            <div>
                <h1 class="sa-hero-title">{{ $cluster['name'] }}</h1>
                <p class="sa-hero-subtitle">
                    Inter-Agency Executive Cluster &middot; {{ count($cluster['agencies']) }} Member {{ Str::plural('Agency', count($cluster['agencies'])) }}
                </p>
            </div>
        </div>
        <div class="sa-header-chips">
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <span>National Plan ELCAC</span>
            </span>
            <a href="{{ route('admin.clusters.index') }}" class="sa-header-chip">
                <i class="mdi mdi-arrow-left"></i>
                <span>Back to 12 Clusters</span>
            </a>
        </div>
    </div>

    <div class="cluster-profile-grid">
        {{-- Left Column: Mandate, Mission & Inter-Cluster Network --}}
        <div class="sa-card mb-0">
            <div class="sa-card-header">
                <div class="sa-card-header-left">
                    <div class="sa-card-header-icon">
                        <i class="mdi mdi-shield-outline"></i>
                    </div>
                    <div>
                        <h3 class="sa-card-title">Cluster Mandate</h3>
                        <p class="sa-card-subtitle">Objectives &amp; inter-cluster links</p>
                    </div>
                </div>
            </div>
            <div class="sa-card-body">
                <div class="cluster-meta-block">
                    <div class="cluster-meta-heading">
                        <i class="mdi mdi-bullseye-arrow" style="color: var(--sa-primary);"></i>
                        <span>Objective</span>
                    </div>
                    <p class="cluster-meta-text">
                        Coordinate and deliver interventions of the {{ $cluster['name'] }} to sustain the comprehensive reintegration and socio-economic wellbeing of Former Rebels.
                    </p>
                </div>

                <div class="cluster-meta-block">
                    <div class="cluster-meta-heading">
                        <i class="mdi mdi-flag-outline" style="color: var(--sa-amber);"></i>
                        <span>Mission &amp; Approach</span>
                    </div>
                    <p class="cluster-meta-text">
                        As part of the Whole-of-Nation Approach, this cluster mobilizes its member agencies to serve harmoniously within its specialized operating principle.
                    </p>
                </div>

                <div class="cluster-meta-block">
                    <div class="cluster-meta-heading">
                        <i class="mdi mdi-view-grid" style="color: var(--sa-royal);"></i>
                        <span>Inter-Cluster Network</span>
                    </div>
                    <div class="cluster-network-pills">
                        @foreach ($allClusters as $slugKey => $c)
                            <a href="{{ route('admin.clusters.show', $slugKey) }}"
                               title="{{ $c['name'] }}"
                               class="cluster-network-link {{ $slugKey === $slug ? 'is-current' : '' }}">
                                <img src="{{ asset('assets/img/cluster/'.$c['logo']) }}" alt="{{ $c['name'] }}">
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Member Agencies Roster --}}
        <div class="sa-card mb-0">
            <div class="sa-card-header">
                <div class="sa-card-header-left">
                    <div class="sa-card-header-icon" style="background: var(--sa-amber-light); color: var(--sa-amber); border-color: rgba(248, 160, 0, 0.24);">
                        <i class="mdi mdi-bank"></i>
                    </div>
                    <div>
                        <h3 class="sa-card-title">Member Agencies</h3>
                        <p class="sa-card-subtitle">Collaborative government roster assigned to this cluster</p>
                    </div>
                </div>
                <span class="sa-stat-badge sa-badge-primary">{{ count($cluster['agencies']) }} {{ Str::plural('agency', count($cluster['agencies'])) }}</span>
            </div>
            <div class="sa-card-body">
                @if (! empty($cluster['agencies']))
                    <div class="cluster-agencies-grid">
                        @foreach ($cluster['agencies'] as $agency)
                            <div class="cluster-agency-item">
                                <div class="sa-agency-logo-box">
                                    <img src="{{ asset('assets/'.$agency['img']) }}"
                                         alt="{{ $agency['acro'] }}"
                                         class="sa-agency-logo-img"
                                         onerror="this.src='{{ asset('assets/img/kc-logo.svg') }}'">
                                </div>
                                <div style="min-width: 0;">
                                    <span class="sa-acronym-pill">{{ $agency['acro'] }}</span>
                                    <div class="cluster-agency-name">{{ $agency['name'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="sa-empty-state">
                        <div class="sa-empty-icon"><i class="mdi mdi-bank"></i></div>
                        <div class="sa-empty-title">No Member Agencies Assigned</div>
                        <p class="sa-empty-subtitle">No agencies are currently assigned to this cluster.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
