@extends('layouts.skydash-v')
@section('title', 'Municipality Implementation Plan Monitoring')
@section('heading', 'Municipality Implementation Plan Monitoring')

@push('styles')
<style>
    .ga-mon-wrap {
        width: 100%;
        max-width: none;
        margin: 0;
        padding-bottom: 2rem;
    }

    .ga-mon-hero {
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

    .ga-mon-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.22);
        color: #002858;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }

    .ga-mon-back {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        color: #002858;
        font-weight: 700;
        font-size: 0.83rem;
        border-radius: 10px;
        padding: 0.52rem 1rem;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .ga-mon-back:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
        text-decoration: none;
    }

    .ga-mon-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }

    .ga-mon-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1.5px solid #e2e8f0;
        padding: 0.9rem 1.25rem;
    }

    .ga-mon-table tbody td {
        padding: 1rem 1.25rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.87rem;
        color: #1e293b;
    }

    .ga-mon-table tbody tr:hover {
        background: #f8fafc;
    }

    .ga-mon-action {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #eef4fc;
        color: #002858;
        border: 1.5px solid rgba(11, 77, 162, 0.24);
        border-radius: 8px;
        padding: 0.4rem 0.88rem;
        font-size: 0.8rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .ga-mon-action:hover {
        background: #002858;
        border-color: #002858;
        color: #ffffff;
        text-decoration: none;
    }
</style>
@endpush

@section('content')
<div class="ga-mon-wrap">
    <div class="ga-mon-hero">
        <div class="d-flex align-items-center" style="gap: 1rem;">
            <div class="ga-mon-icon">
                <i class="mdi mdi-monitor"></i>
            </div>
            <div>
                <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #d98200;">Read-Only Monitoring</div>
                <h1 class="mb-0 font-weight-bold" style="font-size: 1.35rem; color: #002858;">Municipality Implementation Plan Monitoring</h1>
                <p class="text-muted mb-0" style="font-size: 0.83rem;">Submitted municipality Implementation Plans involving your agency.</p>
            </div>
        </div>
        <a href="{{ route('gov_agency.implan.index') }}" class="ga-mon-back">
            <i class="mdi mdi-arrow-left"></i>
            <span>Back</span>
        </a>
    </div>

    <div class="ga-mon-card">
        <div class="table-responsive">
            <table class="table ga-mon-table mb-0" data-monitoring-table>
                <thead>
                    <tr>
                        <th>Municipality</th>
                        <th>Assigned Implementation Plans</th>
                        <th>Latest Submission</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($municipalities as $municipality)
                        @php
                            $summary = $monitoringSummaries[$municipality->id] ?? null;
                            $implanCount = (int) ($summary?->implan_count ?? 0);
                        @endphp
                        <tr data-monitoring-municipality="{{ $municipality->id }}">
                            <td class="font-weight-bold" style="color: #002858;">
                                <i class="mdi mdi-map-marker-outline mr-1" style="color: #0b4da2;"></i>{{ $municipality->name }}
                            </td>
                            <td data-monitoring-count="{{ $implanCount }}">
                                <span class="badge" style="background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.22); border-radius: 999px; font-weight: 700; font-size: 0.75rem; padding: 0.25rem 0.65rem;">
                                    {{ $implanCount }} Implementation Plan{{ $implanCount === 1 ? '' : 's' }}
                                </span>
                            </td>
                            <td class="text-muted">
                                {{ $summary?->latest_submission_at
                                    ? \Illuminate\Support\Carbon::parse($summary->latest_submission_at)->format('M d, Y')
                                    : '—' }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('gov_agency.implan.municipality', $municipality) }}" class="ga-mon-action">
                                    <span>View Implementation Plans</span>
                                    <i class="mdi mdi-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-5" data-monitoring-empty>
                                <i class="mdi mdi-folder-outline d-block mb-2" style="font-size: 2.2rem; color: #94a3b8;"></i>
                                No municipality Implementation Plans are currently assigned to your agency.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($municipalities->hasPages())
        <div class="mt-3 d-flex justify-content-center">{{ $municipalities->links() }}</div>
    @endif
</div>
@endsection
