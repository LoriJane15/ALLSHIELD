@extends('layouts.skydash-v')
@section('title', 'Monitoring Form')
@section('heading', 'Retooled Community Support Program Implementation Monitoring Form')

@php
    $statusClassMap = fn ($s) => match ($s) {
        'submitted' => 'submitted',
        'updated' => 'updated',
        'approved' => 'approved',
        'disapproved' => 'disapproved',
        'to be conducted' => 'to-be-conducted',
        'to be complied' => 'to-be-complied',
        default => 'pending',
    };
    $cur = (int) $rcspBarangay->current_phase;
    $returnedStatuses = ['disapproved', 'to be complied', 'to be conducted'];
    $allApproved = $activities->isNotEmpty() && $activities->every(function ($activity) use ($forms) {
        $form = $forms->get($activity->id);

        return $form?->status === 'approved' && filled($form->file);
    });
    $allDone = $rcspBarangay->status === 'Completed';
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/lgu-monitoring.css') }}">
@endpush

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    @if ($rcspBarangay->catalog_key === 'rcsp-demo-v1')
        @include('rcsp._demo_notice')
    @endif

    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <div class="lgu-mon-header-title-row">
                <h1 class="sa-hero-title mb-0">Retooled Community Support Program Implementation Monitoring Form</h1>
                <span class="lgu-mon-barangay-pill">
                    <i class="mdi mdi-map-marker-radius"></i>
                    <span>{{ $rcspBarangay->barangay?->name }} - {{ $rcspBarangay->municipality?->name }}</span>
                </span>
            </div>
            <p class="sa-hero-subtitle mt-1">
                This Report is pursuant to Unnumbered Memoranda dated September 10, 2019 and September 30, 2019; Memorandum Circular No. 2019-169 dated October 11, 2019
            </p>
        </div>
        <div class="sa-header-chips">
            <button type="button"
                    data-bs-toggle="modal"
                    data-bs-target="#phasesModal"
                    class="sa-header-btn-primary">
                <i class="mdi mdi-format-list-checks"></i>
                <span>View Phases</span>
            </button>
            <a href="{{ route('lgu.rcsp.timeline.show', $rcspBarangay) }}" class="lgu-mon-btn-outline">
                <i class="mdi mdi-calendar-clock"></i>
                <span>Implementation Timeline</span>
            </a>
            <a href="{{ route('lgu.rcsp.index') }}" class="sa-btn-clear">
                <i class="mdi mdi-arrow-left"></i>
                <span>Back</span>
            </a>
        </div>
    </div>

    {{-- 6-Phase Progress Stepper --}}
    <div class="sa-card lgu-mon-stepper-card">
        <div class="progress-tracker">
            @foreach ($phases as $p)
                @php
                    $phaseNum = (int) $p->number;
                    $state = ($allDone || $phaseNum < $cur) ? 'completed' : ($phaseNum === $cur ? 'current' : 'future');
                    $isSelected = $phaseNum === $selectedPhaseNumber;
                @endphp
                <a class="phase {{ $state }} {{ $isSelected ? 'selected' : '' }}"
                   href="{{ route('lgu.monitoring.show', [$rcspBarangay, 'phase' => $p->number]) }}"
                   aria-label="View Phase {{ $p->number }}: {{ $p->display_name }} activities"
                   @if ($isSelected) aria-current="page" @endif>
                    <div class="phase-circle">
                        @if ($state === 'completed')
                            <i class="mdi mdi-check"></i>
                        @elseif ($state === 'current')
                            <span>{{ $p->number }}</span>
                        @else
                            <i class="mdi mdi-lock-outline"></i>
                        @endif
                    </div>
                    <div class="phase-text">
                        <span class="phase-num">{{ str_pad($p->number, 2, '0', STR_PAD_LEFT) }}</span>
                        <div class="phase-labels">
                            <span class="phase-label">Phase {{ $p->number }}</span>
                            <span class="phase-desc">{{ $p->display_name }}</span>
                        </div>
                    </div>
                </a>
                @if (! $loop->last)
                    <div class="separator {{ $allDone || $phaseNum < $cur ? 'done' : '' }}"></div>
                @endif
            @endforeach
        </div>
    </div>

    @if ($rcspBarangay->status === 'Completed')
        <div class="lgu-mon-complete-banner">
            <div class="lgu-mon-complete-icon">
                <i class="mdi mdi-check-decagram"></i>
            </div>
            <div>
                <div class="fw-bold text-dark">Retooled Community Support Program monitoring completed for this barangay.</div>
                <div class="small text-muted">All implementation phases and supporting evidences have been cleared.</div>
            </div>
        </div>
    @endif

    {{-- Selected Phase Activities Table Card --}}
    <div class="sa-card">
        <div class="sa-card-header lgu-mon-phase-header">
            <div class="lgu-mon-phase-title-wrap">
                <span class="lgu-mon-phase-chip">
                    <i class="mdi mdi-layers-outline"></i>
                    <span>Phase {{ $selectedPhaseNumber }}</span>
                </span>
                <h2 class="lgu-mon-phase-heading">Phase {{ $selectedPhaseNumber }}: {{ $selectedPhase->display_name }}</h2>
            </div>

            @if ($selectedPhaseNumber > $cur && $rcspBarangay->status !== 'Completed')
                <div class="lgu-mon-locked-notice">
                    <i class="mdi mdi-lock-outline"></i>
                    <span>Complete the previous phase to unlock evidence submission.</span>
                </div>
            @elseif ($allDone || $selectedPhaseNumber < $cur)
                <span class="sa-status-pill approved">
                    <span class="sa-status-dot"></span>
                    <span>Completed Phase</span>
                </span>
            @else
                <span class="sa-status-pill submitted">
                    <span class="sa-status-dot"></span>
                    <span>Active Submission Phase</span>
                </span>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table sa-table lgu-mon-table">
                <thead>
                    <tr>
                        <th style="width: 24%">Activities</th>
                        <th style="width: 21%">Conduct of the Activity</th>
                        <th style="width: 23%">Mode of Verification</th>
                        <th style="width: 12%">Status</th>
                        <th style="width: 12%">Remarks</th>
                        <th class="text-end" style="width: 8%">Submit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $activity)
                        @php
                            $form = $forms->get($activity->id);
                            $canSubmit = $selectedPhaseEditable
                                && (! $form || in_array($form->status, $returnedStatuses, true));
                            $submissionFormId = 'activity-submission-'.$activity->id;
                            $statusPillClass = $form ? $statusClassMap($form->status) : 'pending';
                        @endphp
                        <tr class="{{ $form?->status === 'approved' ? 'is-approved' : '' }}">
                            <td class="text-wrap">
                                @if ($canSubmit)
                                    <form id="{{ $submissionFormId }}"
                                          method="POST"
                                          action="{{ route('lgu.monitoring.submit', [$rcspBarangay, $activity, 'phase' => $selectedPhaseNumber]) }}"
                                          enctype="multipart/form-data">
                                        @csrf
                                    </form>
                                @endif
                                <span class="lgu-mon-activity-index">Activity {{ $loop->iteration }}</span>
                                <div class="lgu-mon-activity-title">{{ $activity->description }}</div>
                            </td>

                            <td>
                                @if ($selectedPhaseEditable)
                                    <div class="conduct-options">
                                        @foreach (['yes' => '<i class="mdi mdi-check-circle-outline text-success"></i> Yes', 'no' => '<i class="mdi mdi-close-circle-outline text-danger"></i> No', 'n/a' => 'N/A'] as $val => $label)
                                            <label class="conduct-opt">
                                                <input type="radio" name="conduct" value="{{ $val }}" form="{{ $submissionFormId }}"
                                                       class="form-check-input"
                                                       @checked(old('conduct', $form?->conduct) === $val)
                                                       @disabled(! $canSubmit)
                                                       @required($canSubmit)>
                                                <span>{!! $label !!}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="lgu-mon-conduct-readonly">
                                        {{ $form?->conduct ? strtoupper($form->conduct) : '—' }}
                                    </span>
                                @endif
                            </td>

                            <td>
                                <div class="expected-result-reference" id="expected-result-{{ $activity->id }}">
                                    <span class="expected-result-label">Expected Result/Output</span>
                                    <span class="expected-result-value">{{ $activity->expected_result }}</span>
                                </div>

                                @if ($canSubmit)
                                    <label class="file-drop">
                                        <input type="file" name="evidence" form="{{ $submissionFormId }}"
                                               accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                               class="file-input"
                                               hidden
                                               data-has-existing-evidence="{{ filled($form?->file) ? 'true' : 'false' }}"
                                               aria-describedby="evidence-requirement-{{ $activity->id }}">
                                        <i class="mdi mdi-cloud-upload-outline file-drop-icon"></i>
                                        <span class="file-drop-text">{{ $form ? 'Replace evidence (optional)' : 'Click to upload evidence' }}</span>
                                        <span class="file-name"></span>
                                    </label>
                                    <small id="evidence-requirement-{{ $activity->id }}"
                                           class="text-danger d-none mt-1 evidence-required-message"
                                           role="status"
                                           aria-live="polite">
                                        Evidence is required when the activity is marked as Conducted.
                                    </small>
                                    <small class="lgu-mon-file-hint">PDF, JPG, PNG, DOC or DOCX · max {{ $maxEvidenceMegabytes }} MB.</small>
                                @elseif ($selectedPhaseEditable)
                                    <span class="lgu-mon-locked-badge">
                                        <i class="mdi mdi-lock-outline"></i>
                                        <span>Submission locked</span>
                                    </span>
                                @endif

                                @if ($form?->file)
                                    <div>
                                        <a href="{{ route('lgu.monitoring.file', $form) }}" class="lgu-mon-evidence-link">
                                            <i class="mdi mdi-file-document-outline"></i>
                                            <span>View version {{ $form->submission_version }} evidence</span>
                                        </a>
                                    </div>
                                @endif
                            </td>

                            <td>
                                @if ($form)
                                    <span class="sa-status-pill {{ $statusPillClass }}">
                                        <span class="sa-status-dot"></span>
                                        <span>{{ ucfirst($form->status) }}</span>
                                    </span>
                                    <span class="lgu-mon-version">Version {{ $form->submission_version }}</span>
                                @else
                                    <span class="sa-status-pill pending">
                                        <span class="sa-status-dot"></span>
                                        <span>Pending</span>
                                    </span>
                                @endif
                            </td>

                            <td>
                                @if ($form)
                                    @if ($form->remarks)
                                        <div class="lgu-mon-admin-remark">
                                            <strong>Admin:</strong> {{ $form->remarks }}
                                        </div>
                                    @endif
                                    @if ($selectedPhaseEditable)
                                        <a href="{{ route('lgu.monitoring.file', $form->id) }}"
                                           class="lgu-mon-comment-btn"
                                           title="View file & discussion">
                                            <i class="mdi mdi-comment-text-outline"></i>
                                            <span>Comments</span>
                                            @if ($form->fileComments->count())
                                                <span class="lgu-mon-comment-count">{{ $form->fileComments->count() }}</span>
                                            @endif
                                        </a>
                                    @elseif (! $form->remarks)
                                        <span class="text-muted small">—</span>
                                    @endif
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>

                            <td class="text-end">
                                @if ($canSubmit)
                                    <button type="submit" form="{{ $submissionFormId }}" class="lgu-mon-submit-btn">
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
                            <td colspan="6">
                                <div class="sa-empty-state">
                                    <i class="mdi mdi-clipboard-text-outline"></i>
                                    <h5>No Official Activities</h5>
                                    <p class="mb-0">No official activities are available for this phase.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($selectedPhaseEditable && $allApproved)
        <div class="lgu-mon-proceed-bar">
            <form method="POST" action="{{ route('lgu.monitoring.proceed', $rcspBarangay) }}">
                @csrf
                <button type="submit" class="lgu-mon-proceed-btn">
                    <i class="mdi mdi-check-decagram"></i>
                    <span>{{ $cur >= 5 ? 'Complete' : 'Proceed to Phase '.($cur + 1) }}</span>
                    <i class="mdi mdi-arrow-right"></i>
                </button>
            </form>
        </div>
    @endif
