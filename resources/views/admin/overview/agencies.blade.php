@extends('layouts.skydash-v')
@section('title', 'Agencies - Bulk Implementation Plan Submissions')
@section('heading', 'Agencies & Implementation Plan Submissions')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/agencies-overview.css') }}">
@endpush

@php
    $targetNames = fn ($im) => collect($im->target_areas ?? [])
        ->map(fn ($id) => $areaNames[$id] ?? "Area #$id")->filter()->implode(', ');

    $ongoingCount = $tabs['ongoing']->count();
    $awaitingCount = $tabs['awaiting']->count();
    $verifiedCount = $tabs['verified']->count();
    $totalCount = $ongoingCount + $awaitingCount + $verifiedCount;

    $ongoingPct = $totalCount > 0 ? round(($ongoingCount / $totalCount) * 100) : 0;
    $awaitingPct = $totalCount > 0 ? round(($awaitingCount / $totalCount) * 100) : 0;
    $verifiedPct = $totalCount > 0 ? round(($verifiedCount / $totalCount) * 100) : 0;

    $tabMeta = [
        'ongoing' => [
            'label' => 'Ongoing Execution',
            'shortLabel' => 'Ongoing',
            'pillClass' => 'pill-amber',
            'statusClass' => 'status-ongoing',
            'icon' => 'mdi-progress-clock',
        ],
        'awaiting' => [
            'label' => 'Awaiting Action',
            'shortLabel' => 'Awaiting Action',
            'pillClass' => 'pill-sky',
            'statusClass' => 'status-awaiting',
            'icon' => 'mdi-clock-alert-outline',
        ],
        'verified' => [
            'label' => 'Verified Plans',
            'shortLabel' => 'Verified',
            'pillClass' => 'pill-royal',
            'statusClass' => 'status-verified',
            'icon' => 'mdi-shield-check-outline',
        ],
    ];

    $uniqueTargetAreas = collect($tabs)
        ->flatten()
        ->flatMap(fn ($im) => collect($im->target_areas ?? [])->map(fn ($id) => $areaNames[$id] ?? null))
        ->filter()
        ->unique()
        ->sort()
        ->values();
