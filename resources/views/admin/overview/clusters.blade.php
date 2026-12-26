@extends('layouts.skydash-v')
@section('title', 'Clusters')
@section('heading', 'SHIELD Clusters')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/clusters-overview.css') }}">
@endpush

@php
    $clustersConfig = config('shield_clusters') ?? [];

    // 12 Clusters in orbital sequence (--i 0..11)
    $wheel = [
        'basic-services' => [
            'name'     => 'Basic Services',
            'fullName' => 'Basic Services Cluster',
            'img'      => 'basic services.png',
            'desc'     => 'Ensures delivery of fundamental health, education, utilities, and social welfare services to beneficiary communities.',
        ],
        'livelihood' => [
            'name'     => 'Livelihood & Employment',
            'fullName' => 'Poverty Reduction, Livelihood and Employment Cluster',
            'img'      => 'livelihood.png',
            'desc'     => 'Provides sustainable livelihood assistance, entrepreneurial training, and employment facilitation for former rebels.',
        ],
        'comprehensive' => [
            'name'     => 'Enhanced Comprehensive Local Integration Program & Amnesty',
            'fullName' => 'Enhanced Comprehensive Local Integration Program and Amnesty Program Cluster',
            'img'      => 'comprehensive.png',
            'desc'     => 'Oversees reintegration, financial packages, housing, and official amnesty facilitation across government agencies.',
        ],
        'cooperation' => [
            'name'     => 'Legal Cooperation',
            'fullName' => 'Legal Cooperation Cluster',
            'img'      => 'cooperation.png',
            'desc'     => 'Handles legal assistance, court clearances, and judicial coordination for surfaced beneficiaries.',
        ],
        'empowerment' => [
            'name'     => 'Local Government Unit Empowerment',
            'fullName' => 'Local Government Empowerment Cluster',
            'img'      => 'empowerment.png',
            'desc'     => 'Strengthens municipal and provincial local government units in grassroots peace, governance, and development.',
        ],
        'enforcement' => [
            'name'     => 'Peace & Enforcement',
            'fullName' => 'Peace, Law Enforcement, and Development Support Cluster',
            'img'      => 'enforcement.png',
            'desc'     => 'Maintains territorial stability, rule of law, and supportive law enforcement in cleared priority areas.',
        ],
        'infrastructure' => [
            'name'     => 'Infrastructure & Resource',
            'fullName' => 'Infrastructure & Resource Management Cluster',
            'img'      => 'infrastructure.png',
            'desc'     => 'Implements farm-to-market roads, bridges, rural electrification, and critical water systems.',
        ],
        'international' => [
            'name'     => 'International Engagement',
            'fullName' => 'International Engagement Cluster',
            'img'      => 'international.png',
            'desc'     => 'Coordinates diplomatic outreach, overseas community engagement, and international peace alignment.',
        ],
        'local-peace' => [
            'name'     => 'Local Peace Engagement',
            'fullName' => 'Localized Peace Engagement Cluster',
            'img'      => 'local peace.png',
            'desc'     => 'Facilitates community dialogues, traditional leader mediation, and local peace council initiatives.',
        ],
        'sectoral' => [
            'name'     => 'Sectoral Unification',
            'fullName' => 'Sectoral Unification, Capacity-Building, Empowerment, and Mobilization Cluster',
            'img'      => 'sectoral.png',
            'desc'     => 'Mobilizes youth, indigenous peoples, labor, women, and civil society sectors toward lasting unity.',
        ],
        'situational' => [
            'name'     => 'Situational Awareness',
            'fullName' => 'Situational Awareness and Knowledge Management Cluster',
            'img'      => 'situational.png',
            'desc'     => 'Consolidates real-time field data, research analytics, and operational intelligence for decision-makers.',
        ],
        'strategic' => [
            'name'     => 'Strategic Communication',
            'fullName' => 'Strategic Communication Cluster',
            'img'      => 'strategic.png',
            'desc'     => 'Disseminates verified information, public advocacy campaigns, and peace narratives nationwide.',
        ],
    ];

    $totalImplans = (int) ($rollup['total'] ?? 0);
    $verifiedImplans = (int) ($rollup['verified'] ?? 0);
    $ongoingImplans = (int) ($rollup['ongoing'] ?? 0);
    $pendingImplans = (int) ($rollup['for_verification'] ?? 0);

    $verifiedPct = $totalImplans > 0 ? round(($verifiedImplans / $totalImplans) * 100) : 0;
    $ongoingPct = $totalImplans > 0 ? round(($ongoingImplans / $totalImplans) * 100) : 0;
    $pendingPct = $totalImplans > 0 ? round(($pendingImplans / $totalImplans) * 100) : 0;
