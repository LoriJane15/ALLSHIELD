@extends('layouts.skydash-v')
@section('title', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification')
@section('heading', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/mblrc-dashboard.css') }}">
<style>
    .workspace-upload { margin-bottom: 1.25rem; }
    .workspace-upload .form-check { padding-left: 1.6rem; }
    .japic-final-actions {
        align-items: center;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        display: flex;
        flex-wrap: wrap;
        gap: 0.9rem;
        justify-content: space-between;
        padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .japic-final-upload-form {
        border-top: 1px solid #e2e8f0;
        flex: 0 0 100%;
        padding-top: 1rem;
    }
    .japic-final-upload-form .form-group { max-width: 620px; }
    .japic-signing-card {
        background: linear-gradient(135deg, #ffffff 0%, #fffbeb 100%);
        border: 1.5px solid #fcd34d;
        border-left: 4px solid #d98200;
        border-radius: 14px;
        padding: 1.15rem 1.35rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 2px 8px rgba(217, 130, 0, 0.08);
    }
    .japic-signing-title {
        font-size: 0.95rem;
        font-weight: 800;
        color: #002858;
        margin-bottom: 0.25rem;
    }
    .japic-signing-sub {
        font-size: 0.82rem;
        color: #475569;
        margin-bottom: 0.9rem;
    }
    .japic-btn-navy {
        background: #002858;
        color: #ffffff;
        border: 1.5px solid #002858;
        font-weight: 700;
        border-radius: 10px;
        padding: 0.55rem 1.2rem;
        transition: all 0.15s ease;
    }
    .japic-btn-navy:hover {
        background: #0b4da2;
        border-color: #0b4da2;
        color: #ffffff;
    }
    .japic-btn-gold {
        background: #d98200;
        color: #ffffff;
        border: 1.5px solid #d98200;
        font-weight: 750;
        border-radius: 10px;
        padding: 0.6rem 1.35rem;
        transition: all 0.15s ease;
    }
    .japic-btn-gold:hover {
        background: #b45309;
        border-color: #b45309;
        color: #ffffff;
    }
    .personnel-row {
        padding: 1rem 1.25rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
        margin-bottom: 0.75rem;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .personnel-row:hover {
        background: #ffffff;
        border-color: #cbd5e1;
    }
    .certification-document-frame {
        width: 100%;
        min-height: 700px;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        background: #ffffff;
    }
</style>
@include('components.processing-workspace.styles')
@endpush

@section('content')
@php
    $fr = $processing->surfacedFormerRebel;
    $showSigningSection = $canSubmitForSigning || ($canEditDraft && $processing->status === \App\Enums\JapicCertificationStatus::Pending);
@endphp
<div class="fr-profile-container">
    <div class="module-nav-top">
        <a href="{{ $backUrl ?? route('japic.certifications.show', $processing) }}" class="module-back-link">
            <i class="mdi mdi-arrow-left"></i> {{ $backLabel ?? 'Back to Certification Profile' }}
        </a>
    </div>
    <header class="process-workspace-header">
        <div>
            <h1>Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification</h1>
            <p>{{ $fr->reference_number }} &middot; {{ $fr->display_name }}</p>
        </div>
        <span class="process-workspace-status">{{ $processing->status->value }}</span>
    </header>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="process-workspace-grid">
        <main class="process-workspace-main">
            @if($responsibleProcessor && $processing->currentFinalVersion)
                <div class="workspace-upload" id="japic-final-upload">
                    <section class="japic-final-actions" aria-label="Final Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee certification actions">
                        <div>
                            <strong class="d-block" style="color: #002858;">Uploaded Final Certification</strong>
                            <small class="text-muted">{{ $processing->currentFinalVersion->original_filename }} &middot; Final file has already been uploaded.</small>
                        </div>
                        <a class="btn btn-sm japic-btn-navy" href="{{ route('japic.certifications.document-versions.preview', [$processing, $processing->currentFinalVersion]) }}" target="_blank" rel="noopener">
                            <i class="mdi mdi-eye-outline mr-1"></i> View Uploaded Certification
                        </a>
                    </section>
                </div>
            @elseif($canUploadFinal)
                <div class="workspace-upload" id="japic-final-upload">
                    <section class="japic-final-actions" aria-label="Upload final Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee certification">
                        <div>
                            <strong class="d-block" style="color: #002858;">Upload Certification</strong>
                            <small class="text-muted">Upload the completed signed PDF when it is ready.</small>
                        </div>
                        <form class="japic-final-upload-form" method="POST" action="{{ route('japic.certifications.final-document.upload', $processing) }}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="revision" value="{{ $processing->draft?->revision ?? 0 }}">
                            <input type="hidden" name="lock_version" value="{{ $processing->lock_version }}">
                            <div class="form-group">
                                <label for="final-document" class="mblrc-label">Final signed PDF</label>
                                <input id="final-document" class="form-control mblrc-input" type="file" name="document" accept="application/pdf,.pdf" required>
                            </div>
                            <div class="form-check mb-2">
                                <input id="all-signatories-confirmed" class="form-check-input" type="checkbox" name="all_signatories_confirmed" value="1" required>
                                <label class="form-check-label small" for="all-signatories-confirmed">I confirm this is the final signed certification and the required Prepared By and Attested By personnel and ranks are present in the uploaded document.</label>
                            </div>
                            <div class="form-check mb-3">
                                <input id="correct-final-confirmed" class="form-check-input" type="checkbox" name="correct_final_confirmed" value="1" required>
                                <label class="form-check-label small" for="correct-final-confirmed">I confirm this PDF is the correct final certification for {{ $fr->reference_number }} &mdash; {{ $fr->display_name }}.</label>
                            </div>
                            <button class="btn japic-btn-navy" type="submit"><i class="mdi mdi-upload mr-1"></i> Upload Certification</button>
                        </form>
                    </section>
                </div>
            @endif

            @if(session('japic_preview_notice'))
                <p class="alert alert-warning" role="status">{{ session('japic_preview_notice') }}</p>
            @endif
            @if($draftReadOnly)
                @include('japic.certifications.partials.draft-editor')
            @elseif($canPreviewFinal)
                <iframe class="certification-document-frame" title="Uploaded final Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee certification" src="{{ route('japic.certifications.document-versions.preview', ['japicCertificationProcessing' => $processing, 'version' => $processing->currentFinalVersion, 'file' => 1]) }}" loading="lazy"></iframe>
            @elseif($canEditDraft)
                @include('japic.certifications.partials.draft-editor')
                @if($showSigningSection)
                    <section class="japic-signing-card" id="japicSubmitForSigningCard" @if(! $canSubmitForSigning) hidden @endif aria-label="Submit certification for signature">
                        <div class="japic-signing-title"><i class="mdi mdi-draw mr-1" style="color: #d98200;"></i> Ready for Official Signature</div>
                        <p class="japic-signing-sub">Ensure Control Number, Date Issued, all narrative fields, and Prepared By / Attested By signatories are filled in. Any unsaved edits will be saved automatically before marking for signature.</p>
                        <form id="japicSubmitForSigningForm" method="POST" action="{{ route('japic.certifications.submit-for-signing', $processing) }}">
                            @csrf
                            <input type="hidden" name="revision" value="{{ $processing->draft?->revision ?? 0 }}">
                            <input type="hidden" name="lock_version" value="{{ $processing->lock_version }}">
                            @if($processing->delayed)
                                <div class="mb-3">
                                    <label for="submit-delay" class="mblrc-label text-danger">Delay reason</label>
                                    <textarea id="submit-delay" name="delay_reason" class="form-control mblrc-input" maxlength="2000" required placeholder="State the reason for delay...">{{ old('delay_reason') }}</textarea>
                                </div>
                            @endif
                            <div id="japicSubmitSigningError" class="alert alert-danger py-2 px-3 small mb-3" role="alert" hidden></div>
                            <button class="btn japic-btn-gold" type="submit" id="japicSubmitForSigningBtn">
                                <i class="mdi mdi-send mr-1"></i> Submit / Mark as For Signature
                            </button>
                        </form>
                    </section>
                @endif
            @elseif($canPreviewDraft)
                @if($processing->status === \App\Enums\JapicCertificationStatus::Cancelled || Gate::denies('view', $processing))
                    <iframe class="certification-document-frame" title="Official Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee certification draft preview" src="{{ route('japic.certifications.preview', ['japicCertificationProcessing' => $processing, 'embedded' => 1]) }}" loading="lazy"></iframe>
                @else
                    <a class="btn btn-outline-primary" href="{{ route('japic.certifications.preview', $processing) }}">Preview Draft</a>
                @endif
            @else
                <section class="profile-card"><div class="profile-card-body">Certification document is not yet available.</div></section>
            @endif
        </main>
        @include('components.processing-workspace.sidebar', ['sidebarId' => 'japic-workspace', 'comments' => $processing->comments, 'events' => $workspaceEvents, 'commentAction' => route('japic.certifications.comments.store', $processing), 'canComment' => $canComment])
    </div>
</div>
@endsection