@endphp

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">Bulk File Submission &amp; Tracking</h1>
            <p class="sa-hero-subtitle">Inter-Agency Implementation Plans (IMPLAN) monitoring, target community areas, and execution status</p>
        </div>
        <div class="sa-header-chips">
            <span class="sa-header-chip">
                <i class="mdi mdi-file-document-box-multiple-outline"></i>
                <strong>{{ number_format($totalCount) }}</strong>
                <span>Submissions</span>
            </span>
            <a href="{{ route('admin.implan.index') }}" class="sa-header-chip">
                <i class="mdi mdi-monitor-dashboard"></i>
                <span>Implementation Plan Monitoring</span>
            </a>
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <span>{{ now()->format('M d, Y') }}</span>
            </span>
        </div>
    </div>

    {{-- Top Executive KPI Summary Cards (4 Pillars) --}}
    <div class="sa-stat-grid">
        <div class="sa-stat-card sa-card-accent-primary" id="cardTotal">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-primary">
                        <i class="mdi mdi-file-document-box-multiple-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-primary">All records</span>
                </div>
                <div class="sa-stat-title">Total Submissions</div>
                <div class="sa-stat-number" style="color: var(--sa-primary);">{{ number_format($totalCount) }}</div>
                <div class="sa-stat-hint">Inter-agency Implementation Plan entries</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-primary" style="width: {{ $totalCount > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-amber agency-stat-clickable is-selected-tab" data-tab-target="ongoing">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-progress-clock"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-amber">{{ $ongoingPct }}% of total</span>
                </div>
                <div class="sa-stat-title">Ongoing Execution</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ number_format($ongoingCount) }}</div>
                <div class="sa-stat-hint">Active partner implementations</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-amber" style="width: {{ $ongoingPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-sky agency-stat-clickable" data-tab-target="awaiting">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-clock-alert-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-sky">{{ $awaitingPct }}% queued</span>
                </div>
                <div class="sa-stat-title">Awaiting Action</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ number_format($awaitingCount) }}</div>
                <div class="sa-stat-hint">Pending agency start</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-sky" style="width: {{ $awaitingPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-royal agency-stat-clickable" data-tab-target="verified">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-royal">
                        <i class="mdi mdi-shield-check-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-royal">{{ $verifiedPct }}% verified</span>
                </div>
                <div class="sa-stat-title">Verified Plans</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ number_format($verifiedCount) }}</div>
                <div class="sa-stat-hint">Confirmed completed plans</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-royal" style="width: {{ $verifiedPct }}%;"></div>
            </div>
        </div>
    </div>

    {{-- Main Table Card --}}
    <div class="sa-card mb-0" id="agencyMainCard">
        <div class="sa-card-header">
            <div class="sa-card-header-left">
                <div class="sa-card-header-icon">
                    <i class="mdi mdi-bank"></i>
                </div>
                <div>
                    <h3 class="sa-card-title">Implementation Plan Submissions Registry</h3>
                    <p class="sa-card-subtitle">Filter by execution status, target community area, or submission date</p>
                </div>
            </div>

            {{-- Segmented Tabs --}}
            <div class="sa-filter-tabs" role="tablist" id="agencyTabs">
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
        </div>

        <div class="sa-card-body">
            {{-- Filter Toolbar --}}
            <div class="agency-filters-bar">
                <div class="agency-filters-group" style="flex: 1 1 auto;">
                    <div class="sa-search-box" style="width: 320px;">
                        <i class="mdi mdi-magnify"></i>
                        <input type="text" id="agencySearchInput" placeholder="Search program, issue, or area..." autocomplete="off">
                    </div>

                    @if ($uniqueTargetAreas->isNotEmpty())
                        <select id="areaFilterSelect" class="sa-filter-select">
                            <option value="">All Target Areas</option>
                            @foreach ($uniqueTargetAreas as $area)
                                <option value="{{ strtolower($area) }}">{{ $area }}</option>
                            @endforeach
                        </select>
                    @endif

                    <input type="date" id="dateFilterInput" class="agency-filter-date" title="Filter by date">

                    <button type="button" id="btnResetFilters" class="sa-btn-clear d-none" title="Reset Filters">
                        <i class="mdi mdi-refresh"></i>
                        <span>Clear</span>
                    </button>
                </div>

                <span class="sa-stat-badge sa-badge-primary" id="agencyVisibleBadge">
                    {{ $tabs['ongoing']->count() }} shown
                </span>
            </div>

            {{-- Tab Panes --}}
            <div id="agencyTabPanes">
                @foreach ($tabMeta as $key => $meta)
                    <div class="tab-pane-content {{ $loop->first ? '' : 'd-none' }}" id="pane-{{ $key }}">
                        <div class="table-responsive">
                            <table class="sa-table" id="table-{{ $key }}">
                                <thead>
                                    <tr>
                                        <th style="min-width: 240px;">Program &amp; Initiative</th>
                                        <th style="min-width: 240px;">Issues &amp; Concerns</th>
                                        <th style="min-width: 210px;">Target Area</th>
                                        <th style="width: 150px;">Status</th>
                                        <th class="text-end" style="width: 120px;">Action</th>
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
                                                <div class="agency-program-cell">
                                                    <div class="agency-program-icon">
                                                        <i class="mdi mdi-file-document-outline"></i>
                                                    </div>
                                                    <div>
                                                        <div class="agency-program-title">{{ $im->program ?: 'Untitled Program' }}</div>
                                                        @if ($uploadedDate)
                                                            <div class="agency-program-meta">
                                                                <i class="mdi mdi-calendar-outline"></i>
                                                                <span>{{ $uploadedDate }}</span>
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
                                                    <span class="sa-scope-badge agency-target-pill" title="{{ $tNames }}">
                                                        <i class="mdi mdi-map-marker-outline"></i>
                                                        <span class="text-truncate">{{ $tNames }}</span>
                                                    </span>
                                                @else
                                                    <span class="text-muted small">&mdash;</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="sa-status-pill {{ $meta['statusClass'] }}">
                                                    <span class="sa-status-dot"></span>
                                                    <span>{{ $im->status }}</span>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('admin.implan.show', $im) }}" class="agency-open-btn">
                                                    <span>Open</span>
                                                    <i class="mdi mdi-arrow-right"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr class="no-records-row">
                                            <td colspan="5">
                                                <div class="sa-empty-state">
                                                    <div class="sa-empty-icon">
                                                        <i class="mdi {{ $meta['icon'] }}"></i>
                                                    </div>
                                                    <div class="sa-empty-title">No Submissions in "{{ $meta['label'] }}"</div>
                                                    <p class="sa-empty-subtitle">
                                                        There are currently no implementation plan records with this status.
                                                    </p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse

                                    {{-- Hidden dynamic empty search row --}}
                                    <tr class="no-filter-matches-row d-none">
                                        <td colspan="5">
                                            <div class="sa-empty-state">
                                                <div class="sa-empty-icon">
                                                    <i class="mdi mdi-magnify"></i>
                                                </div>
                                                <div class="sa-empty-title">No Matching Records</div>
                                                <p class="sa-empty-subtitle">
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
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabButtons = document.querySelectorAll('.agency-tab-btn');
        const tabPanes = document.querySelectorAll('.tab-pane-content');
        const searchInput = document.getElementById('agencySearchInput');
        const areaSelect = document.getElementById('areaFilterSelect');
        const dateInput = document.getElementById('dateFilterInput');
        const btnReset = document.getElementById('btnResetFilters');
        const statCards = document.querySelectorAll('[data-tab-target]');
        const visibleBadge = document.getElementById('agencyVisibleBadge');

        let currentActiveTab = 'ongoing';

        function switchTab(tabKey) {
            currentActiveTab = tabKey;

            tabButtons.forEach(function (btn) {
                const isActive = btn.getAttribute('data-tab') === tabKey;
                btn.classList.toggle('active', isActive);
                btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            statCards.forEach(function (card) {
                card.classList.toggle('is-selected-tab', card.getAttribute('data-tab-target') === tabKey);
            });

            tabPanes.forEach(function (pane) {
                pane.classList.toggle('d-none', pane.id !== 'pane-' + tabKey);
            });

            applyFilters();
        }

        tabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                switchTab(this.getAttribute('data-tab'));
            });
        });

        statCards.forEach(function (card) {
            card.addEventListener('click', function () {
                switchTab(this.getAttribute('data-tab-target'));
                document.getElementById('agencyMainCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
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

            rows.forEach(function (row) {
                const searchData = row.getAttribute('data-search') || '';
                const rowArea = row.getAttribute('data-area') || '';
                const rowDate = row.getAttribute('data-date') || '';

                const matchesSearch = !term || searchData.includes(term);
                const matchesArea = !selectedArea || rowArea.includes(selectedArea);
                const matchesDate = !selectedDate || rowDate === selectedDate;

                const visible = matchesSearch && matchesArea && matchesDate;
                row.style.display = visible ? '' : 'none';
                if (visible) visibleCount++;
            });

            if (visibleBadge) {
                visibleBadge.textContent = visibleCount + ' shown';
            }

            const noFilterRow = activePane.querySelector('.no-filter-matches-row');
            if (noFilterRow) {
                noFilterRow.classList.toggle('d-none', !(visibleCount === 0 && rows.length > 0));
            }
        }

        if (searchInput) searchInput.addEventListener('input', applyFilters);
        if (areaSelect) areaSelect.addEventListener('change', applyFilters);
        if (dateInput) dateInput.addEventListener('input', applyFilters);

        if (btnReset) {
            btnReset.addEventListener('click', function () {
                if (searchInput) searchInput.value = '';
                if (areaSelect) areaSelect.value = '';
                if (dateInput) dateInput.value = '';
                applyFilters();
            });
        }
    });
</script>
@endpush
