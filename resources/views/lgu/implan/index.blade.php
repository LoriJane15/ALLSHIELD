@extends('layouts.skydash-v')
@section('title', 'Implementation Plan')
@section('heading', 'Department of the Interior and Local Government — Local Government Unit')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/lgu-implan.css') }}">
@endpush

@php
    $municipalName = auth()->user()->municipality?->name ?? 'Municipality';
    $totalRaw = (int) ($counts['total'] ?? 0);
    $totalDenom = max(1, $totalRaw);
    $ongoingCount = (int) ($counts['ongoing'] ?? 0);
    $submittedCount = (int) ($counts['submitted'] ?? 0);
    $verifiedCount = (int) ($counts['verified'] ?? 0);
    $notStartedCount = (int) ($counts['not_started'] ?? 0);

    $ongoingPct = $totalRaw > 0 ? round(($ongoingCount / $totalDenom) * 100) : 0;
    $submittedPct = $totalRaw > 0 ? round(($submittedCount / $totalDenom) * 100) : 0;
    $verifiedPct = $totalRaw > 0 ? round(($verifiedCount / $totalDenom) * 100) : 0;
    $notStartedPct = $totalRaw > 0 ? round(($notStartedCount / $totalDenom) * 100) : 0;

    $pillClass = fn ($s) => match (strtolower(trim((string) $s))) {
        'ongoing' => 'ongoing',
        'submitted' => 'submitted',
        'verified' => 'verified',
        'not yet started', 'not started' => 'not-started',
        default => 'pending',
    };
