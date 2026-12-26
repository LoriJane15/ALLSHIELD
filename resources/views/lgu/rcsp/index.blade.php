@extends('layouts.skydash-v')
@section('title', 'Retooled Community Support Program Barangays')
@section('heading', 'Department of the Interior and Local Government — Local Government Unit')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/lgu-rcsp.css') }}">
@endpush

@php
    $municipalName = auth()->user()->municipality?->name ?? 'Municipality';
    $enrolledCount = (int) ($summary['enrolled'] ?? $rcspBarangays->total());
    $notStartedCount = (int) ($summary['not_started'] ?? 0);
    $ongoingCount = (int) ($summary['ongoing'] ?? 0);
    $completedCount = (int) ($summary['completed'] ?? 0);
    $availableCount = (int) ($summary['available'] ?? $available->count());

    $notStartedPct = $enrolledCount > 0 ? round(($notStartedCount / $enrolledCount) * 100) : 0;
    $ongoingPct = $enrolledCount > 0 ? round(($ongoingCount / $enrolledCount) * 100) : 0;
    $completedPct = $enrolledCount > 0 ? round(($completedCount / $enrolledCount) * 100) : 0;

    $progressPct = fn ($rb) => (int) round(($rb->current_phase / 5) * 100);
    $statusText = function ($rb) {
        $p = (int) round(($rb->current_phase / 5) * 100);

        return $p === 0
            ? 'Not Started'
            : ($p === 100 ? 'Completed' : 'Phase ' . $rb->current_phase . ' · Ongoing');
    };
    $statusClass = function ($rb) {
        $p = (int) round(($rb->current_phase / 5) * 100);

        return $p === 0 ? 'not-started' : ($p === 100 ? 'completed' : 'ongoing');
    };
