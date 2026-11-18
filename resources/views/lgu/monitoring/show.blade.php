@extends('layouts.skydash-v')
@section('title', 'Monitoring Form')
@section('heading', 'DILG — LGU')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/lgu-monitoring.css') }}">
@endpush

@php
    $statusClass = fn ($s) => match ($s) {
        'submitted', 'updated' => 'badge-submitted',
        'approved' => 'badge-approved',
        'disapproved' => 'badge-disapproved',
        'to be conducted' => 'badge-tobeconducted',
        'to be complied' => 'badge-tobecomplied',
        default => 'badge-pending',
    };
    $statusIcon = fn ($s) => match ($s) {
        'approved' => 'mdi-check-circle',
        'disapproved' => 'mdi-close-circle',
        'submitted', 'updated' => 'mdi-clock-outline',
        'to be conducted', 'to be complied' => 'mdi-alert-circle-outline',
        default => 'mdi-help-circle-outline',
    };
    $cur = $rcspBarangay->current_phase;
    $returnedStatuses = ['disapproved', 'to be complied', 'to be conducted'];
    $allApproved = $activities->isNotEmpty() && $activities->every(function ($activity) use ($forms) {
        $form = $forms->get($activity->id);

        return $form?->status === 'approved' && filled($form->file);
    });
@endphp

