@extends('layouts.skydash-h')
@section('title', 'Agencies - Bulk IMPLAN Submissions')
@section('heading', 'Bulk File Submission - IMPLAN')

@php
    $targetNames = fn ($im) => collect($im->target_areas ?? [])
        ->map(fn ($id) => $areaNames[$id] ?? "Area #$id")->filter()->implode(', ');

    $ongoingCount = $tabs['ongoing']->count();
    $awaitingCount = $tabs['awaiting']->count();
    $verifiedCount = $tabs['verified']->count();
    $totalCount = $ongoingCount + $awaitingCount + $verifiedCount;

    $tabMeta = [
        'ongoing' => [
            'label' => 'Ongoing Execution',
            'shortLabel' => 'Ongoing',
            'pillClass' => 'pill-amber',
            'statusClass' => 'status-ongoing',
            'icon' => 'mdi-progress-clock',
            'badgeClass' => 'stat-amber',
            'iconWrap' => 'icon-amber',
        ],
        'awaiting' => [
            'label' => 'Awaiting Action',
            'shortLabel' => 'Awaiting Action',
            'pillClass' => 'pill-rose',
            'statusClass' => 'status-awaiting',
            'icon' => 'mdi-clock-alert-outline',
            'badgeClass' => 'stat-rose',
            'iconWrap' => 'icon-rose',
        ],
        'verified' => [
            'label' => 'Verified Plans',
            'shortLabel' => 'Verified',
            'pillClass' => 'pill-emerald',
            'statusClass' => 'status-verified',
            'icon' => 'mdi-shield-check',
            'badgeClass' => 'stat-emerald',
            'iconWrap' => 'icon-emerald',
        ],
    ];

    // Collect distinct target areas for dropdown filter
    $uniqueTargetAreas = collect($tabs)
        ->flatten()
        ->flatMap(fn ($im) => collect($im->target_areas ?? [])->map(fn ($id) => $areaNames[$id] ?? null))
        ->filter()
        ->unique()
        ->sort()
        ->values();
@endphp