@endphp

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    @include('rcsp._demo_notice')

    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">Retooled Community Support Program Barangay Evaluation</h1>
            <p class="sa-hero-subtitle">Register, monitor, and manage Retooled Community Support Program barangays in {{ $municipalName }}.</p>
        </div>
        <div class="sa-header-chips">
            <span class="sa-header-chip">
                <i class="mdi mdi-home-map-marker"></i>
                <strong>{{ $enrolledCount }}</strong>
                <span>Enrolled</span>
            </span>
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <strong>{{ $availableCount }}</strong>
                <span>Available</span>
            </span>
            <button type="button"
                    class="sa-header-btn-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#addRcspModal">
                <i class="mdi mdi-plus-circle-outline"></i>
                <span>Register Retooled Community Support Program Barangay</span>
            </button>
        </div>
    </div>

    {{-- 4-Pillar Summary KPI Cards --}}
    <div class="sa-stat-grid">
        <div class="sa-stat-card sa-card-accent-primary">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-primary">
                        <i class="mdi mdi-home-map-marker"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-primary">{{ $municipalName }}</span>
                </div>
                <div class="sa-stat-title">Enrolled Barangays</div>
                <div class="sa-stat-number" style="color: var(--sa-primary);">{{ $enrolledCount }}</div>
                <div class="sa-stat-hint">{{ $availableCount }} remaining unregistered</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-primary" style="width: {{ $enrolledCount > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-sky">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-alert-circle-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-sky">{{ $notStartedPct }}% pending</span>
                </div>
                <div class="sa-stat-title">Not Started</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ $notStartedCount }}</div>
                <div class="sa-stat-hint">Awaiting Phase 1 initiation</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-sky" style="width: {{ $notStartedPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-amber">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-progress-clock"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-amber">{{ $ongoingPct }}% active</span>
                </div>
                <div class="sa-stat-title">Ongoing Phases</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ $ongoingCount }}</div>
                <div class="sa-stat-hint">Phases 1 to 4 in progress</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-amber" style="width: {{ $ongoingPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-royal">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-royal">
                        <i class="mdi mdi-check-decagram"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-royal">{{ $completedPct }}% completed</span>
                </div>
                <div class="sa-stat-title">Completed</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ $completedCount }}</div>
                <div class="sa-stat-hint">All 5 Retooled Community Support Program phases cleared</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-royal" style="width: {{ $completedPct }}%;"></div>
            </div>
        </div>
    </div>

    {{-- Registered RCSP Barangays Table Card --}}
    <div class="sa-card">
        <div class="sa-card-header lgu-rcsp-toolbar">
            <div class="lgu-rcsp-toolbar-meta">
                <h2 class="sa-card-title">
                    <i class="mdi mdi-format-list-bulleted"></i>
                    <span>Registered Retooled Community Support Program Barangays</span>
                </h2>
                <p class="sa-card-subtitle mb-0">
                    @if(request('search'))
                        Showing {{ $rcspBarangays->total() }} result(s) for "{{ request('search') }}"
                    @else
                        Select a barangay row to open its Retooled Community Support Program monitoring form and phase checklist.
                    @endif
                </p>
            </div>

            <div class="lgu-rcsp-toolbar-controls">
                <form action="{{ route('lgu.rcsp.index') }}" method="GET" class="lgu-rcsp-search-form">
                    <div class="sa-search-box">
                        <i class="mdi mdi-magnify"></i>
                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Search barangay name..."
                               value="{{ request('search') }}"
                               aria-label="Search Retooled Community Support Program barangays">
                    </div>
                    @if(request('search'))
                        <a href="{{ route('lgu.rcsp.index') }}" class="sa-btn-clear">
                            <i class="mdi mdi-close"></i>
                            <span>Clear</span>
                        </a>
                    @endif
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table sa-table">
                <thead>
                    <tr>
                        <th>Barangay</th>
                        <th>Municipality / City</th>
                        <th>Province</th>
                        <th>Implementation Progress</th>
                        <th>Enrolled On</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rcspBarangays as $rb)
                        @php
                            $pct = $progressPct($rb);
                            $sClass = $statusClass($rb);
                            $sText = $statusText($rb);
                        @endphp
                        <tr>
                            <td>
                                <div class="lgu-rcsp-brgy-cell">
                                    <span class="lgu-rcsp-brgy-icon">
                                        <i class="mdi mdi-home-map-marker"></i>
                                    </span>
                                    <div>
                                        <div class="lgu-rcsp-brgy-name">{{ $rb->barangay?->name ?? '—' }}</div>
                                        <div class="lgu-rcsp-brgy-sub">Phase {{ (int) $rb->current_phase }} of 5</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="lgu-rcsp-muni-pill">
                                    <i class="mdi mdi-domain"></i>
                                    <span>{{ $rb->municipality?->name ?? $municipalName }}</span>
                                </span>
                            </td>
                            <td>
                                <span class="lgu-rcsp-province-text">{{ config('shield.jurisdiction.province_label') }}</span>
                            </td>
                            <td>
                                <div class="lgu-progress-box">
                                    <div class="lgu-progress-meta">
                                        <span class="lgu-progress-status-badge status-{{ $sClass }}">
                                            @if($sClass === 'completed')
                                                <i class="mdi mdi-check-decagram"></i>
                                            @elseif($sClass === 'not-started')
                                                <i class="mdi mdi-alert-circle-outline"></i>
                                            @else
                                                <i class="mdi mdi-progress-clock"></i>
                                            @endif
                                            <span>{{ $sText }}</span>
                                        </span>
                                        <span class="lgu-progress-pct">{{ $pct }}%</span>
                                    </div>
                                    <div class="lgu-progress-track">
                                        <div class="lgu-progress-fill fill-{{ $sClass }}" style="width: {{ $pct }}%;"></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="lgu-rcsp-date">
                                    <i class="mdi mdi-calendar-blank-outline"></i>
                                    <span>{{ $rb->created_at?->format('M d, Y') ?? '—' }}</span>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="lgu-rcsp-actions">
                                    <a href="{{ route('lgu.monitoring.show', $rb) }}"
                                       class="lgu-rcsp-view-btn"
                                       title="Manage Retooled Community Support Program Monitoring Form">
                                        <i class="mdi mdi-clipboard-check-outline"></i>
                                        <span>View Form</span>
                                        <i class="mdi mdi-chevron-right"></i>
                                    </a>

                                    <form method="POST"
                                          action="{{ route('lgu.rcsp.destroy', $rb) }}"
                                          class="d-inline"
                                          data-confirm="Remove Retooled Community Support Program barangay?"
                                          data-confirm-text="All recorded Retooled Community Support Program activities and documents for this barangay will be permanently deleted."
                                          data-confirm-button="Yes, remove">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="sa-icon-btn sa-icon-btn-delete"
                                                title="Remove Retooled Community Support Program Barangay"
                                                aria-label="Remove {{ $rb->barangay?->name ?? 'barangay' }}">
                                            <i class="mdi mdi-trash-can-outline"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="sa-empty-state">
                                    <i class="mdi mdi-folder-open-outline"></i>
                                    <h5>No Retooled Community Support Program Barangays Found</h5>
                                    @if(request('search'))
                                        <p class="mb-3">No registered barangays matched "{{ request('search') }}" in {{ $municipalName }}.</p>
                                        <a href="{{ route('lgu.rcsp.index') }}" class="sa-btn-clear">
                                            <i class="mdi mdi-close"></i>
                                            <span>Reset Search</span>
                                        </a>
                                    @else
                                        <p class="mb-3">Get started by enrolling priority barangays within {{ $municipalName }} for Retooled Community Support Program implementation tracking.</p>
                                        <button type="button"
                                                class="sa-header-btn-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#addRcspModal">
                                            <i class="mdi mdi-plus-circle-outline"></i>
                                            <span>Register First Barangay</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($rcspBarangays->total() > 0)
            <div class="lgu-rcsp-footer">
                <div class="lgu-rcsp-footer-info">
                    Showing {{ $rcspBarangays->firstItem() }}–{{ $rcspBarangays->lastItem() }} of {{ $rcspBarangays->total() }} registered barangays
                </div>
                @if($rcspBarangays->hasPages())
                    {{ $rcspBarangays->links() }}
                @endif
            </div>
        @endif
    </div>
