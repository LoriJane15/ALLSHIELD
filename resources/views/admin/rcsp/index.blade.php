@extends('layouts.skydash-v')
@section('title', 'Retooled Community Support Program Forms - Bulk Submission & Review')
@section('heading', 'Retooled Community Support Program Forms & Review')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/rcsp-overview.css') }}">
@endpush

@php
    $pendingCount   = $tabs['pending']->count();
    $approvedCount  = $tabs['approved']->count();
    $returnedCount  = $tabs['returned']->count();
    $completedCount = $tabs['completed']->count();
    $totalCount     = $pendingCount + $approvedCount + $returnedCount + $completedCount;

    $pendingPct   = $totalCount > 0 ? round(($pendingCount / $totalCount) * 100) : 0;
    $returnedPct  = $totalCount > 0 ? round(($returnedCount / $totalCount) * 100) : 0;
    $completedPct = $totalCount > 0 ? round(($completedCount / $totalCount) * 100) : 0;

    $tabMeta = [
        'pending' => [
            'label' => 'Ongoing Submissions',
            'shortLabel' => 'Ongoing',
            'pillClass' => 'pill-amber',
            'statusClass' => 'status-ongoing',
            'icon' => 'mdi-progress-clock',
        ],
        'approved' => [
            'label' => 'Approved Submissions',
            'shortLabel' => 'Approved',
            'pillClass' => 'pill-royal',
            'statusClass' => 'status-approved',
            'icon' => 'mdi-check-circle-outline',
        ],
        'returned' => [
            'label' => 'Returned Forms',
            'shortLabel' => 'Returned',
            'pillClass' => 'pill-sky',
            'statusClass' => 'status-returned',
            'icon' => 'mdi-alert-circle-outline',
        ],
        'completed' => [
            'label' => 'Completed Documents',
            'shortLabel' => 'Completed',
            'pillClass' => 'pill-primary',
            'statusClass' => 'status-completed',
            'icon' => 'mdi-shield-check-outline',
        ],
    ];

    $uniqueMunicipalities = collect($tabs)
        ->flatten()
        ->map(fn ($b) => $b->municipality?->name)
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
            <h1 class="sa-hero-title">Retooled Community Support Program Bulk Submission &amp; Review</h1>
            <p class="sa-hero-subtitle">Review Retooled Community Support Program evaluation data, supporting evidence, and monitoring progress for barangays across Davao del Sur</p>
        </div>
        <div class="sa-header-chips">
            <span class="sa-header-chip">
                <i class="mdi mdi-clipboard-text-outline"></i>
                <strong>{{ number_format($totalCount) }}</strong>
                <span>Submissions</span>
            </span>
            <span class="sa-header-chip" title="Retention Policy">
                <span class="sa-pulse-dot"></span>
                <span>28-day document retention</span>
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
                    <span class="sa-stat-badge sa-badge-primary">All forms</span>
                </div>
                <div class="sa-stat-title">Total Submissions</div>
                <div class="sa-stat-number" style="color: var(--sa-primary);">{{ number_format($totalCount) }}</div>
                <div class="sa-stat-hint">Retooled Community Support Program barangay evaluation files</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-primary" style="width: {{ $totalCount > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-amber rcsp-stat-clickable is-selected-tab" data-tab-target="pending">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-progress-clock"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-amber">{{ $pendingPct }}% of total</span>
                </div>
                <div class="sa-stat-title">Ongoing Review</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ number_format($pendingCount) }}</div>
                <div class="sa-stat-hint">Awaiting Katuparan verification</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-amber" style="width: {{ $pendingPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-sky rcsp-stat-clickable" data-tab-target="returned">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-alert-circle-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-sky">{{ $returnedPct }}% returned</span>
                </div>
                <div class="sa-stat-title">Returned Forms</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ number_format($returnedCount) }}</div>
                <div class="sa-stat-hint">Flagged for Local Government Unit compliance</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-sky" style="width: {{ $returnedPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-royal rcsp-stat-clickable" data-tab-target="completed">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-royal">
                        <i class="mdi mdi-shield-check-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-royal">{{ $completedPct }}% completed</span>
                </div>
                <div class="sa-stat-title">Completed Documents</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ number_format($completedCount) }}</div>
                <div class="sa-stat-hint">{{ number_format($approvedCount) }} approved in active phase</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-royal" style="width: {{ $completedPct }}%;"></div>
            </div>
        </div>
    </div>

    {{-- Main Table Card --}}
    <div class="sa-card mb-0" id="rcspMainCard">
        <div class="sa-card-header">
            <div class="sa-card-header-left">
                <div class="sa-card-header-icon">
                    <i class="mdi mdi-clipboard-text-outline"></i>
                </div>
                <div>
                    <h3 class="sa-card-title">Retooled Community Support Program Evaluation Registry</h3>
                    <p class="sa-card-subtitle">Filter by review stage, city/municipality, or submission date</p>
                </div>
            </div>

            {{-- Segmented Tabs --}}
            <div class="sa-filter-tabs" role="tablist" id="rcspTabs">
                @foreach ($tabMeta as $key => $meta)
                    <button type="button" class="rcsp-tab-btn {{ $loop->first ? 'active' : '' }}"
                            id="btn-tab-{{ $key }}"
                            data-tab="{{ $key }}"
                            role="tab"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        <i class="mdi {{ $meta['icon'] }}"></i>
                        <span>{{ $meta['shortLabel'] }}</span>
                        <span class="rcsp-tab-pill {{ $meta['pillClass'] }}">
                            {{ $tabs[$key]->count() }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="sa-card-body">
            {{-- Filter Toolbar --}}
            <div class="rcsp-filters-bar">
                <div class="rcsp-filters-group" style="flex: 1 1 auto;">
                    <div class="sa-search-box" style="width: 310px;">
                        <i class="mdi mdi-magnify"></i>
                        <input type="text" id="rcspSearchInput" placeholder="Search barangay, municipality, or ID..." autocomplete="off">
                    </div>

                    @if ($uniqueMunicipalities->isNotEmpty())
                        <select id="muniFilterSelect" class="sa-filter-select">
                            <option value="">All Municipalities</option>
                            @foreach ($uniqueMunicipalities as $muni)
                                <option value="{{ strtolower($muni) }}">{{ $muni }}</option>
                            @endforeach
                        </select>
                    @endif

                    <input type="date" id="dateFilterInput" class="rcsp-filter-date" title="Filter by date">

                    <button type="button" id="btnResetFilters" class="sa-btn-clear d-none" title="Reset Filters">
                        <i class="mdi mdi-refresh"></i>
                        <span>Clear</span>
                    </button>
                </div>

                <span class="sa-stat-badge sa-badge-primary" id="rcspVisibleBadge">
                    {{ $tabs['pending']->count() }} shown
                </span>
            </div>

            {{-- Tab Panes --}}
            <div id="rcspTabPanes">
                @foreach ($tabMeta as $key => $meta)
                    <div class="tab-pane-content {{ $loop->first ? '' : 'd-none' }}" id="pane-{{ $key }}">
                        <div class="table-responsive">
                            <table class="sa-table" id="table-{{ $key }}">
                                <thead>
                                    <tr>
                                        <th style="min-width: 220px;">Form &amp; Submission</th>
                                        <th style="min-width: 170px;">Barangay</th>
                                        <th style="min-width: 165px;">City / Municipality</th>
                                        <th style="width: 120px;">Form ID</th>
                                        <th style="width: 110px;">Phase</th>
                                        <th style="width: 135px;">Status</th>
                                        <th class="text-end" style="width: 115px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($tabs[$key] as $b)
                                        @php
                                            $barangayName = $b->barangay?->name ?? ('Barangay #'.$b->barangay_id);
                                            $muniName = $b->municipality?->name ?? 'No Municipality';
                                            $formId = 'FILE-'.$b->id;
                                            $phaseNum = min(5, max(0, (int) $b->current_phase));
                                            $phaseText = 'Phase '.$b->current_phase;
                                            $generatedDate = $b->updated_at ? $b->updated_at->format('M d, Y g:i A') : ($b->created_at ? $b->created_at->format('M d, Y g:i A') : '—');
                                            $dateIso = $b->updated_at ? $b->updated_at->format('Y-m-d') : ($b->created_at ? $b->created_at->format('Y-m-d') : '');

                                            $searchableData = strtolower(implode(' ', [
                                                $barangayName,
                                                $muniName,
                                                $formId,
                                                $phaseText,
                                                $meta['label'],
                                                $dateIso,
                                            ]));
                                        @endphp
                                        <tr class="rcsp-table-row"
                                            data-search="{{ $searchableData }}"
                                            data-muni="{{ strtolower($muniName) }}"
                                            data-date="{{ $dateIso }}">
                                            <td>
                                                <div class="rcsp-form-cell">
                                                    <div class="rcsp-form-icon">
                                                        <i class="mdi mdi-file-document-outline"></i>
                                                    </div>
                                                    <div>
                                                        <div class="rcsp-form-title">Retooled Community Support Program Evaluation Form</div>
                                                        <div class="rcsp-form-meta">
                                                            <i class="mdi mdi-calendar-outline"></i>
                                                            <span>{{ $generatedDate }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="rcsp-location-cell">
                                                    <i class="mdi mdi-map-marker-outline"></i>
                                                    <span>{{ $barangayName }}</span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="text-muted fw-semibold">{{ $muniName }}</span>
                                            </td>
                                            <td>
                                                <span class="sa-username-badge">{{ $formId }}</span>
                                            </td>
                                            <td>
                                                <span class="rcsp-phase-pill phase-p{{ $phaseNum }}">
                                                    {{ $phaseText }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="sa-status-pill {{ $meta['statusClass'] }}">
                                                    <span class="sa-status-dot"></span>
                                                    <span>{{ $meta['shortLabel'] }}</span>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('admin.rcsp.show', $b) }}" class="rcsp-open-btn">
                                                    <span>Review</span>
                                                    <i class="mdi mdi-arrow-right"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr class="no-records-row">
                                            <td colspan="7">
                                                <div class="sa-empty-state">
                                                    <div class="sa-empty-icon">
                                                        <i class="mdi {{ $meta['icon'] }}"></i>
                                                    </div>
                                                    <div class="sa-empty-title">No Submissions in "{{ $meta['label'] }}"</div>
                                                    <p class="sa-empty-subtitle">
                                                        There are currently no submitted evaluation forms with this status.
                                                    </p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse

                                    {{-- Hidden dynamic empty search row --}}
                                    <tr class="no-filter-matches-row d-none">
                                        <td colspan="7">
                                            <div class="sa-empty-state">
                                                <div class="sa-empty-icon">
                                                    <i class="mdi mdi-magnify"></i>
                                                </div>
                                                <div class="sa-empty-title">No Matching Records</div>
                                                <p class="sa-empty-subtitle">
                                                    No evaluation forms match your active search keywords and filters.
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
        const tabButtons = document.querySelectorAll('.rcsp-tab-btn');
        const tabPanes = document.querySelectorAll('.tab-pane-content');
        const searchInput = document.getElementById('rcspSearchInput');
        const muniSelect = document.getElementById('muniFilterSelect');
        const dateInput = document.getElementById('dateFilterInput');
        const btnReset = document.getElementById('btnResetFilters');
        const statCards = document.querySelectorAll('[data-tab-target]');
        const visibleBadge = document.getElementById('rcspVisibleBadge');

        let currentActiveTab = 'pending';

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
                document.getElementById('rcspMainCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        function applyFilters() {
            const term = (searchInput?.value || '').toLowerCase().trim();
            const selectedMuni = (muniSelect?.value || '').toLowerCase().trim();
            const selectedDate = (dateInput?.value || '').trim();

            const isFiltered = term !== '' || selectedMuni !== '' || selectedDate !== '';
            if (btnReset) {
                btnReset.classList.toggle('d-none', !isFiltered);
            }

            const activePane = document.getElementById('pane-' + currentActiveTab);
            if (!activePane) return;

            const rows = activePane.querySelectorAll('.rcsp-table-row');
            let visibleCount = 0;

            rows.forEach(function (row) {
                const searchData = row.getAttribute('data-search') || '';
                const rowMuni = row.getAttribute('data-muni') || '';
                const rowDate = row.getAttribute('data-date') || '';

                const matchesSearch = !term || searchData.includes(term);
                const matchesMuni = !selectedMuni || rowMuni.includes(selectedMuni);
                const matchesDate = !selectedDate || rowDate === selectedDate;

                const visible = matchesSearch && matchesMuni && matchesDate;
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
        if (muniSelect) muniSelect.addEventListener('change', applyFilters);
        if (dateInput) dateInput.addEventListener('input', applyFilters);

        if (btnReset) {
            btnReset.addEventListener('click', function () {
                if (searchInput) searchInput.value = '';
                if (muniSelect) muniSelect.value = '';
                if (dateInput) dateInput.value = '';
                applyFilters();
            });
        }
    });
</script>
@endpush