@section('content')
<div class="agencies-overview-wrapper">
    {{-- Clean Executive Page Header --}}
    <div class="agencies-page-header">
        <div class="agencies-header-content">
            <div class="agencies-header-icon">
                <i class="mdi mdi-bank"></i>
            </div>
            <div>
                <h1 class="agencies-title">Bulk File Submission &amp; Tracking</h1>
                <p class="agencies-subtitle">
                    Inter-Agency Implementation Plans (IMPLAN) monitoring, target community areas, and execution status.
                </p>
            </div>
        </div>
    </div>

    {{-- Top Executive KPI Summary Cards --}}
    <div class="row mb-4">
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="agency-stat-card stat-primary" id="cardTotal">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="agency-stat-value">{{ number_format($totalCount) }}</div>
                        <div class="agency-stat-label">Total Submissions</div>
                    </div>
                    <div class="agency-stat-icon-wrap icon-primary">
                        <i class="mdi mdi-file-document-box-multiple"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="agency-stat-card stat-amber" data-tab-target="tab-ongoing">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="agency-stat-value">{{ number_format($ongoingCount) }}</div>
                        <div class="agency-stat-label">Ongoing Execution</div>
                    </div>
                    <div class="agency-stat-icon-wrap icon-amber">
                        <i class="mdi mdi-progress-clock"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="agency-stat-card stat-rose" data-tab-target="tab-awaiting">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="agency-stat-value">{{ number_format($awaitingCount) }}</div>
                        <div class="agency-stat-label">Awaiting Action</div>
                    </div>
                    <div class="agency-stat-icon-wrap icon-rose">
                        <i class="mdi mdi-clock-alert-outline"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="agency-stat-card stat-emerald" data-tab-target="tab-verified">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="agency-stat-value">{{ number_format($verifiedCount) }}</div>
                        <div class="agency-stat-label">Verified Plans</div>
                    </div>
                    <div class="agency-stat-icon-wrap icon-emerald">
                        <i class="mdi mdi-shield-check"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Table Container Card --}}
    <div class="agency-main-card">
        {{-- Controls Header Bar (Tabs & Interactive Filters) --}}
        <div class="agency-controls-bar">
            {{-- Segmented Tabs --}}
            <div class="agency-tab-nav" role="tablist" id="agencyTabs">
                @foreach ($tabMeta as $key => $meta)
                    <button type="button" class="agency-tab-btn {{ $loop->first ? 'active' : '' }}"
                            id="btn-tab-{{ $key }}"
                            data-tab="{{ $key }}"
                            role="tab"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        <i class="mdi {{ $meta['icon'] }}"></i>
                        <span>{{ $meta['shortLabel'] }}</span>
                        <span class="agency-tab-pill {{ $meta['pillClass'] }}">
                            {{ $tabs[$key]->count() }}
                        </span>
                    </button>
                @endforeach
            </div>

            {{-- Filter Group --}}
            <div class="agency-filters-wrap">
                <div class="agency-search-input-wrap">
                    <i class="mdi mdi-magnify"></i>
                    <input type="text" id="agencySearchInput" class="agency-search-input" placeholder="Search program, issue, or area..." autocomplete="off">
                </div>
                
                @if ($uniqueTargetAreas->isNotEmpty())
                    <select id="areaFilterSelect" class="agency-filter-select">
                        <option value="">All Target Areas</option>
                        @foreach ($uniqueTargetAreas as $area)
                            <option value="{{ strtolower($area) }}">{{ $area }}</option>
                        @endforeach
                    </select>
                @endif

                <input type="date" id="dateFilterInput" class="agency-filter-date" title="Filter by date">
                
                <button type="button" id="btnResetFilters" class="btn btn-sm btn-outline-secondary d-none" style="border-radius: 8px; font-size: 0.8rem; padding: 0.45rem 0.85rem;" title="Reset Filters">
                    <i class="mdi mdi-filter-remove-outline"></i> Reset
                </button>
            </div>
        </div>

        {{-- Tab Panes --}}
        <div class="tab-content" id="agencyTabPanes">
            @foreach ($tabMeta as $key => $meta)
                <div class="tab-pane-content {{ $loop->first ? '' : 'd-none' }}" id="pane-{{ $key }}">
                    <div class="agency-table-container">
                        <table class="agency-modern-table" id="table-{{ $key }}">
                            <thead>
                                <tr>
                                    <th style="min-width: 240px;">Program &amp; Initiative</th>
                                    <th style="min-width: 260px;">Issues &amp; Concerns</th>
                                    <th style="min-width: 220px;">Target Area</th>
                                    <th style="min-width: 140px;">Status</th>
                                    <th style="min-width: 110px; text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($tabs[$key] as $im)
                                    @php
                                        $tNames = $targetNames($im);
                                        $uploadedDate = $im->uploaded_at ? $im->uploaded_at->format('M d, Y') : ($im->created_at ? $im->created_at->format('M d, Y') : null);
                                        $searchableData = strtolower(implode(' ', [
                                            $im->program ?? '',
                                            $im->issues ?? '',
                                            $tNames ?? '',
                                            $im->status ?? '',
                                            $im->uploaded_at ? $im->uploaded_at->format('Y-m-d') : '',
                                        ]));
                                    @endphp
                                    <tr class="agency-table-row"
                                        data-search="{{ $searchableData }}"
                                        data-area="{{ strtolower($tNames) }}"
                                        data-date="{{ $im->uploaded_at ? $im->uploaded_at->format('Y-m-d') : ($im->created_at ? $im->created_at->format('Y-m-d') : '') }}">
                                        <td>
                                            <div class="program-name-wrap">
                                                <div class="program-icon-badge">
                                                    <i class="mdi mdi-file-document-box"></i>
                                                </div>
                                                <div>
                                                    <div class="program-title-text">{{ $im->program ?: 'Untitled Program' }}</div>
                                                    @if ($uploadedDate)
                                                        <div class="program-meta-text">
                                                            <i class="mdi mdi-calendar"></i> {{ $uploadedDate }}
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="agency-issue-text" title="{{ $im->issues }}">
                                                {{ $im->issues ?: '—' }}
                                            </div>
                                        </td>
                                        <td>
                                            @if ($tNames)
                                                <span class="target-area-pill" title="{{ $tNames }}">
                                                    <i class="mdi mdi-map-marker"></i>
                                                    <span>{{ $tNames }}</span>
                                                </span>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="agency-status-pill {{ $meta['statusClass'] }}">
                                                <span class="status-dot"></span>
                                                <span>{{ $im->status }}</span>
                                            </span>
                                        </td>
                                        <td style="text-align: right;">
                                            <a href="{{ route('admin.implan.show', $im) }}" class="agency-action-btn">
                                                <span>Open</span>
                                                <i class="mdi mdi-arrow-right"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="no-records-row">
                                        <td colspan="5">
                                            <div class="agency-empty-state">
                                                <div class="agency-empty-icon">
                                                    <i class="mdi {{ $meta['icon'] }}"></i>
                                                </div>
                                                <h4 class="agency-empty-title">No Submissions in "{{ $meta['label'] }}"</h4>
                                                <p class="agency-empty-subtitle">
                                                    There are currently no implementation plan records with this status.
                                                </p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                                
                                {{-- Hidden dynamic empty search row --}}
                                <tr class="no-filter-matches-row d-none">
                                    <td colspan="5">
                                        <div class="agency-empty-state">
                                            <div class="agency-empty-icon">
                                                <i class="mdi mdi-magnify"></i>
                                            </div>
                                            <h4 class="agency-empty-title">No Matching Records</h4>
                                            <p class="agency-empty-subtitle">
                                                No submissions match your active filter and search keywords.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/agencies-overview.css') }}">
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tabButtons = document.querySelectorAll('.agency-tab-btn');
        const tabPanes = document.querySelectorAll('.tab-pane-content');
        const searchInput = document.getElementById('agencySearchInput');
        const areaSelect = document.getElementById('areaFilterSelect');
        const dateInput = document.getElementById('dateFilterInput');
        const btnReset = document.getElementById('btnResetFilters');
        const statCards = document.querySelectorAll('[data-tab-target]');

        let currentActiveTab = 'ongoing';

        function switchTab(tabKey) {
            currentActiveTab = tabKey;

            tabButtons.forEach(btn => {
                const isActive = btn.getAttribute('data-tab') === tabKey;
                btn.classList.toggle('active', isActive);
                btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            tabPanes.forEach(pane => {
                if (pane.id === 'pane-' + tabKey) {
                    pane.classList.remove('d-none');
                } else {
                    pane.classList.add('d-none');
                }
            });

            applyFilters();
        }

        tabButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                switchTab(this.getAttribute('data-tab'));
            });
        });

        statCards.forEach(card => {
            card.addEventListener('click', function() {
                const targetTab = this.getAttribute('data-tab-target').replace('tab-', '');
                switchTab(targetTab);
                document.querySelector('.agency-main-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        function applyFilters() {
            const term = (searchInput?.value || '').toLowerCase().trim();
            const selectedArea = (areaSelect?.value || '').toLowerCase().trim();
            const selectedDate = (dateInput?.value || '').trim();

            const isFiltered = term !== '' || selectedArea !== '' || selectedDate !== '';
            if (btnReset) {
                btnReset.classList.toggle('d-none', !isFiltered);
            }

            const activePane = document.getElementById('pane-' + currentActiveTab);
            if (!activePane) return;

            const rows = activePane.querySelectorAll('.agency-table-row');
            let visibleCount = 0;

            rows.forEach(row => {
                const searchData = row.getAttribute('data-search') || '';
                const rowArea = row.getAttribute('data-area') || '';
                const rowDate = row.getAttribute('data-date') || '';

                const matchesSearch = !term || searchData.includes(term);
                const matchesArea = !selectedArea || rowArea.includes(selectedArea);
                const matchesDate = !selectedDate || rowDate === selectedDate;

                if (matchesSearch && matchesArea && matchesDate) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            const noFilterRow = activePane.querySelector('.no-filter-matches-row');

            if (noFilterRow) {
                if (visibleCount === 0 && rows.length > 0) {
                    noFilterRow.classList.remove('d-none');
                } else {
                    noFilterRow.classList.add('d-none');
                }
            }
        }

        if (searchInput) searchInput.addEventListener('input', applyFilters);
        if (areaSelect) areaSelect.addEventListener('change', applyFilters);
        if (dateInput) dateInput.addEventListener('input', applyFilters);

        if (btnReset) {
            btnReset.addEventListener('click', function() {
                if (searchInput) searchInput.value = '';
                if (areaSelect) areaSelect.value = '';
                if (dateInput) dateInput.value = '';
                applyFilters();
            });
        }
    });
</script>
@endpush
