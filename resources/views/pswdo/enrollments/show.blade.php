@extends('layouts.skydash-v')
@section('title', 'Provincial Social Welfare and Development Office Enrollment Profile')
@section('heading', 'Provincial Social Welfare and Development Office Enrollment')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
@endpush

@section('content')
@php($fr = $enrollment->surfacedFormerRebel)
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield fr-profile-container">
    <div class="module-nav-top">
        <a href="{{ route('pswdo.enrollments.index') }}" class="module-back-link">
            <i class="mdi mdi-arrow-left"></i>
            <span>Back to Former Rebels for Enrollment</span>
        </a>
        <ul class="module-breadcrumb">
            <li><a href="{{ route('pswdo.dashboard') }}">Provincial Social Welfare and Development Office</a></li>
            <li class="separator"><i class="mdi mdi-chevron-right"></i></li>
            <li><a href="{{ route('pswdo.enrollments.index') }}">Former Rebels for Enrollment</a></li>
            <li class="separator"><i class="mdi mdi-chevron-right"></i></li>
            <li class="active">{{ $fr->reference_number }}</li>
        </ul>
    </div>

    <x-surfaced-fr-progress-timeline :phases="$progressTimeline" />
    <x-surfaced-fr-profile :record="$fr" :progress-timeline="$progressTimeline" information-heading="Former Rebel Profile Information" />
    <x-surfaced-fr-documents-records :summaries="$documentSummaries" :links="$documentLinks" />

    <section class="sa-card mt-3">
        <div class="pswdo-card-header-clean">
            <h2>
                <i class="mdi mdi-file-document-box-outline"></i>
                <span>Provincial Social Welfare and Development Office Enrollment Workspace</span>
            </h2>
            <span class="sa-status-pill {{ $enrollment->isCompleted() ? 'approved' : 'submitted' }}">
                <span class="sa-status-dot"></span>
                <span>{{ $enrollment->isCompleted() ? 'Completed' : 'Pending' }}</span>
            </span>
        </div>
        <div class="sa-card-body">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 1rem;">
                <div>
                    <h4 class="h6 fw-bold mb-1" style="color: #0f172a;">Document Intake &amp; Verification</h4>
                    <p class="text-muted mb-0" style="font-size: 0.85rem;">Upload controls and document management are kept in the dedicated workspace.</p>
                </div>
                <a class="sa-header-btn-primary" href="{{ route('pswdo.enrollments.workspace', $enrollment) }}">
                    <i class="mdi mdi-cloud-upload-outline"></i>
                    <span>Open Enrollment Workspace</span>
                </a>
            </div>
        </div>
    </section>
</div>
@endsection