@section('content')
<div class="lgu-monitoring-wrapper">
    @if ($rcspBarangay->catalog_key === 'rcsp-demo-v1')
        @include('rcsp._demo_notice')
    @endif
    @if ($errors->any())
        <div class="alert alert-danger mb-3 rounded-3 shadow-sm">
            <div class="d-flex align-items-center gap-2 mb-1">
                <i class="mdi mdi-alert-octagon text-danger fs-5"></i>
                <strong class="text-danger">Please correct the following errors:</strong>
            </div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Page Header --}}
    <div class="mon-page-header">
        <div class="mon-header-left">
            <div class="mon-header-icon">
                <i class="mdi mdi-file-document-edit-outline"></i>
            </div>
            <div>
                <h1 class="mon-title">RCSP Implementation Monitoring Form — <span class="barangay-highlight">{{ $rcspBarangay->barangay?->name }}</span></h1>
                <p class="mon-subtitle">Pursuant to Unnumbered Memoranda (Sept 10 &amp; 30, 2019) &amp; MC No. 2019-169 (Oct 11, 2019) · {{ $rcspBarangay->municipality?->name }}</p>
            </div>
        </div>
        <div class="mon-header-actions">
            <button type="button" data-bs-toggle="modal" data-bs-target="#phasesModal" class="btn-mon-phases">
                <i class="mdi mdi-format-list-checks"></i>
                <span>View Phases</span>
            </button>
            <a href="{{ route('lgu.rcsp.index') }}" class="btn-mon-back">
                <i class="mdi mdi-arrow-left"></i>
                <span>Back</span>
            </a>
        </div>
    </div>

    {{-- Stepper Progress Tracker --}}
    <div class="mon-stepper-card">
        <div class="mon-stepper">
            @php $allDone = $rcspBarangay->status === 'Completed'; @endphp
            @foreach ($phases as $p)
                @php
                    $isCompleted = ($allDone || $p->number < $cur);
                    $isCurrent = ($p->number === $cur && !$allDone);
                    $state = $isCompleted ? 'completed' : ($isCurrent ? 'current' : 'disabled');
                @endphp
                <div class="mon-step {{ $state }}">
                    <div class="mon-step-circle">
                        @if ($isCompleted)
                            <i class="mdi mdi-check"></i>
                        @else
                            {{ str_pad($p->number, 2, '0', STR_PAD_LEFT) }}
                        @endif
                    </div>
                    <div class="mon-step-info">
                        <span class="mon-step-num">Phase {{ $p->number }}</span>
                        <span class="mon-step-label">{{ $p->display_name }}</span>
                    </div>
                </div>
                @if (! $loop->last)
                    <div class="mon-step-divider {{ $p->number < $cur ? 'completed' : '' }}"></div>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Current Phase Heading --}}
    <div class="mon-phase-banner">
        <span class="mon-phase-badge">Active Phase</span>
        <h2 class="mon-phase-heading">Phase {{ $cur }}: {{ $currentPhase->display_name }}</h2>
    </div>

    @if ($rcspBarangay->status === 'Completed')
        <div class="mon-table-card p-5 text-center">
            <div class="mb-3">
                <i class="mdi mdi-check-decagram text-success" style="font-size: 3.5rem;"></i>
            </div>
            <h3 class="font-weight-bold text-dark mb-1">RCSP Monitoring Completed</h3>
            <p class="text-muted mb-4">All evaluation phases and compliance milestones have been successfully cleared for {{ $rcspBarangay->barangay?->name }}.</p>
            <button type="button" data-bs-toggle="modal" data-bs-target="#phasesModal" class="btn-mon-phases">
                <i class="mdi mdi-file-document-check"></i>
                <span>Review Full Compliance Report</span>
            </button>
        </div>
    @else
        <div class="mon-table-card">
            <div class="table-responsive">
                <table class="mon-table">
                    <thead>
                        <tr>
                            <th style="width: 28%;">Activities &amp; Requirement</th>
                            <th style="width: 18%;">Conduct of Activity</th>
                            <th style="width: 25%;">Mode of Verification</th>
                            <th style="width: 13%;">Review Status</th>
                            <th style="width: 8%;">Remarks</th>
                            <th class="text-end" style="width: 8%;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($activities as $activity)
                            @php
                                $form = $forms->get($activity->id);
                                $canSubmit = ! $form || in_array($form->status, $returnedStatuses, true);
                                $submissionFormId = 'activity-submission-'.$activity->id;
                                $badgeClass = $form ? $statusClass($form->status) : 'badge-pending';
                                $icon = $form ? $statusIcon($form->status) : 'mdi-help-circle-outline';
                            @endphp
                            <tr>
                                <td>
                                    <form id="{{ $submissionFormId }}" method="POST"
                                          action="{{ route('lgu.monitoring.submit', [$rcspBarangay, $activity]) }}"
                                          enctype="multipart/form-data">@csrf</form>
                                    <div class="mon-activity-desc">{{ $activity->description }}</div>
                                </td>
                                <td>
                                    <div class="mon-conduct-group">
                                        <label class="mon-conduct-label opt-yes">
                                            <input type="radio" name="conduct" value="yes" form="{{ $submissionFormId }}"
                                                   @checked(old('conduct', $form?->conduct) === 'yes')
                                                   @disabled(! $canSubmit) @required($canSubmit)>
                                            <i class="ti-check"></i>
                                            <span>Yes</span>
                                        </label>
                                        <label class="mon-conduct-label opt-no">
                                            <input type="radio" name="conduct" value="no" form="{{ $submissionFormId }}"
                                                   @checked(old('conduct', $form?->conduct) === 'no')
                                                   @disabled(! $canSubmit) @required($canSubmit)>
                                            <i class="ti-close"></i>
                                            <span>No</span>
                                        </label>
                                        <label class="mon-conduct-label opt-na">
                                            <input type="radio" name="conduct" value="n/a" form="{{ $submissionFormId }}"
                                                   @checked(old('conduct', $form?->conduct) === 'n/a')
                                                   @disabled(! $canSubmit) @required($canSubmit)>
                                            <span>N/A</span>
                                        </label>
                                    </div>
                                </td>
                                <td>
                                    @if ($canSubmit)
                                        <label class="mon-file-drop">
                                            <input type="file" name="evidence" form="{{ $submissionFormId }}"
                                                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="file-input" hidden
                                                   data-has-existing-evidence="{{ filled($form?->file) ? 'true' : 'false' }}"
                                                   aria-describedby="evidence-requirement-{{ $activity->id }}">
                                            <i class="mdi mdi-cloud-upload-outline mon-file-icon"></i>
                                            <span class="mon-file-text">{{ $form ? 'Replace evidence (optional)' : 'Click to upload evidence' }}</span>
                                            <span class="mon-file-name"></span>
                                        </label>
                                        <small id="evidence-requirement-{{ $activity->id }}"
                                               class="text-danger d-none mt-1 evidence-required-message" role="status" aria-live="polite">
                                            Evidence file required when marked Conducted (Yes).
                                        </small>
                                        <span class="mon-file-meta">PDF, JPG, PNG, DOC, DOCX · Max {{ $maxEvidenceMegabytes }} MB</span>
                                    @else
                                        <span class="badge bg-light text-muted border">
                                            <i class="mdi mdi-lock-outline me-1"></i> Submission Locked
                                        </span>
                                    @endif
                                    @if ($form?->file)
                                        <a href="{{ route('lgu.monitoring.file', $form) }}" class="mon-view-evidence-link" target="_blank">
                                            <i class="mdi mdi-file-eye-outline"></i>
                                            <span>View Version {{ $form->submission_version }} Evidence</span>
                                        </a>
                                    @endif
                                </td>
                                <td>
                                    @if ($form)
                                        <span class="mon-status-badge {{ $badgeClass }}">
                                            <i class="mdi {{ $icon }}"></i>
                                            <span>{{ ucfirst($form->status) }}</span>
                                        </span>
                                        <span class="d-block small text-muted mt-1" style="font-size: 0.72rem;">Version {{ $form->submission_version }}</span>
                                    @else
                                        <span class="mon-status-badge badge-pending">
                                            <i class="mdi mdi-clock-outline"></i>
                                            <span>Pending</span>
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if ($form)
                                        @if ($form->remarks)
                                            <p class="small text-danger mb-1 font-weight-bold" style="font-size: 0.75rem;">{{ $form->remarks }}</p>
                                        @endif
                                        <a href="{{ route('lgu.monitoring.file', $form->id) }}" class="btn-mon-comments" title="View discussion thread">
                                            <i class="mdi mdi-comment-text-multiple-outline"></i>
                                            @if ($form->fileComments->count())
                                                <span class="badge badge-primary rounded-pill px-1" style="font-size: 0.65rem;">{{ $form->fileComments->count() }}</span>
                                            @endif
                                        </a>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($canSubmit)
                                        <button type="submit" form="{{ $submissionFormId }}" class="btn-mon-submit">
                                            <i class="mdi mdi-send"></i>
                                            <span>{{ $form ? 'Resubmit' : 'Submit' }}</span>
                                        </button>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No official activities are assigned to this phase.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($allApproved)
            <div class="d-flex justify-content-end mb-4">
                <form method="POST" action="{{ route('lgu.monitoring.proceed', $rcspBarangay) }}">
                    @csrf
                    <button type="submit" class="btn-mon-proceed">
                        <i class="mdi mdi-check-circle"></i>
                        <span>{{ $cur >= 5 ? 'Finalize & Complete Monitoring' : 'Proceed to Phase '.($cur + 1) }}</span>
                    </button>
                </form>
            </div>
        @endif
    @endif

    {{-- View Phases Modal (Compliance Report) --}}
    <div class="modal fade" id="phasesModal" tabindex="-1" aria-labelledby="phasesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content rcsp-modal-content">
                <div class="modal-header rcsp-modal-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rcsp-modal-icon-badge">
                            <i class="mdi mdi-format-list-checks"></i>
                        </div>
                        <div>
                            <h5 class="modal-title rcsp-modal-title" id="phasesModalLabel">RCSP Compliance Report</h5>
                            <p class="modal-subtitle rcsp-modal-subtitle">Verified activity progress and compliance summary across phases.</p>
                        </div>
                    </div>
                    <button type="button" class="rcsp-modal-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <i class="mdi mdi-close"></i>
                    </button>
                </div>
                <div class="modal-body rcsp-modal-body">
                    @forelse ($approvedForms as $phaseId => $group)
                        <div class="card mb-4 border rounded-3 overflow-hidden shadow-none">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center py-3">
                                <h6 class="mb-0 font-weight-bold text-dark d-flex align-items-center gap-2">
                                    <span>{{ $group->first()->phase?->name }}</span>
                                    <span class="badge bg-success" style="font-size: 0.72rem;">Cleared &amp; Approved</span>
                                </h6>
                                <i class="mdi mdi-check-decagram text-success fs-5"></i>
                            </div>
                            <div class="p-0">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 60%; font-size: 0.75rem;">Activity Description</th>
                                            <th style="width: 20%; font-size: 0.75rem;">Conduct</th>
                                            <th style="width: 20%; font-size: 0.75rem;">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($group as $f)
                                            <tr>
                                                <td class="font-weight-medium text-dark">{{ $f->activity?->description }}</td>
                                                <td>
                                                    @if ($f->conduct === 'yes')
                                                        <span class="badge bg-success"><i class="mdi mdi-check me-1"></i>Yes</span>
                                                    @elseif ($f->conduct === 'no')
                                                        <span class="badge bg-danger"><i class="mdi mdi-close me-1"></i>No</span>
                                                    @else
                                                        <span class="badge bg-secondary">N/A</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge bg-success"><i class="mdi mdi-check-circle me-1"></i>Approved</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="mdi mdi-clipboard-text-clock-outline d-block mb-2" style="font-size: 2.5rem; opacity: 0.4;"></i>
                            <h6 class="font-weight-bold text-dark">No Approved Phases Yet</h6>
                            <small>Phase activities will appear here once verified and approved by administrators.</small>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.mon-file-drop .file-input').forEach((input) => {
        const formId = input.getAttribute('form');
        const conductOptions = document.querySelectorAll(`input[name="conduct"][form="${formId}"]`);
        const requirement = document.getElementById(input.getAttribute('aria-describedby'));
        const hasExistingEvidence = input.dataset.hasExistingEvidence === 'true';
        const syncEvidenceRequirement = () => {
            const conducted = Array.from(conductOptions).some((option) => option.checked && option.value === 'yes');
            const evidenceMissing = ! hasExistingEvidence && input.files.length === 0;
            if (requirement) {
                requirement.classList.toggle('d-none', ! conducted || ! evidenceMissing);
            }
        };

        input.addEventListener('change', function () {
            const drop = this.closest('.mon-file-drop');
            const nameEl = drop.querySelector('.mon-file-name');
            const textEl = drop.querySelector('.mon-file-text');
            if (this.files.length) {
                drop.classList.add('has-file');
                textEl.textContent = 'Selected File:';
                nameEl.textContent = this.files[0].name;
            } else {
                drop.classList.remove('has-file');
                textEl.textContent = 'Click to upload evidence';
                nameEl.textContent = '';
            }
            syncEvidenceRequirement();
        });
        conductOptions.forEach((option) => option.addEventListener('change', syncEvidenceRequirement));
        syncEvidenceRequirement();
    });
</script>
@endpush