@endphp

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">Implementation Plans (IMPLAN)</h1>
            <p class="sa-hero-subtitle">Track priority needs, coordinate responsible agencies, and monitor verified execution milestones for {{ $municipalName }}.</p>
        </div>
        <div class="sa-header-chips">
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <span>{{ now()->format('M d, Y') }}</span>
            </span>
            <a href="{{ route('lgu.implan.official') }}" class="lgu-impl-btn-official">
                <i class="mdi mdi-table-large"></i>
                <span>Official Municipality Implementation Plan</span>
            </a>
            <button type="button"
                    class="sa-header-btn-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#addImplanModal">
                <i class="mdi mdi-plus-circle-outline"></i>
                <span>Add Implementation</span>
            </button>
        </div>
    </div>

    {{-- 4-Pillar Status KPI Cards --}}
    <div class="sa-stat-grid">
        <div class="sa-stat-card sa-card-accent-amber">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-progress-clock"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-amber">{{ $ongoingPct }}% active</span>
                </div>
                <div class="sa-stat-title">Ongoing</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ $ongoingCount }}</div>
                <div class="sa-stat-hint">Active implementation plans</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-amber" style="width: {{ $ongoingPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-sky">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-send"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-sky">{{ $submittedPct }}% queued</span>
                </div>
                <div class="sa-stat-title">Submitted</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ $submittedCount }}</div>
                <div class="sa-stat-hint">Submitted for verification</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-sky" style="width: {{ $submittedPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-royal">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-royal">
                        <i class="mdi mdi-check-decagram"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-royal">{{ $verifiedPct }}% verified</span>
                </div>
                <div class="sa-stat-title">Verified</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ $verifiedCount }}</div>
                <div class="sa-stat-hint">Verified completion records</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-royal" style="width: {{ $verifiedPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-primary">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-primary">
                        <i class="mdi mdi-pause-circle-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-primary">{{ $notStartedPct }}% pending</span>
                </div>
                <div class="sa-stat-title">Not Yet Started</div>
                <div class="sa-stat-number" style="color: var(--sa-primary);">{{ $notStartedCount }}</div>
                <div class="sa-stat-hint">Awaiting agency kick-off</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-primary" style="width: {{ $notStartedPct }}%;"></div>
            </div>
        </div>
    </div>

    {{-- Implementation Plans Directory Card --}}
    <div class="sa-card">
        <div class="sa-card-header lgu-impl-dir-header">
            <div>
                <h2 class="sa-card-title">
                    <i class="mdi mdi-clipboard-text-outline"></i>
                    <span>Priority Implementation Plans</span>
                </h2>
                <p class="sa-card-subtitle mb-0">
                    Open any record to coordinate agency action items, target barangays, and documentation.
                </p>
            </div>
            <span class="sa-header-chip">
                <strong>{{ $implans->total() }}</strong>
                <span>{{ \Illuminate\Support\Str::plural('Record', $implans->total()) }}</span>
            </span>
        </div>

        @if ($implans->isNotEmpty())
            <div class="lgu-impl-list">
                @foreach ($implans as $im)
                    <div class="lgu-impl-item">
                        <div class="lgu-impl-item-left">
                            <div class="lgu-impl-item-icon">
                                <i class="mdi mdi-file-document-box-check"></i>
                            </div>
                            <div class="lgu-impl-item-main">
                                <div class="lgu-impl-title-row">
                                    <h5 class="lgu-impl-issue-title">{{ $im->issues ?: 'Untitled Priority Need' }}</h5>
                                    <span class="sa-status-pill {{ $pillClass($im->status) }}">
                                        <span class="sa-status-dot"></span>
                                        <span>{{ ucfirst($im->status) }}</span>
                                    </span>
                                </div>
                                <div class="lgu-impl-meta">
                                    <span class="lgu-impl-meta-tag">
                                        <i class="mdi mdi-calendar-blank-outline"></i>
                                        <span>{{ $im->uploaded_at?->format('M d, Y') ?? 'Recently added' }}</span>
                                    </span>
                                    <span class="lgu-impl-meta-tag">
                                        <i class="mdi mdi-domain"></i>
                                        <span>Responsible Agency/Agencies: {{ (int) ($im->responsible_agency_count ?? count($im->agencies ?? [])) }}</span>
                                    </span>
                                    <span class="lgu-impl-meta-tag">
                                        <i class="mdi mdi-file-check"></i>
                                        <span>{{ (int) ($im->documentation_submitted_count ?? 0) }} of {{ (int) ($im->responsible_agency_count ?? count($im->agencies ?? [])) }} responsible agencies submitted Mode of Verification</span>
                                    </span>
                                    <span class="lgu-impl-meta-tag">
                                        <i class="mdi mdi-map-marker-radius"></i>
                                        <span>{{ count($im->target_areas ?? []) }} Target {{ count($im->target_areas ?? []) === 1 ? 'Barangay' : 'Barangays' }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="lgu-impl-item-actions">
                            <a href="{{ route('lgu.implan.show', $im) }}" class="lgu-impl-open-btn">
                                <span>Open Details</span>
                                <i class="mdi mdi-chevron-right"></i>
                            </a>
                            @if ($im->can_manage)
                                <form method="POST"
                                      action="{{ route('lgu.implan.destroy', $im) }}"
                                      data-confirm="Delete this Implementation Plan?"
                                      data-confirm-title="Confirm Deletion"
                                      data-confirm-action="Delete Record"
                                      class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="sa-icon-btn sa-icon-btn-delete"
                                            title="Delete record"
                                            aria-label="Delete implementation plan">
                                        <i class="mdi mdi-trash-can-outline"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($implans->hasPages())
                <div class="lgu-impl-footer">
                    <div class="lgu-impl-footer-info">
                        Showing {{ $implans->firstItem() }}–{{ $implans->lastItem() }} of {{ $implans->total() }} plans
                    </div>
                    {{ $implans->links() }}
                </div>
            @endif
        @else
            <div class="sa-empty-state">
                <i class="mdi mdi-clipboard-text-outline"></i>
                <h5>No Implementation Plans Created</h5>
                <p class="mb-3">Add a new identified priority need to begin delegating and tracking agency assignments.</p>
                <button type="button"
                        class="sa-header-btn-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#addImplanModal">
                    <i class="mdi mdi-plus-circle-outline"></i>
                    <span>Add First Implementation</span>
                </button>
            </div>
        @endif
    </div>
</div>

{{-- Identified Priority Need Modal --}}
<div class="modal fade" id="addImplanModal" tabindex="-1" aria-labelledby="addImplanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg clean-modal-dialog">
        <div class="modal-content clean-modal-content">
            <div class="modal-header clean-modal-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="clean-modal-icon">
                        <i class="mdi mdi-clipboard-text-outline"></i>
                    </div>
                    <div>
                        <h5 class="clean-modal-title" id="addImplanModalLabel">Identified Priority Need</h5>
                        <p class="clean-modal-subtitle">Define issues or concerns to be addressed and assign target areas &amp; agencies.</p>
                    </div>
                </div>
                <button type="button" class="lgu-impl-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="mdi mdi-close"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('lgu.implan.store') }}">
                @csrf
                @php
                    $selectedTargetAreas = array_map('strval', (array) old('target_areas', []));
                    $selectedAgencies = array_map('strval', (array) old('agencies', []));
                @endphp
                <div class="modal-body clean-modal-body">
                    <div class="mb-3">
                        <div class="lgu-impl-field-head">
                            <label for="implanIssuesInput" class="lgu-impl-field-label">
                                Issues and Concerns to be Addressed <span class="text-danger">*</span>
                            </label>
                        </div>
                        <textarea id="implanIssuesInput"
                                  name="issues"
                                  rows="3"
                                  required
                                  class="form-control modern-input lgu-impl-textarea @error('issues') is-invalid @enderror"
                                  placeholder="Specify the community issue, project requirement, or priority intervention...">{{ old('issues') }}</textarea>
                        @error('issues')
                            <div class="invalid-feedback d-block mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="lgu-impl-field-head">
                                <span class="lgu-impl-field-label">Target Area (Retooled Community Support Program Barangays)</span>
                                <span class="lgu-impl-field-count">{{ count($targetAreas) }} Enrolled</span>
                            </div>
                            <div class="lgu-impl-selector-box">
                                @forelse ($targetAreas as $area)
                                    <label class="lgu-impl-check-item form-check-label" for="implan-target-area-{{ $area['id'] }}">
                                        <input type="checkbox" name="target_areas[]" value="{{ $area['id'] }}" class="form-check-input" id="implan-target-area-{{ $area['id'] }}" @checked(in_array((string) $area['id'], $selectedTargetAreas, true))>
                                        <span>{{ $area['name'] }}</span>
                                    </label>
                                @empty
                                    <p class="text-muted small mb-0 p-2">No enrolled Retooled Community Support Program barangays found.</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="lgu-impl-field-head">
                                <span class="lgu-impl-field-label">Responsible Agency</span>
                                <span class="lgu-impl-field-count">{{ count($agencies) }} Available</span>
                            </div>
                            <div class="lgu-impl-selector-box">
                                @forelse ($agencies as $agency)
                                    <label class="lgu-impl-check-item form-check-label" for="implan-responsible-agency-{{ $agency->id }}">
                                        <input type="checkbox" name="agencies[]" value="{{ $agency->id }}" class="form-check-input" id="implan-responsible-agency-{{ $agency->id }}" @checked(in_array((string) $agency->id, $selectedAgencies, true))>
                                        <span>{{ $agency->acronym }} — {{ $agency->name }}</span>
                                    </label>
                                @empty
                                    <p class="text-muted small mb-0 p-2">No government agencies available.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer clean-modal-footer">
                    <button type="button" class="sa-btn-clear" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="sa-header-btn-primary">
                        <i class="mdi mdi-check"></i>
                        <span>Save Implementation</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@if ($errors->any())
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modalEl = document.getElementById('addImplanModal');
                if (modalEl && window.bootstrap?.Modal) {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            });
        </script>
    @endpush
@endif
