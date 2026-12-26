@extends('layouts.skydash-v')
@section('title', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification Profile')
@section('heading', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/mblrc-dashboard.css') }}">
<style>
    .japic-cert-info-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.9rem;
        margin-bottom: 1.15rem;
    }
    .japic-cert-info-tile {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.8rem 1rem;
    }
    .japic-cert-info-label {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 0.25rem;
    }
    .japic-cert-info-value {
        font-size: 0.9rem;
        font-weight: 700;
        color: #002858;
    }
    @media (max-width: 767px) {
        .japic-cert-info-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
@php($fr = $processing->surfacedFormerRebel)
<div class="fr-profile-container">
    <div class="module-nav-top">
        <a href="{{ route('japic.certifications.index') }}" class="module-back-link">
            <i class="mdi mdi-arrow-left"></i>
            <span>Back to Former Rebels for Certification</span>
        </a>
        <ol class="module-breadcrumb" aria-label="Breadcrumb">
            <li><a href="{{ route('japic.dashboard') }}">Dashboard</a></li>
            <li class="separator"><i class="mdi mdi-chevron-right"></i></li>
            <li><a href="{{ route('japic.certifications.index') }}">Certifications</a></li>
            <li class="separator"><i class="mdi mdi-chevron-right"></i></li>
            <li class="active">{{ $fr->reference_number }}</li>
        </ol>
    </div>

    <x-surfaced-fr-progress-timeline :phases="$progressTimeline" />

    <x-surfaced-fr-profile :record="$fr" :progress-timeline="$progressTimeline" information-heading="Former Rebel Profile Information" />

    <x-surfaced-fr-documents-records :summaries="$documentSummaries" :links="$documentLinks" />

    <section class="profile-card mb-4" aria-labelledby="certification-information-heading">
        <div class="profile-card-header">
            <h2 id="certification-information-heading"><i class="mdi mdi-certificate" style="color: #0b4da2;"></i> Certification Information</h2>
        </div>
        <div class="profile-card-body">
            @if($fr->cancellation)
                <div class="alert alert-warning" role="status">Certification processing stopped because the Former Rebel was cancelled.</div>
            @endif
            <div class="japic-cert-info-grid">
                <div class="japic-cert-info-tile">
                    <div class="japic-cert-info-label">Status</div>
                    <div class="japic-cert-info-value">{{ $processing->status->value }}</div>
                </div>
                <div class="japic-cert-info-tile">
                    <div class="japic-cert-info-label">Certification received</div>
                    <div class="japic-cert-info-value">{{ $processing->received_at?->format('M d, Y h:i A') ?? 'Not recorded' }}</div>
                </div>
                <div class="japic-cert-info-tile">
                    <div class="japic-cert-info-label">Final Certification</div>
                    <div class="japic-cert-info-value">{{ $processing->currentFinalVersion ? 'Available' : 'Not yet available' }}</div>
                </div>
            </div>
            <a class="btn-action-primary" href="{{ route('japic.certifications.workspace', $processing) }}" style="background: #002858; color: #ffffff; border-color: #002858;">
                <i class="mdi mdi-arrow-right mr-1"></i> Open Certification Workspace
            </a>
        </div>
    </section>
</div>
@endsection
