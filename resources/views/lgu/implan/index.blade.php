@extends('layouts.skydash-v')
@section('title', 'IMPLAN')
@section('heading', 'DILG — LGU')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/lgu-implan.css') }}">
@endpush

@php
    $badgeClass = fn ($s) => match (strtolower(trim($s))) {
        'ongoing' => 'badge-ongoing',
        'submitted' => 'badge-submitted',
        'verified' => 'badge-verified',
        'not yet started', 'not started' => 'badge-notstarted',
        default => 'badge-forverification',
    };
    $badgeIcon = fn ($s) => match (strtolower(trim($s))) {
        'ongoing' => 'mdi-progress-clock',
        'submitted' => 'mdi-send-check',
        'verified' => 'mdi-check-decagram',
        'not yet started', 'not started' => 'mdi-pause-circle-outline',
        default => 'mdi-help-circle-outline',
    };
@endphp

@section('content')
<div class="lgu-implan-wrapper">
    {{-- Page Header --}}
    <div class="impl-header">
        <div class="impl-header-left">
            <div class="impl-header-icon">
                <i class="mdi mdi-clipboard-text-outline"></i>
            </div>
            <div>
                <h1 class="impl-title">Implementation Plans (IMPLAN)</h1>
                <p class="impl-subtitle">Track priority needs, coordinate responsible agencies, and monitor verified execution milestones.</p>
            </div>
        </div>
        <div class="impl-date-pill">
            <i class="mdi mdi-calendar-check"></i>
            <span>{{ now()->format('l, d F Y') }}</span>
        </div>
    </div>

    {{-- Status Metric Cards --}}
    <div class="row g-3 mb-4">
        {{-- Ongoing --}}
        <div class="col-sm-6 col-xl-3">
            <div class="impl-stat-card card-ongoing">
                <div class="impl-stat-icon icon-ongoing">
                    <i class="mdi mdi-progress-clock"></i>
                </div>
                <div>
                    <div class="impl-stat-value text-primary">{{ $counts['ongoing'] }}</div>
                    <div class="impl-stat-label">Ongoing</div>
                </div>
            </div>
        </div>

        {{-- Submitted --}}
        <div class="col-sm-6 col-xl-3">
            <div class="impl-stat-card card-submitted">
                <div class="impl-stat-icon icon-submitted">
                    <i class="mdi mdi-send-check"></i>
                </div>
                <div>
                    <div class="impl-stat-value" style="color: var(--impl-indigo);">{{ $counts['submitted'] }}</div>
                    <div class="impl-stat-label">Submitted</div>
                </div>
            </div>
        </div>

        {{-- Historical Verified --}}
        <div class="col-sm-6 col-xl-3">
            <div class="impl-stat-card card-verified">
                <div class="impl-stat-icon icon-verified">
                    <i class="mdi mdi-check-decagram"></i>
                </div>
                <div>
                    <div class="impl-stat-value text-success">{{ $counts['verified'] }}</div>
                    <div class="impl-stat-label">Verified</div>
                </div>
            </div>
        </div>

        {{-- Not Yet Started --}}
        <div class="col-sm-6 col-xl-3">
            <div class="impl-stat-card card-pending">
                <div class="impl-stat-icon icon-pending">
                    <i class="mdi mdi-pause-circle-outline"></i>
                </div>
                <div>
                    <div class="impl-stat-value text-danger">{{ $counts['not_started'] }}</div>
                    <div class="impl-stat-label">Not Yet Started</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Action Toolbar --}}
    <div class="impl-toolbar">
        <a href="{{ route('lgu.implan.official') }}" class="btn-impl-official">
            <i class="mdi mdi-table-large"></i>
            <span>Official Municipality IMPLAN</span>
        </a>
        <button type="button" class="btn-impl-add" data-bs-toggle="modal" data-bs-target="#addImplanModal">
            <i class="mdi mdi-plus-circle-outline" style="font-size: 1.1rem;"></i>
            <span>Add Implementation</span>
        </button>
    </div>

    {{-- Main IMPLAN List Card --}}
    <div class="impl-main-card">
        <div class="impl-list">
            @forelse ($implans as $im)
                <div class="impl-item">
                    <div class="impl-avatar-wrap">
                        <i class="mdi mdi-file-document-box-check"></i>
                    </div>
                    <div class="impl-content">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                    <h5 class="impl-issue-title mb-0">{{ $im->issues ?: 'Untitled Priority Need' }}</h5>
                                    <span class="impl-badge {{ $badgeClass($im->status) }}">
                                        <i class="mdi {{ $badgeIcon($im->status) }}"></i>
                                        <span>{{ ucfirst($im->status) }}</span>
                                    </span>
                                </div>
                                <div class="impl-meta">
                                    <span class="impl-meta-tag">
                                        <i class="mdi mdi-calendar-blank-outline"></i>
                                        <span>{{ $im->uploaded_at?->format('M d, Y') ?? 'Recently added' }}</span>
                                    </span>
                                    <span>•</span>
                                    <span class="impl-meta-tag">
                                        <i class="mdi mdi-domain"></i>
                                        <span>{{ count($im->agencies ?? []) }} Responsible {{ count($im->agencies ?? []) === 1 ? 'Agency' : 'Agencies' }}</span>
                                    </span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <a href="{{ route('lgu.implan.show', $im) }}" class="btn-impl-open">
                                    <span>Open Details</span>
                                    <i class="mdi mdi-chevron-right"></i>
                                </a>
                                @if ($im->can_manage)
                                    <form method="POST" action="{{ route('lgu.implan.destroy', $im) }}"
                                          data-confirm="Delete this Implementation Plan?"
                                          data-confirm-title="Confirm Deletion"
                                          data-confirm-action="Delete Record"
                                          class="d-inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-impl-delete" title="Delete record">
                                            <i class="mdi mdi-trash-can-outline"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <i class="mdi mdi-clipboard-text-clock-outline d-block mb-2" style="font-size: 2.75rem; opacity: 0.35;"></i>
                    <h6 class="font-weight-bold text-dark mb-1">No Implementation Plans Created</h6>
                    <p class="small text-muted mb-3">Add a new identified priority need to begin delegating and tracking agency assignments.</p>
                    <button type="button" class="btn-impl-add" data-bs-toggle="modal" data-bs-target="#addImplanModal">
                        <i class="mdi mdi-plus"></i> Add First Implementation
                    </button>
                </div>
            @endforelse
        </div>

        @if ($implans->hasPages())
            <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                {{ $implans->links() }}
            </div>
        @endif
    </div>

    {{-- Modern Add Implementation Modal --}}
    <div class="modal fade" id="addImplanModal" tabindex="-1" aria-labelledby="addImplanModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content impl-modal-content">
                <div class="modal-header impl-modal-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="impl-modal-icon-badge">
                            <i class="ti-plus"></i>
                        </div>
                        <div>
                            <h5 class="modal-title impl-modal-title" id="addImplanModalLabel">Identified Priority Need</h5>
                            <p class="modal-subtitle impl-modal-subtitle">Define issues or concerns to be addressed and assign target areas &amp; agencies.</p>
                        </div>
                    </div>
                    <button type="button" class="impl-modal-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <i class="ti-close"></i>
                    </button>
                </div>
                <div class="modal-body impl-modal-body">
                    <form method="POST" action="{{ route('lgu.implan.store') }}">
                        @csrf
                        @php
                            $selectedTargetAreas = array_map('strval', (array) old('target_areas', []));
                            $selectedAgencies = array_map('strval', (array) old('agencies', []));
                        @endphp
                        <div class="mb-3">
                            <label class="impl-form-label">Issues and Concerns to be Addressed <span class="text-danger">*</span></label>
                            <textarea name="issues" rows="3" required class="form-control impl-textarea" placeholder="Specify the community issue, project requirement, or priority intervention...">{{ old('issues') }}</textarea>
                            @error('issues')
                                <p class="mt-1 text-danger small mb-0">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <label class="impl-form-label">Target Area (RCSP Barangays)</label>
                                <div class="impl-selector-box">
                                    @forelse ($targetAreas as $area)
                                        <label class="impl-check-label" for="implan-target-area-{{ $area['id'] }}">
                                            <input type="checkbox" name="target_areas[]" value="{{ $area['id'] }}" class="form-check-input" id="implan-target-area-{{ $area['id'] }}" @checked(in_array((string) $area['id'], $selectedTargetAreas, true))>
                                            <span>{{ $area['name'] }}</span>
                                        </label>
                                    @empty
                                        <p class="text-muted small mb-0 p-1">No enrolled RCSP barangays found.</p>
                                    @endforelse
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label class="impl-form-label">Responsible Agency</label>
                                <div class="impl-selector-box">
                                    @foreach ($agencies as $agency)
                                        <label class="impl-check-label" for="implan-responsible-agency-{{ $agency->id }}">
                                            <input type="checkbox" name="agencies[]" value="{{ $agency->id }}" class="form-check-input" id="implan-responsible-agency-{{ $agency->id }}" @checked(in_array((string) $agency->id, $selectedAgencies, true))>
                                            <span>{{ $agency->acronym }} — {{ $agency->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <button type="button" class="btn-impl-cancel" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn-impl-save">
                                <i class="ti-check me-1"></i> Save Implementation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@if ($errors->any())
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modalEl = document.getElementById('addImplanModal');
                if (modalEl) {
                    new bootstrap.Modal(modalEl).show();
                }
            });
        </script>
    @endpush
@endif