</div>

{{-- View Phases modal (approved compliance report) --}}
<div class="modal fade" id="phasesModal" tabindex="-1" aria-labelledby="phasesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl clean-modal-dialog">
        <div class="modal-content clean-modal-content">
            <div class="modal-header clean-modal-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="clean-modal-icon">
                        <i class="mdi mdi-format-list-checks"></i>
                    </div>
                    <div>
                        <h5 class="clean-modal-title" id="phasesModalLabel">Retooled Community Support Program Compliance Report</h5>
                        <p class="clean-modal-subtitle">Approved activities for {{ $rcspBarangay->barangay?->name }}, {{ $rcspBarangay->municipality?->name }}</p>
                    </div>
                </div>
                <button type="button" class="lgu-mon-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="mdi mdi-close"></i>
                </button>
            </div>
            <div class="modal-body clean-modal-body">
                @forelse ($approvedForms as $phaseId => $group)
                    <div class="sa-card mb-3">
                        <div class="sa-card-header d-flex justify-content-between align-items-center">
                            <h6 class="sa-card-title mb-0">
                                <i class="mdi mdi-check-circle text-success"></i>
                                <span>{{ $group->first()->phase?->name }}</span>
                            </h6>
                            <span class="sa-status-pill approved">
                                <span class="sa-status-dot"></span>
                                <span>Approved</span>
                            </span>
                        </div>
                        <div class="table-responsive">
                            <table class="table sa-table">
                                <thead>
                                    <tr>
                                        <th style="width: 60%">Activities</th>
                                        <th style="width: 20%">Conduct</th>
                                        <th style="width: 20%">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($group as $f)
                                        <tr>
                                            <td class="text-wrap">{{ $f->activity?->description }}</td>
                                            <td>
                                                @if ($f->conduct === 'yes')
                                                    <span class="sa-status-pill approved"><i class="mdi mdi-check me-1"></i>Yes</span>
                                                @elseif ($f->conduct === 'no')
                                                    <span class="sa-status-pill disapproved"><i class="mdi mdi-close me-1"></i>No</span>
                                                @else
                                                    <span class="sa-status-pill pending">N/A</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="sa-status-pill approved">
                                                    <span class="sa-status-dot"></span>
                                                    <span>Approved</span>
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="sa-empty-state">
                        <i class="mdi mdi-information-outline"></i>
                        <h5>No Approved Phases Yet</h5>
                        <p class="mb-0">No approved phases found yet.</p>
                    </div>
                @endforelse
            </div>
            <div class="modal-footer clean-modal-footer">
                <button type="button" class="sa-btn-clear" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.file-drop .file-input').forEach((input) => {
        const formId = input.getAttribute('form');
        const conductOptions = document.querySelectorAll(`input[name="conduct"][form="${formId}"]`);
        const requirement = document.getElementById(input.getAttribute('aria-describedby'));
        const hasExistingEvidence = input.dataset.hasExistingEvidence === 'true';
        const defaultLabel = input.closest('.file-drop').querySelector('.file-drop-text').textContent;
        const syncEvidenceRequirement = () => {
            const conducted = Array.from(conductOptions).some((option) => option.checked && option.value === 'yes');
            const evidenceMissing = ! hasExistingEvidence && input.files.length === 0;
            requirement.classList.toggle('d-none', ! conducted || ! evidenceMissing);
        };

        input.addEventListener('change', function () {
            const drop = this.closest('.file-drop');
            const nameEl = drop.querySelector('.file-name');
            const textEl = drop.querySelector('.file-drop-text');
            if (this.files.length) {
                drop.classList.add('has-file');
                textEl.textContent = 'Selected file';
                nameEl.textContent = this.files[0].name;
            } else {
                drop.classList.remove('has-file');
                textEl.textContent = defaultLabel;
                nameEl.textContent = '';
            }
            syncEvidenceRequirement();
        });
        conductOptions.forEach((option) => option.addEventListener('change', syncEvidenceRequirement));
        syncEvidenceRequirement();
    });
</script>
@endpush
