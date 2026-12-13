@extends('layouts.skydash-v')
@section('title', $fr->full_name)
@section('heading', 'Former Rebel Profile')

@php
    $ps = $fr->programStatus;
    $programStatus = $ps?->reintegration_status ?? 'Not-Started';
    $programStatusLabels = \App\Models\FrProgramStatus::STATUS_LABELS;
    $notCompleted = \App\Models\FrProgramStatus::NOT_COMPLETED;
    $reasonLabel = 'Reason for Not Completing the Three-Month Reintegration Program';
    $softStatus = match ($fr->status) {
        'Active', 'Completed' => 'approved',
        'Reintegrated' => 'reintegrated',
        'On hold', 'Under Review', 'Pending', 'Suspended' => 'on-hold',
        'Inactive', 'Disengaged', 'Deceased' => 'inactive',
        default => 'pending',
    };
    $fullName = trim($fr->firstname.' '.$fr->lastname.' '.$fr->suffix);
    $batch = 'Batch '.($fr->batch_section ? $fr->batch_section.' - ' : '').($fr->batch_year ?: '—');
    $fullAddress = trim(($fr->residential_address ? $fr->residential_address.', ' : '').($fr->barangay?->name ? $fr->barangay->name.', ' : '').($fr->municipality?->name ?? ''));
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/vendors/leaflet/leaflet.css') }}" />
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/mblrc-dashboard.css') }}">
@endpush

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield mblrc-dashboard-container"
     id="frProfile"
     data-fr-id="{{ $fr->id }}"
     data-program-status="{{ route('mblrc.fr.program-status.update', $fr) }}"
     data-location-geocode="{{ route('mblrc.fr.location.geocode', $fr) }}"
     data-location-save="{{ route('mblrc.fr.location.save', $fr) }}"
     data-location-history="{{ route('mblrc.fr.location.history', $fr) }}"
     data-skills-store="{{ route('mblrc.fr.skills.store', $fr) }}"
     data-skills-suggest="{{ route('mblrc.fr.skills.suggestions') }}"
     data-assistance-store="{{ route('mblrc.fr.assistance.store', $fr) }}"
     data-education-store="{{ route('mblrc.fr.education.update', $fr) }}"
     data-lat="{{ $fr->latitude }}" data-lng="{{ $fr->longitude }}"
     data-has-saved-location="{{ $fr->latitude !== null && $fr->longitude !== null ? '1' : '0' }}">

    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div class="d-flex align-items-center flex-wrap gap-3">
            <div class="mblrc-profile-avatar">
                <img src="{{ asset('assets/img/fr-profile.jpg') }}" alt="profile">
            </div>
            <div>
                <h1 class="sa-hero-title mb-1">{{ $fullName }}</h1>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="mblrc-id-badge">{{ $fr->classified_id }}</span>
                    <span class="sa-status-pill {{ $softStatus }}">
                        <span class="sa-status-dot"></span>
                        <span>{{ $fr->status }}</span>
                    </span>
                    @if ($fr->surrender_date)
                        <span class="sa-header-chip">
                            <i class="mdi mdi-calendar"></i>
                            <span>Surrendered {{ $fr->surrender_date->format('M d, Y') }}</span>
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="sa-header-chips">
            <a href="{{ route('mblrc.fr.edit', $fr) }}" class="sa-header-btn-primary">
                <i class="mdi mdi-pencil"></i>
                <span>Edit Profile</span>
            </a>
            <a href="{{ route('mblrc.fr.index') }}" class="sa-btn-clear">
                <i class="mdi mdi-arrow-left"></i>
                <span>Back</span>
            </a>
        </div>
    </div>

    {{-- Tabs Navigation --}}
    <div class="mblrc-profile-tab-nav">
        <ul class="nav nav-pills border-0" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#tab-profile" role="tab">
                    <i class="mdi mdi-account-circle"></i> Profile Information
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#tab-reintegration" role="tab">
                    <i class="mdi mdi-school"></i> Reintegration Information
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#tab-geotag" role="tab">
                    <i class="mdi mdi-map-marker-radius"></i> Geotag &amp; Location
                </a>
            </li>
        </ul>
    </div>

    <div class="tab-content">
        {{-- TAB 1: PROFILE INFORMATION --}}
        <div class="tab-pane fade show active" id="tab-profile" role="tabpanel">

            {{-- Card 1: Personal Demographic Details --}}
            <div class="mblrc-form-card">
                <div class="mblrc-form-card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="mblrc-form-header-icon mblrc-icon-navy">
                            <i class="mdi mdi-account-card-details"></i>
                        </div>
                        <h4 class="mb-0 fw-bold" style="font-size: 0.95rem; color: var(--sa-slate-900);">Personal Profile Information</h4>
                    </div>
                </div>
                <div class="mblrc-form-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="info-card">
                                <small class="label-text">Full Legal Name</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-shield"><i class="mdi mdi-account-card-details"></i></div>
                                    <div class="form-control-static">{{ $fullName }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-card">
                                <small class="label-text">Alias / Nickname</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-shield"><i class="mdi mdi-tag-outline"></i></div>
                                    <div class="form-control-static">{{ $fr->nickname ?: '—' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-card">
                                <small class="label-text">Contact Number</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-shield"><i class="mdi mdi-phone"></i></div>
                                    <div class="form-control-static">{{ $fr->contact_num ?: 'None' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-card">
                                <small class="label-text">Gender</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-blue"><i class="mdi mdi-gender-male-female"></i></div>
                                    <div class="form-control-static">{{ $fr->gender ?: '—' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-card">
                                <small class="label-text">Civil Status</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-blue"><i class="mdi mdi-heart"></i></div>
                                    <div class="form-control-static">{{ $fr->civil_status ?: '—' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-card">
                                <small class="label-text">Date of Birth</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-blue"><i class="mdi mdi-calendar"></i></div>
                                    <div class="form-control-static">{{ $fr->birthdate?->format('F d, Y') ?: '—' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-card">
                                <small class="label-text">Age</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-blue"><i class="mdi mdi-cake-variant"></i></div>
                                    <div class="form-control-static">{{ $fr->age ? $fr->age.' yrs old' : '—' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 2: Address & Location Details --}}
            <div class="mblrc-form-card">
                <div class="mblrc-form-card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="mblrc-form-header-icon mblrc-icon-amber">
                            <i class="mdi mdi-map-marker"></i>
                        </div>
                        <h4 class="mb-0 fw-bold" style="font-size: 0.95rem; color: var(--sa-slate-900);">Address &amp; Location Details</h4>
                    </div>
                </div>
                <div class="mblrc-form-card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="info-card">
                                <small class="label-text">Municipality</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-amber"><i class="mdi mdi-city"></i></div>
                                    <div class="form-control-static">{{ $fr->municipality?->name ?: '—' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="info-card">
                                <small class="label-text">Barangay</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-amber"><i class="mdi mdi-map-marker"></i></div>
                                    <div class="form-control-static">{{ $fr->barangay?->name ?: '—' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="info-card">
                                <small class="label-text">Zip Code</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-amber"><i class="mdi mdi-numeric"></i></div>
                                    <div class="form-control-static">{{ $fr->zipcode ?: '—' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="info-card">
                                <small class="label-text">Complete Residential Address</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-amber"><i class="mdi mdi-home"></i></div>
                                    <div class="form-control-static">{{ $fullAddress ?: 'No specific street address provided' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 3: Surrender Background --}}
            <div class="mblrc-form-card">
                <div class="mblrc-form-card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="mblrc-form-header-icon mblrc-icon-sky">
                            <i class="mdi mdi-history"></i>
                        </div>
                        <h4 class="mb-0 fw-bold" style="font-size: 0.95rem; color: var(--sa-slate-900);">Surrender Background</h4>
                    </div>
                </div>
                <div class="mblrc-form-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="info-card">
                                <small class="label-text">Date of Surrender</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-blue"><i class="mdi mdi-calendar"></i></div>
                                    <div class="form-control-static">{{ $fr->surrender_date?->format('F d, Y') ?: '—' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-card">
                                <small class="label-text">Batch Information</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-blue"><i class="mdi mdi-account-group"></i></div>
                                    <div class="form-control-static">{{ $batch }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="info-card">
                                <small class="label-text">Reason of Surrender / Narrative</small>
                                <div class="d-flex align-items-start">
                                    <div class="icon-container accent-blue mt-1"><i class="mdi mdi-file-document"></i></div>
                                    <div class="form-control-static" style="font-weight: 500; font-size: 0.875rem; line-height: 1.5;">{{ $fr->surrender_reason ?: 'No surrender narrative recorded.' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 4: 3-Months Program Status --}}
            <div class="mblrc-form-card">
                <div class="mblrc-form-card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="mblrc-form-header-icon mblrc-icon-navy">
                            <i class="mdi mdi-clipboard-text"></i>
                        </div>
                        <h4 class="mb-0 fw-bold" style="font-size: 0.95rem; color: var(--sa-slate-900);">3-Months Program Status</h4>
                    </div>
                    <button type="button" class="sa-header-btn-primary" data-bs-toggle="collapse" data-bs-target="#editStatusForm">
                        <i class="mdi mdi-pencil"></i>
                        <span>Update Status</span>
                    </button>
                </div>
                <div class="mblrc-form-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="info-card">
                                <small class="label-text">Reintegration Status</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-royal"><i class="mdi mdi-check-circle-outline"></i></div>
                                    <div class="form-control-static">{{ $programStatusLabels[$programStatus] ?? $programStatus }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-card">
                                <small class="label-text">Date of Reintegration</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-royal"><i class="mdi mdi-calendar-check"></i></div>
                                    <div class="form-control-static">{{ $ps?->reintegration_date?->format('F d, Y') ?? 'Not set' }}</div>
                                </div>
                            </div>
                        </div>
                        @if (filled($ps?->non_completion_reason))
                            <div class="col-12">
                                <div class="info-card">
                                    <small class="label-text">{{ $programStatus === $notCompleted ? $reasonLabel : 'Last Recorded Reason for Non-Completion' }}</small>
                                    <div class="form-control-static text-break" style="white-space: pre-wrap;">{{ $ps->non_completion_reason }}</div>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="collapse mt-3" id="editStatusForm">
                        <form data-program-form data-not-completed="{{ $notCompleted }}" class="p-3 rounded-3" style="background: var(--sa-slate-50); border: 1px solid var(--sa-slate-200);">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-5">
                                    <label for="reintegration-status" class="mblrc-label">Reintegration Status</label>
                                    <select id="reintegration-status" name="reintegration_status" class="mblrc-select">
                                        @foreach ($programStatusLabels as $value => $label)
                                            <option value="{{ $value }}" @selected($programStatus === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="mblrc-label">Date of Reintegration</label>
                                    <input name="reintegration_date" type="date" value="{{ $ps?->reintegration_date?->toDateString() }}" class="mblrc-input">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="sa-header-btn-primary w-100 justify-content-center" style="min-height: 41px;">Update</button>
                                </div>
                                <div class="col-12" data-non-completion-reason @if ($programStatus !== $notCompleted) hidden @endif>
                                    <label for="non-completion-reason" class="mblrc-label">{{ $reasonLabel }}</label>
                                    <textarea id="non-completion-reason" name="non_completion_reason" class="mblrc-input" rows="3" maxlength="2000" @if ($programStatus === $notCompleted) required @else disabled @endif>{{ $programStatus === $notCompleted ? $ps?->non_completion_reason : '' }}</textarea>
                                </div>
                                <div class="col-12 text-danger" data-program-error role="alert" hidden></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 2: REINTEGRATION INFORMATION --}}
        <div class="tab-pane fade" id="tab-reintegration" role="tabpanel">

            {{-- Card 1: Education and Work --}}
            <div class="mblrc-form-card">
                <div class="mblrc-form-card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="mblrc-form-header-icon mblrc-icon-navy">
                            <i class="mdi mdi-school"></i>
                        </div>
                        <h4 class="mb-0 fw-bold" style="font-size: 0.95rem; color: var(--sa-slate-900);">Education &amp; Employment</h4>
                    </div>
                    <button type="button" class="mblrc-hero-btn-outline" data-bs-toggle="collapse" data-bs-target="#eduForm">
                        <i class="mdi mdi-pencil"></i>
                        <span>Edit Info</span>
                    </button>
                </div>
                <div class="mblrc-form-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="info-card">
                                <small class="label-text">Educational Attainment</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-shield"><i class="mdi mdi-school"></i></div>
                                    <div class="form-control-static">{{ $education?->educational_attainment ?: 'Not Specified' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-card">
                                <small class="label-text">Current Work / Profession</small>
                                <div class="d-flex align-items-center">
                                    <div class="icon-container accent-shield"><i class="mdi mdi-briefcase"></i></div>
                                    <div class="form-control-static">{{ $education?->occupation ?: ($fr->occupation ?: 'Not specified') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="collapse mt-3" id="eduForm">
                        <form data-education-form class="p-3 rounded-3" style="background: var(--sa-slate-50); border: 1px solid var(--sa-slate-200);">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="mblrc-label">Educational Level</label>
                                    <select name="educational_attainment" class="mblrc-select">
                                        <option value="">Select Educational Level</option>
                                        @foreach (['Elementary Level','Elementary Graduate','High School Level','High School Graduate','College Level','College Graduate','Post Graduate','Vocational'] as $lvl)
                                            <option value="{{ $lvl }}" @selected($education?->educational_attainment === $lvl)>{{ $lvl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="mblrc-label">Current Work/Profession</label>
                                    <input name="occupation" placeholder="Enter current work/profession" class="mblrc-input" value="{{ $education?->occupation ?? $fr->occupation }}">
                                </div>
                                <div class="col-12 text-end">
                                    <button class="sa-header-btn-primary">Save Information</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Card 2: Skill/Works Enhancement --}}
            <div class="mblrc-form-card">
                <div class="mblrc-form-card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="mblrc-form-header-icon mblrc-icon-sky">
                            <i class="mdi mdi-wrench"></i>
                        </div>
                        <h4 class="mb-0 fw-bold" style="font-size: 0.95rem; color: var(--sa-slate-900);">Skills &amp; Vocational Enhancement</h4>
                    </div>
                    <button type="button" class="sa-header-btn-primary" data-bs-toggle="collapse" data-bs-target="#skillForm">
                        <i class="mdi mdi-plus"></i>
                        <span>Add Skill</span>
                    </button>
                </div>
                <div class="mblrc-form-card-body">
                    <ul data-skills-list class="list-unstyled mb-0 d-flex flex-column gap-2">
                        @foreach ($fr->skills as $skill)
                            <li class="item-card-row d-flex align-items-center justify-content-between" data-skill-id="{{ $skill->id }}">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="icon-container accent-blue mb-0"><i class="mdi mdi-wrench"></i></div>
                                    <div>
                                        <h6 class="mb-1 fw-bold" style="color: var(--sa-slate-900); font-size: 0.93rem;">{{ $skill->skill_name }}</h6>
                                        <span class="sa-status-pill on-hold">
                                            <i class="mdi mdi-star"></i>
                                            <span>{{ $skill->proficiency_level }}</span>
                                        </span>
                                    </div>
                                </div>
                                <button type="button" data-skill-delete="{{ route('mblrc.fr.skills.destroy', $skill) }}" class="sa-icon-btn sa-icon-btn-delete" title="Delete skill">
                                    <i class="mdi mdi-trash-can-outline"></i>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    @if ($fr->skills->isEmpty())
                        <div class="d-flex align-items-center p-3 rounded-3 text-muted" style="background: var(--sa-slate-50); border: 1px dashed var(--sa-slate-300);">
                            <i class="mdi mdi-information-outline me-2" style="font-size: 1.25rem; color: var(--sa-slate-500);"></i>
                            <span>No skills or vocational records added yet.</span>
                        </div>
                    @endif
                    <div class="collapse mt-3" id="skillForm">
                        <form data-skill-form class="p-3 rounded-3" style="background: var(--sa-slate-50); border: 1px solid var(--sa-slate-200);">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="mblrc-label">Skill Name</label>
                                    <input name="skill_name" list="skillSuggestions" placeholder="e.g. Carpentry, Welding, Farming" class="mblrc-input" required>
                                    <datalist id="skillSuggestions"></datalist>
                                </div>
                                <div class="col-md-4">
                                    <label class="mblrc-label">Proficiency Level</label>
                                    <select name="proficiency_level" class="mblrc-select">
                                        @foreach (['Beginner', 'Intermediate', 'Advanced'] as $p)
                                            <option value="{{ $p }}">{{ $p }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button class="sa-header-btn-primary w-100 justify-content-center" style="min-height: 41px;">Add</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Card 3: Government Assistance Received --}}
            <div class="mblrc-form-card">
                <div class="mblrc-form-card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="mblrc-form-header-icon mblrc-icon-amber">
                            <i class="mdi mdi-gift-outline"></i>
                        </div>
                        <h4 class="mb-0 fw-bold" style="font-size: 0.95rem; color: var(--sa-slate-900);">Government Assistance Received</h4>
                    </div>
                    <button type="button" class="sa-header-btn-primary" data-bs-toggle="collapse" data-bs-target="#assistForm">
                        <i class="mdi mdi-plus"></i>
                        <span>Add Assistance</span>
                    </button>
                </div>
                <div class="mblrc-form-card-body">
                    <ul data-assistance-list class="list-unstyled mb-0 d-flex flex-column gap-2">
                        @foreach ($fr->assistances as $a)
                            <li class="item-card-row d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="icon-container accent-amber mb-0"><i class="mdi mdi-gift-outline"></i></div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <h6 class="mb-0 fw-bold" style="color: var(--sa-slate-900); font-size: 0.93rem;">{{ $a->assistance_type }}</h6>
                                            <span class="sa-status-pill submitted">{{ $a->status }}</span>
                                        </div>
                                        <small class="text-muted"><i class="mdi mdi-calendar me-1"></i>{{ $a->date_received?->format('F d, Y') ?? 'Date unspecified' }}</small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($a->certificate_file)
                                        <a href="{{ Storage::url($a->certificate_file) }}" target="_blank" class="mblrc-profile-link-btn">
                                            <i class="mdi mdi-file-document"></i>
                                            <span>Certificate</span>
                                        </a>
                                    @endif
                                    <button type="button" data-assistance-delete="{{ route('mblrc.fr.assistance.destroy', $a) }}" class="sa-icon-btn sa-icon-btn-delete" title="Delete record">
                                        <i class="mdi mdi-trash-can-outline"></i>
                                    </button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    @if ($fr->assistances->isEmpty())
                        <div class="d-flex align-items-center p-3 rounded-3 text-muted" style="background: var(--sa-slate-50); border: 1px dashed var(--sa-slate-300);">
                            <i class="mdi mdi-information-outline me-2" style="font-size: 1.25rem; color: var(--sa-slate-500);"></i>
                            <span>No government assistance records registered yet.</span>
                        </div>
                    @endif
                    <div class="collapse mt-3" id="assistForm">
                        <form data-assistance-form class="p-3 rounded-3" enctype="multipart/form-data" style="background: var(--sa-slate-50); border: 1px solid var(--sa-slate-200);">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="mblrc-label">Assistance Type</label>
                                    <input name="assistance_type" placeholder="e.g. Livelihood Grant, Medical Assistance" class="mblrc-input" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="mblrc-label">Date Received</label>
                                    <input name="date_received" type="date" class="mblrc-input">
                                </div>
                                <div class="col-md-3">
                                    <label class="mblrc-label">Status</label>
                                    <select name="status" class="mblrc-select">
                                        @foreach (['Pending', 'In Progress', 'Completed'] as $s)
                                            <option value="{{ $s }}">{{ $s }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-12">
                                    <label class="mblrc-label">Supporting Document / Certificate (optional)</label>
                                    <input name="certificate" type="file" accept=".jpg,.jpeg,.png,.gif,.pdf" class="mblrc-input">
                                </div>
                                <div class="col-12 text-end">
                                    <button class="sa-header-btn-primary">Add Assistance Record</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 3: GEOTAG & LOCATION --}}
        <div class="tab-pane fade" id="tab-geotag" role="tabpanel">
            <div class="mblrc-form-card">
                <div class="mblrc-form-card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="mblrc-form-header-icon mblrc-icon-navy">
                            <i class="mdi mdi-map-marker-radius"></i>
                        </div>
                        <h4 class="mb-0 fw-bold" style="font-size: 0.95rem; color: var(--sa-slate-900);">Placement Geotag &amp; Location</h4>
                    </div>
                </div>
                <div class="mblrc-form-card-body">
                    <form data-location-form class="p-3 rounded-3" style="background: var(--sa-slate-50); border: 1px solid var(--sa-slate-200);">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="mblrc-label">Placement Address</label>
                                <input name="placement_address" value="{{ $fr->placement_address }}" placeholder="Enter placement address" class="mblrc-input" required>
                            </div>
                            <div class="col-md-5">
                                <label class="mblrc-label">Landmark <span class="text-muted fw-normal">(optional)</span></label>
                                <input name="landmark" value="" placeholder="Near New Opon Elementary School" class="mblrc-input">
                            </div>
                            <div class="col-12">
                                <div data-location-status class="small text-muted" role="status" aria-live="polite">
                                    @if ($fr->latitude !== null && $fr->longitude !== null)
                                        Saved location: {{ $fr->placement_address ?: 'Coordinates available' }}
                                    @else
                                        Locating the saved residential address&hellip;
                                    @endif
                                </div>
                            </div>
                            <input name="latitude" type="hidden" value="{{ $fr->latitude }}">
                            <input name="longitude" type="hidden" value="{{ $fr->longitude }}">
                            <div class="col-12">
                                <div id="frLocationMap"></div>
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" data-location-save-button class="sa-header-btn-primary">
                                    <i class="mdi mdi-content-save"></i>
                                    <span>Save Location</span>
                                </button>
                            </div>
                        </div>
                    </form>
                    <div data-location-history class="mt-3"></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const root = document.getElementById('frProfile');
    if (!root) return;

    function token() {
        return document.querySelector('meta[name="csrf-token"]')?.content;
    }

    async function postJson(url, body, method = 'POST') {
        const isForm = body instanceof FormData;
        const res = await fetch(url, {
            method,
            headers: {
                'X-CSRF-TOKEN': token(),
                'Accept': 'application/json',
                ...(isForm ? {} : { 'Content-Type': 'application/json' }),
            },
            body: isForm ? body : JSON.stringify(body),
        });
        return res.json().catch(() => ({}));
    }

    initAssistance(root);
    initLocationHistory(root);

    // Education / work
    root.querySelector('[data-education-form]')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = e.target;
        const r = await postJson(root.dataset.educationStore, {
            educational_attainment: f.educational_attainment.value,
            occupation: f.occupation.value,
        });
        if (r.success) location.reload();
    });

    function initLocationHistory(root) {
        fetch(root.dataset.locationHistory, { headers: { Accept: 'application/json' } })
            .then((r) => r.json())
            .then((rows) => {
                const box = root.querySelector('[data-location-history]');
                if (!box) return;
                box.innerHTML = rows.length
                    ? '<div class="p-3 rounded-3" style="background: var(--sa-slate-50); border: 1px solid var(--sa-slate-200);"><h6 class="fw-bold text-muted mb-2" style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em;">Placement History</h6>' + rows.map((h) =>
                        `<div class="d-flex align-items-center gap-2 mb-1" style="font-size: 0.875rem;"><i class="mdi mdi-map-marker text-primary"></i> <span>${h.placement_address ?? ''}</span> <span class="text-muted small">(${h.updated_by ?? ''})</span></div>`).join('') + '</div>'
                    : '';
            });
    }

    function initAssistance(root) {
        const list = root.querySelector('[data-assistance-list]');

        root.querySelector('[data-assistance-form]')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const r = await postJson(root.dataset.assistanceStore, new FormData(e.target));
            if (r.success) location.reload();
        });

        list?.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-assistance-delete]');
            if (!btn) return;
            const r = await postJson(btn.dataset.assistanceDelete, {}, 'DELETE');
            if (r.success) location.reload();
        });
    }
})();
</script>
@endpush
