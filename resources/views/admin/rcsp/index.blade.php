@extends('layouts.skydash-h')
@section('title', 'RCSP Forms - Bulk Submission & Review')
@section('heading', 'Bulk File Submission')

@php
    $pendingCount   = $tabs['pending']->count();
    $approvedCount  = $tabs['approved']->count();
    $returnedCount  = $tabs['returned']->count();
    $completedCount = $tabs['completed']->count();
    $totalCount     = $pendingCount + $approvedCount + $returnedCount + $completedCount;

    $tabMeta = [
        'pending' => [
            'label' => 'Ongoing Submissions',
            'shortLabel' => 'Ongoing',
            'pillClass' => 'pill-amber',
            'statusClass' => 'status-ongoing',
            'icon' => 'mdi-progress-clock',
            'badgeClass' => 'stat-amber',
            'iconWrap' => 'icon-amber',
        ],
        'approved' => [
            'label' => 'Approved Submissions',
            'shortLabel' => 'Approved',
            'pillClass' => 'pill-sky',
            'statusClass' => 'status-approved',
            'icon' => 'mdi-check-circle-outline',
            'badgeClass' => 'stat-sky',
            'iconWrap' => 'icon-sky',
        ],
        'returned' => [
            'label' => 'Returned Forms',
            'shortLabel' => 'Returned Form',
            'pillClass' => 'pill-rose',
            'statusClass' => 'status-returned',
            'icon' => 'mdi-alert-circle-outline',
            'badgeClass' => 'stat-rose',
            'iconWrap' => 'icon-rose',
        ],
        'completed' => [
            'label' => 'Completed Documents',
            'shortLabel' => 'Completed Document',
            'pillClass' => 'pill-emerald',
            'statusClass' => 'status-completed',
            'icon' => 'mdi-shield-check',
            'badgeClass' => 'stat-emerald',
            'iconWrap' => 'icon-emerald',
        ],
    ];

    // Collect distinct municipalities for dropdown filter
    $uniqueMunicipalities = collect($tabs)
        ->flatten()
        ->map(fn ($b) => $b->municipality?->name)
        ->filter()
        ->unique()
        ->sort()
        ->values();
@endphp

