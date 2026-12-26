@extends('layouts.skydash-v')
@section('title', 'Implementation Plan List')
@section('heading', 'Implementation Plans')

@php
    $agencyLogo = $agency?->profile
        ? asset('assets/logoAgency/'.$agency->profile)
        : (auth()->user()->logo ? asset('assets/'.auth()->user()->logo) : asset('assets/img/kc-logo.svg'));
    $statusBadge = fn ($s) => match ($s) {
        'submitted', 'for verification' => 'background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd;',
        'ongoing' => 'background:#eef4fc;color:#002858;border:1px solid rgba(11,77,162,0.24);',
        'not yet started' => 'background:#fff1f2;color:#be123c;border:1px solid #fecdd3;',
        default => 'background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;',
    };
@endphp

@push('styles')
<style>
    .ga-implan-wrap {
        width: 100%;
        max-width: none;
        margin: 0;
        padding-bottom: 2rem;
    }

    .ga-hero {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 55%, #fff8eb 100%);
        border: 1.5px solid #cbd5e1;
        border-left: 4px solid #002858;
        border-radius: 16px;
        padding: 1.35rem 1.65rem;
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        box-shadow: 0 2px 10px rgba(0, 40, 88, 0.05);
    }

    .ga-hero-left {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .ga-hero-icon {
        width: 48px;
        height: 48px;
        border-radius: 13px;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.22);
        color: #002858;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        flex-shrink: 0;
    }

    .ga-eyebrow {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #d98200;
        margin-bottom: 0.15rem;
    }

    .ga-title {
        font-size: 1.35rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        letter-spacing: -0.02em;
    }

    .ga-sub {
        font-size: 0.84rem;
        color: #475569;
        margin: 0.2rem 0 0;
    }

    .ga-date-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.5rem 0.9rem;
        font-size: 0.82rem;
        font-weight: 700;
        color: #475569;
    }

    .ga-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        margin-bottom: 1.25rem;
    }

    .ga-card-header {
        padding: 1rem 1.35rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .ga-card-title {
        font-size: 0.95rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .ga-card-title i {
        color: #0b4da2;
        font-size: 1.15rem;
    }

    .ga-monitoring-banner {
        padding: 1.15rem 1.4rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .ga-btn-navy {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #002858;
        color: #ffffff;
        border: 1.5px solid #002858;
        border-radius: 10px;
        padding: 0.52rem 1.05rem;
        font-size: 0.83rem;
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

    .ga-btn-soft {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background: #eef4fc;
        color: #002858;
        border: 1.5px solid rgba(11, 77, 162, 0.24);
        border-radius: 9px;
        padding: 0.42rem 0.9rem;
        font-size: 0.8rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .ga-btn-soft:hover {
        background: #002858;
        border-color: #002858;
        color: #ffffff;
        text-decoration: none;
    }

    .implementation-list {
        display: flex;
        flex-direction: column;
    }

    .implementation-item {
        padding: 1rem 1.35rem;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.15s ease;
    }

    .implementation-item:last-child {
        border-bottom: none;
    }

    .implementation-item:hover {
        background: #f8fafc;
    }

    .item-content {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .agency-info {
        flex: 1;
        min-width: 0;
        display: flex;
        align-items: center;
        gap: 0.85rem;
    }

    .agency-icon {
        width: 42px;
        height: 42px;
        min-width: 42px;
        border-radius: 10px;
        object-fit: contain;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        padding: 4px;
    }

    .program-details h4 {
        margin: 0 0 0.2rem;
        font-size: 0.93rem;
        font-weight: 800;
        color: #0f172a;
    }

    .program-details .subtitle {
        margin: 0;
        color: #64748b;
        font-size: 0.79rem;
    }

    .action-buttons {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .badge-crest-accepted {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        padding: 0.28rem 0.7rem;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 800;
    }

    .ga-modal-bar {
        background: linear-gradient(90deg, #002858, #0b4da2);
        height: 6px;
        width: 100%;
    }

    .no-data {
        text-align: center;
        padding: 2.75rem 1.5rem;
        color: #64748b;
        font-size: 0.88rem;
    }
</style>
@endpush

@section('content')
<div class="ga-implan-wrap">
    <div class="ga-hero">
        <div class="ga-hero-left">
            <div class="ga-hero-icon">
                <i class="mdi mdi-file-document-box-multiple-outline"></i>
            </div>
            <div>
                <div class="ga-eyebrow">Government Agency &middot; {{ $agency?->name }}</div>
                <h1 class="ga-title">Implementation Plan</h1>
                <p class="ga-sub">View and manage assigned implementation plans — accept, reject, and track their status.</p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="ga-date-chip">
                <i class="mdi mdi-calendar" style="color: #0b4da2;"></i>
                <span>{{ now()->format('d F Y') }}</span>
            </span>
        </div>
    </div>

    {{-- Municipality Monitoring Entry --}}
    <div class="ga-card" data-municipality-monitoring-entry>
        <div class="ga-monitoring-banner">
            <div class="d-flex align-items-center" style="gap: 0.9rem;">
                <div class="ga-hero-icon" style="width: 42px; height: 42px; font-size: 1.25rem;">
                    <i class="mdi mdi-monitor"></i>
                </div>
                <div>
                    <h4 class="font-weight-bold mb-1" style="font-size: 0.96rem; color: #002858;">Municipality Implementation Plan Monitoring</h4>
                    <p class="mb-0 text-muted" style="font-size: 0.82rem;">View submitted municipality Implementation Plans involving your agency.</p>
                </div>
            </div>
            <a href="{{ route('gov_agency.implan.monitoring') }}" class="ga-btn-soft" data-open-monitoring>
                <i class="mdi mdi-monitor"></i>
                <span>Open Monitoring</span>
            </a>
        </div>
    </div>

    {{-- Accepted IMPLANs Card --}}
    <section class="ga-card">
        <div class="ga-card-header">
            <h2 class="ga-card-title">
                <i class="mdi mdi-check-decagram"></i>
                <span>Accepted Implementation Plans</span>
            </h2>
            <button type="button" class="ga-btn-navy" data-bs-toggle="modal" data-bs-target="#implementationModal">
                <i class="mdi mdi-plus"></i>
                <span>Request Implementation</span>
                @if ($grouped['pending']->count())
                    <span class="badge" style="background: #d98200; color: #ffffff; border-radius: 999px; font-size: 0.72rem; font-weight: 800; padding: 0.15rem 0.5rem;">
                        {{ $grouped['pending']->count() }}
                    </span>
                @endif
            </button>
        </div>

        <div class="implementation-list">
            @forelse ($grouped['accepted'] as $row)
                <div class="implementation-item">
                    <div class="item-content">
                        <div class="agency-info">
                            <img src="{{ $agencyLogo }}" class="agency-icon" alt="{{ $agency?->name }}"
                                 onerror="this.onerror=null;this.src='{{ asset('assets/img/kc-logo.svg') }}'">
                            <div class="program-details">
                                <h4>{{ $row->issues ?: 'No issue specified' }}</h4>
                                <p class="subtitle">
                                    <i class="mdi mdi-calendar-clock mr-1"></i>{{ $row->uploaded_at?->format('M d, Y') ?? 'Date not available' }}
                                </p>
                            </div>
                        </div>
                        <div class="action-buttons">
                            <span class="badge-crest-accepted">Accepted</span>
                            <a href="{{ route('gov_agency.implan.show', $row) }}" class="ga-btn-soft">
                                <i class="mdi mdi-eye-outline"></i>
                                <span>View</span>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="no-data">
                    <i class="mdi mdi-folder-outline d-block mb-2" style="font-size: 2.2rem; color: #94a3b8;"></i>
                    No accepted implementations available.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Request Implementation modal (pending plans) --}}
    <div class="modal fade" id="implementationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: 1.5px solid #cbd5e1;">
                <div class="ga-modal-bar"></div>
                <div class="modal-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h3 class="mb-1 font-weight-bold" style="color: #002858; font-size: 1.2rem;">New List of Implan</h3>
                            <p class="text-muted small mb-0">Review assigned Implementation Plans awaiting your agency response.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="implementation-list" style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                        @forelse ($grouped['pending'] as $row)
                            <div class="implementation-item">
                                <div class="item-content">
                                    <div class="agency-info">
                                        <img src="{{ $agencyLogo }}" class="agency-icon" alt="{{ $agency?->name }}"
                                             onerror="this.onerror=null;this.src='{{ asset('assets/img/kc-logo.svg') }}'">
                                        <div class="program-details">
                                            <h4>{{ $row->issues ?: 'No program specified' }}</h4>
                                            <p class="subtitle">{{ $row->uploaded_at?->format('M d, Y') ?? 'Date not available' }}</p>
                                        </div>
                                        <span class="badge" style="border-radius: 999px; font-size: 0.72rem; font-weight: 700; padding: 0.25rem 0.65rem; {{ $statusBadge($row->status) }}">
                                            {{ $row->status }}
                                        </span>
                                    </div>
                                    <div class="action-buttons">
                                        <a href="{{ route('gov_agency.implan.show', $row) }}" class="ga-btn-soft">Details</a>
                                        <form method="POST" action="{{ route('gov_agency.implan.respond', $row) }}" class="m-0">
                                            @csrf
                                            <input type="hidden" name="response_status" value="accepted">
                                            <button type="submit" class="btn btn-sm" style="background: #059669; color: #fff; font-weight: 700; border-radius: 8px; padding: 0.42rem 0.85rem;">Accept</button>
                                        </form>
                                        <button type="button" class="btn btn-sm"
                                                style="background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; font-weight: 700; border-radius: 8px; padding: 0.42rem 0.85rem;"
                                                data-bs-toggle="modal" data-bs-target="#rejectModal"
                                                data-reject-action="{{ route('gov_agency.implan.respond', $row) }}">
                                            Reject
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="no-data">No pending implementations available.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Reject modal --}}
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: 1.5px solid #cbd5e1;">
                <div class="ga-modal-bar"></div>
                <div class="modal-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h3 class="mb-1 font-weight-bold" style="color: #002858; font-size: 1.15rem;">Reject Implementation Plan</h3>
                            <p class="text-muted small mb-0">Please provide a reason for rejection.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" data-reject-form>
                        @csrf
                        <input type="hidden" name="response_status" value="rejected">
                        <div class="mb-3">
                            <label class="form-label font-weight-bold small" style="color: #334155;">Reason for Rejection</label>
                            <textarea name="rejection_reason" rows="4" required class="form-control" style="min-height: 100px; border-radius: 10px; border: 1.5px solid #cbd5e1;"></textarea>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" data-bs-dismiss="modal" class="btn btn-light" style="border: 1.5px solid #cbd5e1; border-radius: 9px; font-weight: 700;">Cancel</button>
                            <button class="btn btn-danger" style="border-radius: 9px; font-weight: 700;">Submit Rejection</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-reject-action]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelector('[data-reject-form]').action = btn.dataset.rejectAction;
        });
    });
</script>
@endpush