</div>

{{-- Register RCSP Barangay Modal --}}
<div class="modal fade" id="addRcspModal" tabindex="-1" aria-labelledby="addRcspModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered clean-modal-dialog">
        <div class="modal-content clean-modal-content">
            <div class="modal-header clean-modal-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="clean-modal-icon">
                        <i class="mdi mdi-home-map-marker"></i>
                    </div>
                    <div>
                        <h5 class="clean-modal-title" id="addRcspModalLabel">Register Retooled Community Support Program Barangay</h5>
                        <p class="clean-modal-subtitle">Enroll a barangay in {{ $municipalName }} for Retooled Community Support Program tracking.</p>
                    </div>
                </div>
                <button type="button" class="lgu-rcsp-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="mdi mdi-close"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('lgu.rcsp.store') }}">
                @csrf
                <div class="modal-body clean-modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-uppercase text-muted mb-1">Jurisdiction Municipality</label>
                        <div class="lgu-rcsp-readonly-box">
                            <i class="mdi mdi-map-marker-radius"></i>
                            <span>{{ $municipalName }}, {{ config('shield.jurisdiction.province_label') }}</span>
                        </div>
                    </div>

                    <div>
                        <label for="rcspBarangaySelect" class="form-label small fw-bold text-uppercase text-muted mb-1">
                            Select Barangay <span class="text-danger">*</span>
                        </label>
                        <select id="rcspBarangaySelect"
                                name="barangay_id"
                                class="form-select modern-input @error('barangay_id') is-invalid @enderror"
                                required
                                {{ $available->isEmpty() ? 'disabled' : '' }}>
                            <option value="">Choose an unregistered barangay...</option>
                            @foreach($available as $b)
                                <option value="{{ $b->id }}" {{ old('barangay_id') == $b->id ? 'selected' : '' }}>
                                    {{ $b->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('barangay_id')
                            <div class="invalid-feedback d-block mt-1">{{ $message }}</div>
                        @enderror

                        @if($available->isEmpty())
                            <div class="lgu-rcsp-modal-alert">
                                <i class="mdi mdi-information-outline"></i>
                                <span>All barangays in {{ $municipalName }} are registered for Retooled Community Support Program tracking.</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="modal-footer clean-modal-footer">
                    <button type="button" class="lgu-rcsp-btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="sa-header-btn-primary" {{ $available->isEmpty() ? 'disabled' : '' }}>
                        <i class="mdi mdi-check"></i>
                        <span>Register Barangay</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modalEl = document.getElementById('addRcspModal');
        if (modalEl && window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });
</script>
@endif
@endpush
