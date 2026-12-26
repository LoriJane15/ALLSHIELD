@extends('layouts.skydash-v')
@section('title', 'Provincial Social Welfare and Development Office Enrollment Documents')
@section('heading', $heading ?? 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/mblrc-dashboard.css') }}">
<style>
    .record-doc-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.15rem 1.35rem;
        margin-bottom: 0.85rem;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .record-doc-item:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
        transform: translateY(-1px);
    }
    .record-doc-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: #eef4fc;
        color: #002858;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }
    .record-security-note {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1rem 1.25rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-size: 0.825rem;
        color: #64748b;
    }
</style>
@endpush

@section('content')
<div class="mblrc-dashboard-container">
    {{-- Navigation Breadcrumb --}}
    <div class="module-nav-top mb-3">
        <a href="{{ $backUrl }}" class="module-back-link">
            <i class="mdi mdi-arrow-left"></i>
            <span>Back to surfaced Former Rebel profile</span>
        </a>
    </div>

    {{-- Modern Hero Banner --}}
    <div class="mblrc-hero mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="position: relative; z-index: 2; gap: 1rem;">
            <div class="d-flex align-items-center" style="gap: 1.25rem;">
                <div class="mblrc-hero-icon-box">
                    <i class="mdi mdi-file-document-box-multiple-outline"></i>
                </div>
                <div>
                    <div class="mblrc-hero-eyebrow">
                        Provincial Social Welfare and Development Office Program &middot; Social Welfare Intake Records
                    </div>
                    <h1 class="mblrc-hero-title">Provincial Social Welfare and Development Office Enrollment Documents</h1>
                    <p class="mblrc-hero-sub">Authoritative enrollment dossiers, social case studies, and municipal endorsements.</p>
                </div>
            </div>
            <div>
                <span class="badge" style="background: rgba(255,255,255,0.15); color: #ffffff; padding: 0.5rem 1rem; font-size: 0.8125rem; font-weight: 750; border-radius: 8px; backdrop-filter: blur(4px); border: 1px solid rgba(255,255,255,0.2);">
                    <i class="mdi mdi-shield-check mr-1"></i> Verified Repository
                </span>
            </div>
        </div>
    </div>

    {{-- Main Document Card --}}
    <section class="mblrc-form-card mb-4" aria-labelledby="pswdo-docs-heading">
        <div class="mblrc-form-card-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <i class="mdi mdi-file-document-outline" style="font-size: 1.25rem; color: #0b4da2;"></i>
                <h2 id="pswdo-docs-heading" class="mb-0" style="font-size: 0.95rem; font-weight: 800; color: #0f172a;">
                    Enrollment File Archive
                </h2>
            </div>
            @if(count($documents) > 0)
                <span class="badge" style="background: #eef4fc; color: #002858; font-weight: 800; border-radius: 6px; padding: 0.35rem 0.75rem;">
                    {{ count($documents) }} Attached {{ count($documents) === 1 ? 'File' : 'Files' }}
                </span>
            @endif
        </div>
        <div class="mblrc-form-card-body p-3">
            @forelse($documents as $document)
                <div class="record-doc-item">
                    <div class="d-flex align-items-center" style="gap: 1rem; min-width: 0;">
                        <div class="record-doc-icon">
                            <i class="mdi mdi-file-pdf"></i>
                        </div>
                        <div style="min-width: 0;">
                            <h3 class="mb-1 font-weight-bold" style="color: #0f172a; font-size: 0.95rem;">{{ $document['label'] }}</h3>
                            <p class="small text-muted mb-0">
                                <i class="mdi mdi-calendar-clock mr-1" style="color: #0b4da2;"></i>
                                <strong>{{ $document['date']['label'] ? $document['date']['label'].':' : '' }}</strong>{{ $document['date']['label'] ? ' ' : '' }}{{ $document['date']['value'] }}
                            </p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <a class="btn btn-sm" href="{{ $document['previewUrl'] }}" style="background: #002858; color: #ffffff; font-weight: 750; border-radius: 8px; padding: 0.45rem 1rem; border: none; box-shadow: 0 2px 6px rgba(0, 40, 88, 0.18);">
                            <i class="mdi mdi-eye-outline mr-1"></i> View
                        </a>
                        <a class="btn btn-sm" href="{{ $document['downloadUrl'] }}" style="background: #ffffff; color: #0f172a; font-weight: 750; border-radius: 8px; padding: 0.45rem 1rem; border: 1px solid #cbd5e1;">
                            <i class="mdi mdi-download mr-1"></i> Download
                        </a>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <div class="mb-3 mx-auto" style="width: 56px; height: 56px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center;">
                        <i class="mdi mdi-file-outline" style="font-size: 2rem; color: #94a3b8;"></i>
                    </div>
                    <span class="font-weight-bold d-block mb-1" style="font-size: 1rem; color: #002858;">No documents available</span>
                    <small class="text-muted">No official Provincial Social Welfare and Development Office enrollment files have been uploaded for this case profile.</small>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Security Notice Footer --}}
    <div class="record-security-note">
        <i class="mdi mdi-shield-lock-outline" style="font-size: 1.35rem; color: #0b4da2; flex-shrink: 0;"></i>
        <div>
            <strong>Restricted Access &middot; Encrypted Storage:</strong> All documents in this repository are subject to strict data-privacy protocols, verified against tamper-evident SHA-256 checksums, and encrypted at rest with AES-256.
        </div>
    </div>
</div>
@endsection
