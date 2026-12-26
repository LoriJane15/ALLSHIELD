@extends('layouts.skydash-v')
@section('title', 'Implementation Plan')
@section('heading', 'Implementation Plan')

@php
    $statusStyle = match ($implan->status) {
        'verified' => 'background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;',
        'ongoing' => 'background:#eef4fc;color:#002858;border:1px solid rgba(11,77,162,0.24);',
        'submitted' => 'background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd;',
        'not yet started' => 'background:#fff1f2;color:#be123c;border:1px solid #fecdd3;',
        default => 'background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;',
    };
    $visiblePhotos = $response?->photos ?? collect();
@endphp

@push('styles')
<style>
    .ga-show-wrap {
        width: 100%;
        max-width: none;
        margin: 0;
        padding-bottom: 2.5rem;
    }

    .ga-show-hero {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 55%, #fff8eb 100%);
        border: 1.5px solid #cbd5e1;
        border-left: 4px solid #002858;
        border-radius: 16px;
        padding: 1.25rem 1.55rem;
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        box-shadow: 0 2px 10px rgba(0, 40, 88, 0.05);
    }

    .ga-show-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        margin-bottom: 1.25rem;
    }

    .ga-show-card-header {
        padding: 0.95rem 1.35rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .ga-show-card-title {
        font-size: 0.95rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .ga-btn-navy {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background: #002858;
        color: #ffffff;
        border: 1.5px solid #002858;
        border-radius: 10px;
        padding: 0.48rem 1rem;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .ga-btn-navy:hover {
        background: #0b4da2;
        border-color: #0b4da2;
        color: #ffffff;
        text-decoration: none;
    }

    .ga-btn-outline {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background: #ffffff;
        color: #002858;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.48rem 1rem;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .ga-btn-outline:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
        text-decoration: none;
    }

    /* Clean Tabs — Override Skydash default .tab-content box border */
    .ga-tab-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        padding: 0.85rem 1.35rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-bottom: 1px solid #e2e8f0;
    }

    .ga-tabs {
        display: inline-flex;
        background: #e2e8f0;
        border-radius: 10px;
        padding: 3px;
        gap: 3px;
        border: none !important;
        margin: 0 !important;
    }

    .ga-tabs .nav-item {
        margin: 0;
    }

    .ga-tabs .nav-link {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-weight: 700;
        font-size: 0.82rem;
        color: #475569;
        border: none !important;
        border-radius: 8px !important;
        padding: 0.46rem 1rem !important;
        background: transparent;
        transition: all 0.15s ease;
    }

    .ga-tabs .nav-link:hover {
        color: #002858;
    }

    .ga-tabs .nav-link.active {
        color: #002858 !important;
        background: #ffffff !important;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
    }

    .ga-show-card .tab-content {
        border: none !important;
        padding: 1.35rem !important;
        background: #ffffff !important;
    }

    .ga-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.9rem;
    }

    .ga-info-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.95rem 1.1rem;
    }

    .ga-info-box-label {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 0.35rem;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }

    .ga-info-box-value {
        font-size: 0.88rem;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.5;
        word-break: break-word;
    }

    .ga-response-section {
        margin-top: 1.1rem;
        padding-top: 1.1rem;
        border-top: 1px solid #e2e8f0;
    }

    .ga-response-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.75rem;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .ga-metric-tile {
        border-radius: 12px;
        padding: 0.9rem 1.05rem;
        margin-bottom: 0.8rem;
        border: 1px solid #e2e8f0;
        border-left: 3.5px solid #002858;
        background: #f8fafc;
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
    }

    .ga-metric-icon {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .ga-metric-label {
        font-size: 0.69rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 0.15rem;
    }

    .ga-metric-value {
        font-size: 0.98rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        line-height: 1.3;
        word-break: break-word;
    }

    .ga-mov-card {
        display: block;
        position: relative;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        overflow: hidden;
        background: #f8fafc;
        transition: all 0.18s ease;
    }

    .ga-mov-card:hover {
        border-color: #0b4da2;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 40, 88, 0.12);
    }

    .ga-mov-card img {
        height: 125px;
        width: 100%;
        object-fit: cover;
        display: block;
    }

    /* Executive Crest Modals */
    .ga-modal-content {
        border-radius: 16px !important;
        overflow: hidden !important;
        border: 1.5px solid #cbd5e1 !important;
        box-shadow: 0 24px 48px -12px rgba(0, 40, 88, 0.25) !important;
    }

    .ga-modal-header {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 55%, #fff8eb 100%);
        border-bottom: 1px solid #e2e8f0;
        border-left: 4px solid #002858;
        padding: 1.15rem 1.4rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .ga-modal-header.is-danger {
        border-left-color: #be123c;
        background: linear-gradient(135deg, #ffffff 0%, #fff1f2 100%);
    }

    .ga-modal-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.22);
        color: #002858;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .ga-modal-icon.is-danger {
        background: #fff1f2;
        border-color: #fecdd3;
        color: #be123c;
    }

    .ga-modal-close {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        cursor: pointer;
        transition: all 0.15s ease;
        flex-shrink: 0;
    }

    .ga-modal-close:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .ga-modal-body {
        padding: 1.35rem 1.4rem;
        background: #ffffff;
    }

    .ga-modal-footer {
        padding: 0.9rem 1.4rem;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.6rem;
    }

    .ga-field-label {
        font-size: 0.76rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #334155;
        margin-bottom: 0.4rem;
        display: block;
    }

    .ga-textarea {
        width: 100%;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.7rem 0.85rem;
        font-size: 0.86rem;
        color: #0f172a;
        background: #ffffff;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ga-textarea:focus {
        outline: none;
        border-color: #0b4da2;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.12);
    }

    .ga-upload-zone {
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        padding: 1.5rem 1.2rem;
        text-align: center;
        background: #f8fafc;
        transition: all 0.15s ease;
        cursor: pointer;
    }

    .ga-upload-zone:hover {
        border-color: #0b4da2;
        background: #eef4fc;
    }

    @media (max-width: 767px) {
        .ga-info-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="ga-show-wrap">
    <div class="ga-show-hero no-print">
        <div>
            <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #d98200;">Government Agency &middot; Implementation Plan Detail</div>
            <h1 class="mb-0 font-weight-bold" style="font-size: 1.35rem; color: #002858;">Implementation Plan</h1>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge" style="border-radius: 999px; font-size: 0.76rem; font-weight: 800; padding: 0.35rem 0.8rem; {{ $statusStyle }}">
                {{ ucfirst($implan->status) }}
            </span>
            <a href="{{ route('gov_agency.implan.index') }}" class="ga-btn-outline">
                <i class="mdi mdi-arrow-left"></i>
                <span>Back</span>
            </a>
        </div>
    </div>

    {{-- Accept / reject if still pending --}}
    @if (! $response || $response->response_status === 'pending')
        <div class="ga-show-card no-print" style="border-left: 4px solid #d98200;">
            <div class="p-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="mdi mdi-bell-ring-outline" style="color: #d98200; font-size: 1.25rem;"></i>
                    <span class="font-weight-bold" style="color: #002858; font-size: 0.92rem;">Respond to this assignment</span>
                </div>
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('gov_agency.implan.respond', $implan) }}" class="m-0">
                        @csrf
                        <input type="hidden" name="response_status" value="accepted">
                        <button class="btn btn-sm" style="background: #059669; color: #fff; font-weight: 700; border-radius: 9px; padding: 0.45rem 1rem;">
                            <i class="mdi mdi-check mr-1"></i> Accept
                        </button>
                    </form>
                    <button class="btn btn-sm" style="background: #fff1f2; color: #be123c; border: 1.5px solid #fecdd3; font-weight: 700; border-radius: 9px; padding: 0.45rem 1rem;" data-bs-toggle="modal" data-bs-target="#rejectModal">
                        <i class="mdi mdi-close mr-1"></i> Reject
                    </button>
                </div>
            </div>
        </div>
    @elseif ($response->response_status === 'rejected')
        <div class="ga-show-card no-print" style="border-color: #fecdd3; border-left: 4px solid #be123c;">
            <div class="p-3 px-4">
                <div class="font-weight-bold mb-1" style="color: #be123c;"><i class="mdi mdi-close-circle-outline mr-1"></i> Rejected</div>
                <p class="text-muted mb-0 small">{{ $response->rejection_reason }}</p>
            </div>
        </div>
    @endif

    {{-- Official IMPLAN Format --}}
    <div class="ga-show-card">
        <div class="ga-show-card-header no-print">
            <h2 class="ga-show-card-title">
                <i class="mdi mdi-file-document-outline" style="color: #0b4da2;"></i>
                <span>Official Implementation Plan Format</span>
            </h2>
            <button type="button" class="ga-btn-navy" onclick="window.print()" data-print-implan>
                <i class="mdi mdi-printer"></i>
                <span>Print</span>
            </button>
        </div>
        <div class="p-3">
            @include('implan._official_format', [
                'implans' => collect([$implan->loadMissing('responses.govAgency')]),
                'municipality' => $implan->lguUser?->municipality,
                'areaNamesByImplan' => collect([$implan->id => $areaNames]),
                'agenciesById' => $responsibleAgenciesById,
                'agencyScopeId' => $agencyScopeId,
                'showAgencyResponseAttribution' => false,
                'showAllResponsibleAgencies' => true,
            ])
        </div>
    </div>

    <div class="row no-print">
        {{-- LEFT: tabbed detail --}}
        <div class="col-lg-8">
            <div class="ga-show-card">
                <div class="ga-tab-bar">
                    <ul class="nav nav-tabs ga-tabs" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#info" type="button">
                                <i class="mdi mdi-information-outline"></i>
                                <span>Information</span>
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#monitoring" type="button">
                                <i class="mdi mdi-image-multiple"></i>
                                <span>Mode of Verification</span>
                                @if ($visiblePhotos->isNotEmpty())
                                    <span style="background: #eef4fc; color: #0b4da2; border-radius: 999px; padding: 0.08rem 0.45rem; font-size: 0.7rem; font-weight: 800;">
                                        {{ $visiblePhotos->count() }}
                                    </span>
                                @endif
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="tab-content">
                    {{-- Information --}}
                    <div class="tab-pane fade show active" id="info" role="tabpanel">
                        <div class="ga-info-grid">
                            <div class="ga-info-box">
                                <div class="ga-info-box-label">
                                    <i class="mdi mdi-target" style="color: #0b4da2;"></i>
                                    <span>Expected Results/Outcome</span>
                                </div>
                                <div class="ga-info-box-value">{{ $implan->outcome ?: '—' }}</div>
                            </div>
                            <div class="ga-info-box">
                                <div class="ga-info-box-label">
                                    <i class="mdi mdi-cash-multiple" style="color: #059669;"></i>
                                    <span>Resources Needed (Funding)</span>
                                </div>
                                <div class="ga-info-box-value">{{ $implan->resources ?: '—' }}</div>
                            </div>
                            <div class="ga-info-box">
                                <div class="ga-info-box-label">
                                    <i class="mdi mdi-account-multiple-outline" style="color: #d98200;"></i>
                                    <span>Support Needed</span>
                                </div>
                                <div class="ga-info-box-value">{{ $implan->support ?: '—' }}</div>
                            </div>
                            <div class="ga-info-box">
                                <div class="ga-info-box-label">
                                    <i class="mdi mdi-calendar-clock" style="color: #002858;"></i>
                                    <span>Duration</span>
                                </div>
                                <div class="ga-info-box-value">{{ $implan->duration ?: '—' }}</div>
                            </div>
                        </div>

                        <div class="ga-response-section">
                            <div class="ga-response-header">
                                <div>
                                    <div class="font-weight-bold" style="font-size: 0.9rem; color: #002858;">
                                        <i class="mdi mdi-clipboard-text-outline mr-1" style="color: #0b4da2;"></i>Your Agency Response
                                    </div>
                                    <div class="small text-muted">Record your agency's Action Taken and Remarks for this plan.</div>
                                </div>
                                <button class="ga-btn-navy" data-bs-toggle="modal" data-bs-target="#editImplanModal">
                                    <i class="mdi mdi-pencil"></i>
                                    <span>Edit Response</span>
                                </button>
                            </div>
                            <div class="ga-info-grid">
                                <div class="ga-info-box" style="background: #f4f8fe; border-color: rgba(11, 77, 162, 0.2);">
                                    <div class="ga-info-box-label" style="color: #0b4da2;">Action Taken</div>
                                    <div class="ga-info-box-value">{{ $response?->action_taken ?: 'No action recorded yet.' }}</div>
                                </div>
                                <div class="ga-info-box" style="background: #f4f8fe; border-color: rgba(11, 77, 162, 0.2);">
                                    <div class="ga-info-box-label" style="color: #0b4da2;">Remarks</div>
                                    <div class="ga-info-box-value">{{ $response?->remarks ?: 'No remarks recorded yet.' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Mode of Verification --}}
                    <div class="tab-pane fade" id="monitoring" role="tabpanel">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                            <div>
                                <div class="font-weight-bold" style="font-size: 0.9rem; color: #002858;">Uploaded Verification Photos</div>
                                <div class="small text-muted">Supporting photo documentation uploaded by your agency.</div>
                            </div>
                            <button class="ga-btn-navy" data-bs-toggle="modal" data-bs-target="#addPhotoModal">
                                <i class="mdi mdi-cloud-upload-outline"></i>
                                <span>Add Mode of Verification</span>
                            </button>
                        </div>
                        @if ($visiblePhotos->isNotEmpty())
                            <div class="row g-3">
                                @foreach ($visiblePhotos as $photo)
                                    <div class="col-6 col-sm-4 col-md-3">
                                        <a href="{{ route('gov_agency.implan.photos.show', [$implan, $photo]) }}" target="_blank" class="ga-mov-card">
                                            <img src="{{ route('gov_agency.implan.photos.show', [$implan, $photo]) }}" alt="Mode of verification">
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-5 rounded-3" style="background: #f8fafc; border: 1.5px dashed #cbd5e1; color: #64748b;">
                                <i class="mdi mdi-image-outline d-block mb-2" style="font-size: 2.2rem; color: #94a3b8;"></i>
                                <div class="font-weight-bold mb-1" style="color: #002858;">No mode of verification available.</div>
                                <div class="small">Click <strong>Add Mode of Verification</strong> above to upload supporting photos.</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT: summary --}}
        <div class="col-lg-4">
            <div class="ga-show-card">
                <div class="ga-show-card-header">
                    <h2 class="ga-show-card-title">
                        <i class="mdi mdi-information-outline" style="color: #0b4da2;"></i>
                        <span>Plan Summary</span>
                    </h2>
                    <span class="badge" style="border-radius: 999px; font-size: 0.72rem; font-weight: 800; padding: 0.28rem 0.7rem; {{ $statusStyle }}">
                        {{ ucfirst($implan->status) }}
                    </span>
                </div>
                <div class="p-3">
                    <div class="mb-3 pb-3 border-bottom">
                        <div style="font-size: 0.69rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 0.25rem;">Issue / Concern</div>
                        <h4 class="mb-0 font-weight-bold" style="font-size: 1rem; color: #0f172a; line-height: 1.4;">{{ $implan->issues }}</h4>
                    </div>

                    <div class="ga-metric-tile" style="border-left-color: #d98200;">
                        <div class="ga-metric-icon" style="background: #fffbeb; color: #d98200;">
                            <i class="mdi mdi-account-group-outline"></i>
                        </div>
                        <div style="min-width: 0;">
                            <div class="ga-metric-label">Target Beneficiary</div>
                            <div class="ga-metric-value" style="color: #92400e;">{{ $implan->beneficiaries ?: '—' }}</div>
                        </div>
                    </div>

                    <div class="ga-metric-tile" style="border-left-color: #059669;">
                        <div class="ga-metric-icon" style="background: #ecfdf5; color: #059669;">
                            <i class="mdi mdi-cash-multiple"></i>
                        </div>
                        <div style="min-width: 0;">
                            <div class="ga-metric-label">Resources Needed</div>
                            <div class="ga-metric-value" style="color: #065f46;">{{ $implan->resources ?: '—' }}</div>
                        </div>
                    </div>

                    <div class="ga-metric-tile" style="border-left-color: #0b4da2;">
                        <div class="ga-metric-icon" style="background: #eef4fc; color: #0b4da2;">
                            <i class="mdi mdi-map-marker-outline"></i>
                        </div>
                        <div style="min-width: 0;">
                            <div class="ga-metric-label">Target Area</div>
                            <div class="ga-metric-value" style="color: #002858;">{{ $areaNames->join(', ') ?: 'No Areas Defined' }}</div>
                        </div>
                    </div>

                    <div class="pt-2 border-top">
                        <div class="ga-metric-label mb-2">Your Agency Assignment</div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @forelse (($implan->agencies ?? []) as $aid)
                                @php $ag = $agenciesById[$aid] ?? null; @endphp
                                @if ($ag && $ag->profile)
                                    <div style="width: 40px; height: 40px; border-radius: 10px; border: 1.5px solid #cbd5e1; background: #fff; display: flex; align-items: center; justify-content: center; padding: 4px;" title="{{ $ag->name }} ({{ $ag->acronym }})">
                                        <img src="{{ asset('assets/logoAgency/'.$ag->profile) }}" alt="{{ $ag->name }}"
                                             style="width: 100%; height: 100%; object-fit: contain;" onerror="this.style.display='none'">
                                    </div>
                                @elseif ($ag)
                                    <span class="badge" style="background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.22);">{{ $ag->name }}</span>
                                @endif
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                            @if ($isSharedAction)
                                <span class="badge" style="background: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd; border-radius: 999px; font-weight: 700; padding: 0.25rem 0.65rem;">Shared action</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Edit Agency Response Modal --}}
    <div class="modal fade" id="editImplanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content ga-modal-content">
                <div class="ga-modal-header">
                    <div class="d-flex align-items-center" style="gap: 0.85rem;">
                        <div class="ga-modal-icon">
                            <i class="mdi mdi-pencil-box-outline"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.68rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #d98200;">Agency Response</div>
                            <h3 class="mb-0 font-weight-bold" style="color: #002858; font-size: 1.12rem;">Update Agency Response</h3>
                        </div>
                    </div>
                    <button type="button" class="ga-modal-close" data-bs-dismiss="modal" aria-label="Close">
                        <i class="mdi mdi-close"></i>
                    </button>
                </div>
                <form method="POST" action="{{ route('gov_agency.implan.update', $implan) }}">
                    @csrf @method('PUT')
                    <div class="ga-modal-body">
                        <p class="text-muted small mb-3">Update only your agency's Action Taken and Remarks. The Local Government Unit baseline plan remains read-only.</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="ga-field-label" for="ga-action-taken">Action Taken</label>
                                <textarea id="ga-action-taken" name="action_taken" class="ga-textarea" rows="5" placeholder="Describe the concrete action taken by your agency...">{{ old('action_taken', $response?->action_taken) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="ga-field-label" for="ga-remarks">Remarks</label>
                                <textarea id="ga-remarks" name="remarks" class="ga-textarea" rows="5" placeholder="Add supporting notes, status updates, or coordination remarks...">{{ old('remarks', $response?->remarks) }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="ga-modal-footer">
                        <button type="button" class="ga-btn-outline" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="ga-btn-navy">
                            <i class="mdi mdi-content-save"></i>
                            <span>Save changes</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Add Mode of Verification Modal --}}
    <div class="modal fade" id="addPhotoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content ga-modal-content">
                <div class="ga-modal-header">
                    <div class="d-flex align-items-center" style="gap: 0.85rem;">
                        <div class="ga-modal-icon">
                            <i class="mdi mdi-cloud-upload-outline"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.68rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #d98200;">Verification Files</div>
                            <h3 class="mb-0 font-weight-bold" style="color: #002858; font-size: 1.12rem;">Add Mode of Verification</h3>
                        </div>
                    </div>
                    <button type="button" class="ga-modal-close" data-bs-dismiss="modal" aria-label="Close">
                        <i class="mdi mdi-close"></i>
                    </button>
                </div>
                <form method="POST" action="{{ route('gov_agency.implan.photos', $implan) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="ga-modal-body">
                        <label class="ga-field-label" for="implan-mov-files">Select file(s)</label>
                        <label for="implan-mov-files" class="ga-upload-zone d-block mb-2">
                            <i class="mdi mdi-image-plus d-block mb-1" style="font-size: 2rem; color: #0b4da2;"></i>
                            <div class="font-weight-bold" style="color: #002858; font-size: 0.88rem;">Choose verification images</div>
                            <div class="small text-muted">Accepted formats: JPG, PNG, GIF &middot; Multiple files supported</div>
                            <div id="gaMovSelectedInfo" class="small font-weight-bold mt-2" style="color: #059669;" hidden></div>
                        </label>
                        <input id="implan-mov-files" type="file" name="photos[]" class="form-control mt-2" style="border-radius: 10px; border: 1.5px solid #cbd5e1; font-size: 0.82rem;" accept=".jpg,.jpeg,.png,.gif" multiple required>
                    </div>
                    <div class="ga-modal-footer">
                        <button type="button" class="ga-btn-outline" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="ga-btn-navy">
                            <i class="mdi mdi-upload"></i>
                            <span>Upload</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Reject Modal --}}
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content ga-modal-content">
                <div class="ga-modal-header is-danger">
                    <div class="d-flex align-items-center" style="gap: 0.85rem;">
                        <div class="ga-modal-icon is-danger">
                            <i class="mdi mdi-alert-circle-outline"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.68rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #be123c;">Assignment Action</div>
                            <h3 class="mb-0 font-weight-bold" style="color: #9f1239; font-size: 1.12rem;">Reject Implementation Plan</h3>
                        </div>
                    </div>
                    <button type="button" class="ga-modal-close" data-bs-dismiss="modal" aria-label="Close">
                        <i class="mdi mdi-close"></i>
                    </button>
                </div>
                <form method="POST" action="{{ route('gov_agency.implan.respond', $implan) }}">
                    @csrf
                    <input type="hidden" name="response_status" value="rejected">
                    <div class="ga-modal-body">
                        <label class="ga-field-label" for="ga-reject-reason">Reason for Rejection</label>
                        <textarea id="ga-reject-reason" name="rejection_reason" rows="4" required class="ga-textarea" placeholder="Please state clearly why this implementation plan cannot be accepted by your agency..."></textarea>
                    </div>
                    <div class="ga-modal-footer">
                        <button type="button" data-bs-dismiss="modal" class="ga-btn-outline">Cancel</button>
                        <button class="btn btn-danger" style="border-radius: 10px; font-weight: 700; padding: 0.48rem 1.05rem;">
                            <i class="mdi mdi-close-circle-outline mr-1"></i> Submit Rejection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var movInput = document.getElementById('implan-mov-files');
    var movInfo = document.getElementById('gaMovSelectedInfo');
    if (movInput && movInfo) {
        movInput.addEventListener('change', function () {
            var count = movInput.files ? movInput.files.length : 0;
            if (count > 0) {
                movInfo.textContent = count === 1
                    ? 'Selected: ' + movInput.files[0].name
                    : count + ' files selected';
                movInfo.hidden = false;
            } else {
                movInfo.hidden = true;
                movInfo.textContent = '';
            }
        });
    }
});
</script>
@endpush