@section('content')
<div class="rcsp-overview-wrapper">
    {{-- Clean Executive Page Header --}}
    <div class="rcsp-page-header">
        <div class="rcsp-header-content">
            <div class="rcsp-header-icon">
                <i class="mdi mdi-clipboard-text-outline"></i>
            </div>
            <div>
                <h1 class="rcsp-title">Bulk File Submission &amp; Review</h1>
                <p class="rcsp-subtitle">
                    Add and manage RCSP evaluation data, documentation, and monitoring details for barangays across municipalities.
                </p>
            </div>
        </div>
        <div class="rcsp-policy-chip" title="Retention Policy">
            <i class="mdi mdi-information-outline"></i>
            <span>Documents retained for 28 days per policy</span>
        </div>
    </div>

    {{-- Top Executive KPI Summary Cards --}}
    <div class="row mb-4">
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="rcsp-stat-card stat-primary" id="cardTotal">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="rcsp-stat-value">{{ number_format($totalCount) }}</div>
                        <div class="rcsp-stat-label">Total Submissions</div>
                    </div>
                    <div class="rcsp-stat-icon-wrap icon-primary">
                        <i class="mdi mdi-file-document-box-multiple"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="rcsp-stat-card stat-amber" data-tab-target="tab-pending">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="rcsp-stat-value">{{ number_format($pendingCount) }}</div>
                        <div class="rcsp-stat-label">Ongoing Review</div>
                    </div>
                    <div class="rcsp-stat-icon-wrap icon-amber">
                        <i class="mdi mdi-progress-clock"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="rcsp-stat-card stat-rose" data-tab-target="tab-returned">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="rcsp-stat-value">{{ number_format($returnedCount) }}</div>
                        <div class="rcsp-stat-label">Returned Forms</div>
                    </div>
                    <div class="rcsp-stat-icon-wrap icon-rose">
                        <i class="mdi mdi-alert-circle-outline"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
            <div class="rcsp-stat-card stat-emerald" data-tab-target="tab-completed">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="rcsp-stat-value">{{ number_format($completedCount) }}</div>
                        <div class="rcsp-stat-label">Completed Documents</div>
                    </div>
                    <div class="rcsp-stat-icon-wrap icon-emerald">
                        <i class="mdi mdi-shield-check"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Table Container Card --}}
    <div class="rcsp-main-card">
        {{-- Controls Header Bar (Tabs & Interactive Filters) --}}
        <div class="rcsp-controls-bar">
            {{-- Segmented Tabs --}}
            <div class="rcsp-tab-nav" role="tablist" id="rcspTabs">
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

            {{-- Filter Group --}}
            <div class="rcsp-filters-wrap">
                <div class="rcsp-search-input-wrap">
                    <i class="mdi mdi-magnify"></i>
                    <input type="text" id="rcspSearchInput" class="rcsp-search-input" placeholder="Search barangay, municipality, ID..." autocomplete="off">
                </div>
                
                @if ($uniqueMunicipalities->isNotEmpty())
                    <select id="muniFilterSelect" class="rcsp-filter-select">
                        <option value="">All Municipalities</option>
                        @foreach ($uniqueMunicipalities as $muni)
                            <option value="{{ strtolower($muni) }}">{{ $muni }}</option>
                        @endforeach
                    </select>
                @endif

                <input type="date" id="dateFilterInput" class="rcsp-filter-date" title="Filter by date">
                
                <button type="button" id="btnResetFilters" class="btn btn-sm btn-outline-secondary d-none" style="border-radius: 8px; font-size: 0.8rem; padding: 0.45rem 0.85rem;" title="Reset Filters">
                    <i class="mdi mdi-filter-remove-outline"></i> Reset
                </button>
            </div>
        </div>

        {{-- Tab Panes --}}
        <div class="tab-content" id="rcspTabPanes">
            @foreach ($tabMeta as $key => $meta)
                <div class="tab-pane-content {{ $loop->first ? '' : 'd-none' }}" id="pane-{{ $key }}">
                    <div class="rcsp-table-container">
                        <table class="rcsp-modern-table" id="table-{{ $key }}">
                            <thead>
                                <tr>
                                    <th style="min-width: 230px;">Form &amp; Submission</th>
                                    <th style="min-width: 180px;">Barangay</th>
                                    <th style="min-width: 180px;">City / Municipality</th>
                                    <th style="min-width: 120px;">Form ID</th>
                                    <th style="min-width: 110px;">Phase</th>
                                    <th style="min-width: 130px;">Status</th>
                                    <th style="min-width: 110px; text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($tabs[$key] as $b)
                                    @php
                                        $barangayName = $b->barangay?->name ?? ('Barangay #'.$b->barangay_id);
                                        $muniName = $b->municipality?->name ?? 'No Municipality';
                                        $formId = 'FILE-'.$b->id;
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
                                            <div class="form-name-wrap">
                                                <div class="form-icon-badge">
                                                    <i class="mdi mdi-file-document-box"></i>
                                                </div>
                                                <div>
                                                    <div class="form-title-text">RCSP Evaluation Form</div>
                                                    <div class="form-meta-text">
                                                        <i class="mdi mdi-calendar"></i> {{ $generatedDate }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="location-name-text">
                                                <i class="mdi mdi-map-marker"></i>
                                                <span>{{ $barangayName }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="text-muted font-weight-medium">{{ $muniName }}</span>
                                        </td>
                                        <td>
                                            <span class="form-id-badge">{{ $formId }}</span>
                                        </td>
                                        <td>
                                            <span class="rcsp-phase-pill phase-p{{ $b->current_phase }}">
                                                {{ $phaseText }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="rcsp-status-pill {{ $meta['statusClass'] }}">
                                                <span class="status-dot"></span>
                                                <span>{{ $meta['shortLabel'] }}</span>
                                            </span>
                                        </td>
                                        <td style="text-align: right;">
                                            <a href="{{ route('admin.rcsp.show', $b) }}" class="rcsp-action-btn">
                                                <span>Review</span>
                                                <i class="mdi mdi-arrow-right"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="no-records-row">
                                        <td colspan="7">
                                            <div class="rcsp-empty-state">
                                                <div class="rcsp-empty-icon">
                                                    <i class="mdi {{ $meta['icon'] }}"></i>
                                                </div>
                                                <h4 class="rcsp-empty-title">No Submissions in "{{ $meta['label'] }}"</h4>
                                                <p class="rcsp-empty-subtitle">
                                                    There are currently no submitted evaluation forms with this status.
                                                </p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                                
                                {{-- Hidden dynamic empty search row --}}
                                <tr class="no-filter-matches-row d-none">
                                    <td colspan="7">
                                        <div class="rcsp-empty-state">
                                            <div class="rcsp-empty-icon">
                                                <i class="mdi mdi-magnify"></i>
                                            </div>
                                            <h4 class="rcsp-empty-title">No Matching Records</h4>
                                            <p class="rcsp-empty-subtitle">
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
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/rcsp-overview.css') }}">
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tabButtons = document.querySelectorAll('.rcsp-tab-btn');
        const tabPanes = document.querySelectorAll('.tab-pane-content');
        const searchInput = document.getElementById('rcspSearchInput');
        const muniSelect = document.getElementById('muniFilterSelect');
        const dateInput = document.getElementById('dateFilterInput');
        const btnReset = document.getElementById('btnResetFilters');
        const statCards = document.querySelectorAll('[data-tab-target]');

        let currentActiveTab = 'pending';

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
                document.querySelector('.rcsp-main-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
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

            rows.forEach(row => {
                const searchData = row.getAttribute('data-search') || '';
                const rowMuni = row.getAttribute('data-muni') || '';
                const rowDate = row.getAttribute('data-date') || '';

                const matchesSearch = !term || searchData.includes(term);
                const matchesMuni = !selectedMuni || rowMuni.includes(selectedMuni);
                const matchesDate = !selectedDate || rowDate === selectedDate;

                if (matchesSearch && matchesMuni && matchesDate) {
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
        if (muniSelect) muniSelect.addEventListener('change', applyFilters);
        if (dateInput) dateInput.addEventListener('input', applyFilters);

        if (btnReset) {
            btnReset.addEventListener('click', function() {
                if (searchInput) searchInput.value = '';
                if (muniSelect) muniSelect.value = '';
                if (dateInput) dateInput.value = '';
                applyFilters();
            });
        }
    });
</script>
@endpush