@endphp

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    {{-- Executive Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">12 Inter-Agency Clusters</h1>
            <p class="sa-hero-subtitle">Whole-of-Nation coordination across Katuparan Center's specialized ELCAC clusters and member agencies</p>
        </div>
        <div class="sa-header-chips">
            <span class="sa-header-chip">
                <i class="mdi mdi-view-grid"></i>
                <strong>{{ count($wheel) }}</strong>
                <span>Clusters</span>
            </span>
            <a href="{{ route('admin.implan.index') }}" class="sa-header-chip">
                <i class="mdi mdi-clipboard-text-outline"></i>
                <strong>{{ number_format($totalImplans) }}</strong>
                <span>Implementation Plans</span>
            </a>
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <span>National Plan ELCAC</span>
            </span>
        </div>
    </div>

    {{-- Top Executive Metric Cards (4 Pillars) --}}
    <div class="sa-stat-grid">
        <div class="sa-stat-card sa-card-accent-primary">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-primary">
                        <i class="mdi mdi-file-document-box-multiple-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-primary">All clusters</span>
                </div>
                <div class="sa-stat-title">Total Implementation Plans</div>
                <div class="sa-stat-number" style="color: var(--sa-primary);">{{ number_format($totalImplans) }}</div>
                <div class="sa-stat-hint">Harmonized across {{ count($wheel) }} clusters</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-primary" style="width: {{ $totalImplans > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-royal">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-royal">
                        <i class="mdi mdi-shield-check-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-royal">{{ $verifiedPct }}% verified</span>
                </div>
                <div class="sa-stat-title">Verified Implementation Plans</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ number_format($verifiedImplans) }}</div>
                <div class="sa-stat-hint">Confirmed implementation plans</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-royal" style="width: {{ $verifiedPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-sky">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-progress-clock"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-sky">{{ $ongoingPct }}% active</span>
                </div>
                <div class="sa-stat-title">Ongoing Execution</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ number_format($ongoingImplans) }}</div>
                <div class="sa-stat-hint">Active inter-agency programs</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-sky" style="width: {{ $ongoingPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-amber">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-alert-circle-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-amber">{{ $pendingPct }}% queue</span>
                </div>
                <div class="sa-stat-title">For Verification</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ number_format($pendingImplans) }}</div>
                <div class="sa-stat-hint">Awaiting verification review</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-amber" style="width: {{ $pendingPct }}%;"></div>
            </div>
        </div>
    </div>

    {{-- Main Clusters Workspace Card --}}
    <div class="sa-card mb-0">
        <div class="sa-card-header">
            <div class="sa-card-header-left">
                <div class="sa-card-header-icon">
                    <i class="mdi mdi-domain"></i>
                </div>
                <div>
                    <h3 class="sa-card-title">Cluster Directory &amp; Ecosystem</h3>
                    <p class="sa-card-subtitle">Browse cluster mandates, member agencies, or explore the 12-cluster ecosystem wheel</p>
                </div>
            </div>
            <div class="cluster-view-tabs" role="tablist" aria-label="Cluster view mode">
                <button type="button" class="cluster-view-tab is-active" data-cluster-tab="directory" aria-selected="true">
                    <i class="mdi mdi-view-grid"></i>
                    <span>Directory (12)</span>
                </button>
                <button type="button" class="cluster-view-tab" data-cluster-tab="orbital" aria-selected="false">
                    <i class="mdi mdi-radar"></i>
                    <span>Orbital Ecosystem</span>
                </button>
            </div>
        </div>

        <div class="sa-card-body">
            {{-- Panel 1: Cluster Directory (Default) --}}
            <div data-cluster-panel="directory">
                <div class="cluster-toolbar">
                    <div class="sa-search-box" style="width: 340px;">
                        <i class="mdi mdi-magnify"></i>
                        <input type="text" id="clusterFilterInput" placeholder="Filter clusters by name, agency, or mandate..." autocomplete="off">
                    </div>
                    <span class="cluster-count-note" id="clusterMatchCount">Showing {{ count($wheel) }} of {{ count($wheel) }} clusters</span>
                </div>

                <div class="cluster-cards-grid" id="clusterGridContainer">
                    @foreach ($wheel as $slug => $data)
                        @php
                            $agencies = $clustersConfig[$slug]['agencies'] ?? [];
                            $agencyCount = count($agencies);
                            $agencyAcronyms = collect($agencies)->pluck('acro')->filter()->values();
                            $searchTokens = strtolower(
                                $data['fullName'] . ' ' . $data['name'] . ' ' . $data['desc'] . ' ' . $agencyAcronyms->implode(' ')
                            );
                        @endphp
                        <div class="cluster-grid-item" data-cluster-name="{{ $searchTokens }}">
                            <a href="{{ route('admin.clusters.show', $slug) }}" class="cluster-directory-card">
                                <div class="cluster-card-top">
                                    <div class="cluster-card-emblem">
                                        <img src="{{ asset('assets/img/cluster/'.$data['img']) }}" alt="{{ $data['name'] }}">
                                    </div>
                                    <div class="cluster-card-title-wrap">
                                        <h4 class="cluster-card-name" title="{{ $data['fullName'] }}">{{ $data['name'] }}</h4>
                                        <span class="cluster-agency-pill">
                                            <i class="mdi mdi-bank"></i> {{ $agencyCount }} {{ Str::plural('Agency', $agencyCount) }}
                                        </span>
                                    </div>
                                </div>

                                <p class="cluster-card-desc">{{ $data['desc'] }}</p>

                                @if ($agencyAcronyms->isNotEmpty())
                                    <div class="cluster-agency-preview">
                                        @foreach ($agencyAcronyms->take(4) as $acro)
                                            <span class="cluster-agency-chip">{{ $acro }}</span>
                                        @endforeach
                                        @if ($agencyAcronyms->count() > 4)
                                            <span class="cluster-agency-chip is-more">+{{ $agencyAcronyms->count() - 4 }}</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="cluster-card-footer">
                                    <span>View Cluster Profile</span>
                                    <i class="mdi mdi-arrow-right"></i>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>

                <div class="sa-empty-state d-none" id="clusterEmptyState">
                    <div class="sa-empty-icon"><i class="mdi mdi-domain"></i></div>
                    <div class="sa-empty-title">No Matching Clusters</div>
                    <p class="sa-empty-subtitle">Try another keyword, cluster name, or agency acronym.</p>
                </div>
            </div>

            {{-- Panel 2: Orbital Ecosystem Wheel --}}
            <div data-cluster-panel="orbital" class="d-none">
                <div class="orbital-stage-card" id="orbitalView">
                    <div class="orbital-radar-ring ring-outer"></div>
                    <div class="orbital-radar-ring ring-track"></div>
                    <div class="orbital-radar-ring ring-inner"></div>

                    <div class="central-hub" title="Katuparan Center">
                        <img src="{{ asset('landing/img/allshield_crest_center.png') }}" alt="ALLSHIELD Crest">
                    </div>

                    <div class="orbit-nodes-container">
                        @foreach ($wheel as $slug => $data)
                            @php
                                $agencyCount = isset($clustersConfig[$slug]['agencies']) ? count($clustersConfig[$slug]['agencies']) : 0;
                            @endphp
                            <div class="orbit-node" style="--i: {{ $loop->index }};" title="{{ $data['fullName'] }}">
                                <a href="{{ route('admin.clusters.show', $slug) }}">
                                    <img src="{{ asset('assets/img/cluster/'.$data['img']) }}" alt="{{ $data['name'] }}">
                                    <div class="orbit-node-tooltip">
                                        {{ $data['name'] }}
                                        @if ($agencyCount > 0)
                                            &bull; {{ $agencyCount }} {{ Str::plural('Agency', $agencyCount) }}
                                        @endif
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>

                    <div class="orbital-stage-caption">
                        <span class="orbital-stage-hint">
                            <i class="mdi mdi-cursor-default-click-outline"></i>
                            Select any cluster emblem to open its agency roster
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabs = document.querySelectorAll('[data-cluster-tab]');
        const panels = document.querySelectorAll('[data-cluster-panel]');

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                const target = tab.getAttribute('data-cluster-tab');
                tabs.forEach(function (btn) {
                    const active = btn === tab;
                    btn.classList.toggle('is-active', active);
                    btn.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                panels.forEach(function (panel) {
                    panel.classList.toggle('d-none', panel.getAttribute('data-cluster-panel') !== target);
                });
            });
        });

        const filterInput = document.getElementById('clusterFilterInput');
        const clusterItems = document.querySelectorAll('.cluster-grid-item');
        const matchCount = document.getElementById('clusterMatchCount');
        const emptyState = document.getElementById('clusterEmptyState');
        const total = clusterItems.length;

        if (filterInput) {
            filterInput.addEventListener('input', function (e) {
                const term = e.target.value.toLowerCase().trim();
                let visible = 0;

                clusterItems.forEach(function (item) {
                    const text = item.getAttribute('data-cluster-name') || '';
                    const match = !term || text.includes(term);
                    item.classList.toggle('d-none', !match);
                    if (match) visible++;
                });

                if (matchCount) {
                    matchCount.textContent = 'Showing ' + visible + ' of ' + total + ' clusters';
                }
                if (emptyState) {
                    emptyState.classList.toggle('d-none', visible > 0);
                }
            });
        }
    });
</script>
@endpush
