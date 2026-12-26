@extends('layouts.skydash-v')
@section('title', 'Former Rebels for Certification')
@section('heading', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/mblrc-dashboard.css') }}">
<style>
    .japic-list-container {
        width: 100%;
        max-width: 1400px;
        margin: 0 auto;
        padding-bottom: 2.5rem;
    }

    .japic-list-hero {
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

    .japic-list-hero-left {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .japic-list-hero-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.22);
        color: #002858;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        flex-shrink: 0;
    }

    .japic-list-eyebrow {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #d98200;
        margin-bottom: 0.15rem;
    }

    .japic-list-title {
        font-size: 1.35rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        letter-spacing: -0.02em;
    }

    .japic-list-sub {
        font-size: 0.84rem;
        color: #475569;
        margin: 0.2rem 0 0;
    }

    .japic-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        color: #002858;
        font-weight: 700;
        font-size: 0.84rem;
        border-radius: 10px;
        padding: 0.55rem 1.05rem;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .japic-back-btn:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
        text-decoration: none;
    }

    .japic-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        overflow: hidden;
        margin-bottom: 1.25rem;
    }

    .japic-card-header {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-bottom: 1px solid #e2e8f0;
        padding: 0.9rem 1.35rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .japic-card-title {
        font-size: 0.94rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .japic-card-title i {
        color: #0b4da2;
        font-size: 1.15rem;
    }

    .japic-count-pill {
        background: #eef4fc;
        color: #002858;
        border: 1px solid rgba(11, 77, 162, 0.22);
        font-weight: 800;
        font-size: 0.78rem;
        border-radius: 999px;
        padding: 0.3rem 0.75rem;
    }

    .japic-btn-primary {
        background: #002858;
        color: #ffffff;
        border: 1.5px solid #002858;
        font-weight: 700;
        border-radius: 10px;
        padding: 0.6rem 1.05rem;
        font-size: 0.85rem;
        transition: all 0.15s ease;
    }

    .japic-btn-primary:hover {
        background: #0b4da2;
        border-color: #0b4da2;
        color: #ffffff;
    }

    .japic-btn-outline {
        background: #ffffff;
        color: #002858;
        border: 1.5px solid #cbd5e1;
        font-weight: 700;
        border-radius: 10px;
        padding: 0.6rem 1rem;
        font-size: 0.85rem;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .japic-btn-outline:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
        text-decoration: none;
    }

    .table-modern thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1.5px solid #e2e8f0;
        padding: 0.85rem 1.15rem;
        white-space: normal;
    }

    .table-modern tbody td {
        padding: 0.95rem 1.15rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.86rem;
        color: #1e293b;
    }

    .table-modern tbody tr:hover {
        background-color: #f8fafc;
    }

    .japic-ref-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-weight: 800;
        font-size: 0.88rem;
        color: #002858;
        letter-spacing: 0.01em;
    }

    .badge-crest-navy { color: #002858; background: #eef4fc; border: 1px solid rgba(11, 77, 162, 0.24); }
    .badge-crest-info { color: #0369a1; background: #f0f9ff; border: 1px solid #bae6fd; }
    .badge-crest-success { color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; }
    .badge-crest-warning { color: #b45309; background: #fffbeb; border: 1px solid #fde68a; }
    .badge-crest-danger { color: #be123c; background: #fff1f2; border: 1px solid #fecdd3; }
    .badge-crest-neutral { color: #475569; background: #f1f5f9; border: 1px solid #e2e8f0; }

    .japic-row-action {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #eef4fc;
        color: #002858;
        font-weight: 700;
        font-size: 0.8rem;
        border-radius: 8px;
        border: 1.5px solid rgba(11, 77, 162, 0.24);
        padding: 0.4rem 0.85rem;
        text-decoration: none;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .japic-row-action:hover {
        background: #002858;
        border-color: #002858;
        color: #ffffff;
        text-decoration: none;
    }
</style>
@endpush

@section('content')
<div class="japic-list-container">
    <div class="japic-list-hero">
        <div class="japic-list-hero-left">
            <div class="japic-list-hero-icon">
                <i class="mdi mdi-certificate"></i>
            </div>
            <div>
                <div class="japic-list-eyebrow">Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification</div>
                <h1 class="japic-list-title">Former Rebels for Certification</h1>
                <p class="japic-list-sub">Completed Custodial Debriefing Report cases queued for intelligence certification.</p>
            </div>
        </div>
        <a href="{{ route('japic.dashboard') }}" class="japic-back-btn">
            <i class="mdi mdi-arrow-left"></i>
            <span>Back to Dashboard</span>
        </a>
    </div>

    <div class="japic-card">
        <div class="japic-card-header">
            <h2 class="japic-card-title">
                <i class="mdi mdi-filter-variant"></i>
                <span>Search &amp; Filter</span>
            </h2>
        </div>
        <div class="p-3">
            <form method="GET" action="{{ route('japic.certifications.index') }}" class="row g-3 align-items-end">
                @foreach (['timing', 'received_from', 'received_to', 'due_from', 'due_to', 'cancelled'] as $name)
                    @if (array_key_exists($name, $filters))
                        <input type="hidden" name="{{ $name }}" value="{{ is_bool($filters[$name]) ? (int) $filters[$name] : $filters[$name] }}">
                    @endif
                @endforeach
                <div class="col-lg-5">
                    <label for="search" class="mblrc-label">Reference Number</label>
                    <div class="input-group">
                        <span class="input-group-text" style="background: #f8fafc; border-color: #cbd5e1; border-top-left-radius: 10px; border-bottom-left-radius: 10px; color: #64748b;">
                            <i class="mdi mdi-magnify"></i>
                        </span>
                        <input id="search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" placeholder="Search by reference number..." class="form-control mblrc-input" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                    </div>
                </div>
                <div class="col-lg-3">
                    <label for="status" class="mblrc-label">Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Status</label>
                    <select id="status" name="status" class="form-select mblrc-select">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-lg-2">
                    <label for="certification-year" class="mblrc-label">Year</label>
                    <select id="certification-year" name="year" class="form-select mblrc-select" title="Certification intake year">
                        <option value="">All Years</option>
                        @if ($year !== null && ! in_array($year, $years, true))
                            <option value="{{ $year }}" selected hidden>{{ $year }}</option>
                        @endif
                        @foreach ($years as $availableYear)
                            <option value="{{ $availableYear }}" @selected($year === $availableYear)>{{ $availableYear }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 d-flex gap-2 flex-wrap">
                    <button class="btn japic-btn-primary flex-grow-1" type="submit">
                        <i class="mdi mdi-filter-variant mr-1"></i> Filter
                    </button>
                    <a class="japic-btn-outline d-inline-flex align-items-center justify-content-center" href="{{ route('japic.certifications.index') }}" title="Reset filters">
                        Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="japic-card">
        <div class="japic-card-header">
            <h2 class="japic-card-title">
                <i class="mdi mdi-file-document-box-multiple-outline"></i>
                <span>Certification Caseload</span>
            </h2>
            <span class="japic-count-pill">
                {{ $records->total() }} {{ $records->total() === 1 ? 'Case' : 'Cases' }}
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Category</th>
                        <th>Surfacing</th>
                        <th>Area</th>
                        <th>Overall Former Rebel status</th>
                        <th>Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee certification status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($records as $processing)
                    @php
                        $fr = $processing->surfacedFormerRebel;
                        $statusBadgeClass = match ($processing->status->value) {
                            'Completed' => 'badge-crest-success',
                            'For Signing', 'Awaiting Final Upload' => 'badge-crest-warning',
                            'Drafting' => 'badge-crest-info',
                            default => 'badge-crest-navy',
                        };
                    @endphp
                    <tr>
                        <td>
                            <span class="japic-ref-badge">
                                <i class="mdi mdi-shield-account-outline" style="color: #0b4da2; font-size: 1rem;"></i>
                                {{ $fr->reference_number }}
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-crest-neutral" style="font-weight: 700; font-size: 0.74rem; border-radius: 6px; padding: 0.3rem 0.6rem;">
                                {{ $fr->category->value }}
                            </span>
                        </td>
                        <td>
                            <span class="text-muted"><i class="mdi mdi-calendar mr-1"></i>{{ $fr->surfaced_at->format('M d, Y') }}</span>
                        </td>
                        <td>
                            <span class="font-weight-bold" style="color: #1e293b;">{{ $fr->barangay?->name ? $fr->barangay->name.', ' : '' }}{{ $fr->municipality->name }}</span>
                        </td>
                        <td>
                            @php
                                $caseStatus = $fr->overall_case_status;
                                $caseStatusLabel = \App\Models\Ib39SurfacedFormerRebel::caseStatusLabel($caseStatus);
                            @endphp
                            <span class="badge badge-crest-navy" style="font-weight: 700; font-size: 0.74rem; border-radius: 6px; padding: 0.3rem 0.6rem;">
                                <span aria-hidden="true" title="{{ $caseStatusLabel }}">{{ $caseStatus }}</span>
                                <span class="sr-only">{{ $caseStatusLabel }}</span>
                            </span>
                        </td>
                        <td>
                            @if($processing->delayed)
                                <span class="badge badge-crest-danger" role="status" aria-label="Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee certification status: Delayed" style="font-weight: 800; font-size: 0.74rem; border-radius: 6px; padding: 0.3rem 0.65rem;">
                                    <i class="mdi mdi-alert-circle-outline mr-1"></i> Delayed
                                </span>
                            @else
                                <span class="badge {{ $statusBadgeClass }}" style="font-weight: 700; font-size: 0.74rem; border-radius: 6px; padding: 0.3rem 0.65rem;">
                                    {{ $processing->status->value }}
                                </span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a class="japic-row-action" href="{{ route('japic.certifications.show', $processing) }}">
                                <span>View Profile</span>
                                <i class="mdi mdi-arrow-right"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="mdi mdi-folder-outline d-block mb-2" style="font-size: 2.35rem; color: #94a3b8;"></i>
                            <span class="font-weight-bold">No certification tasks match the approved filters.</span>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())
            <div class="border-top p-3 d-flex justify-content-center">
                {{ $records->onEachSide(1)->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
