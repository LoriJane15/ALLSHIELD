@extends('layouts.skydash-v')
@section('title', 'Former Rebels for Enrollment')
@section('heading', 'Provincial Social Welfare and Development Office Enrollment')

@push('styles')
<style>
    .pswdo-list-wrap {
        width: 100%;
        max-width: none;
        margin: 0;
        padding-bottom: 2rem;
    }

    .pswdo-list-hero {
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

    .pswdo-list-hero-left {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .pswdo-list-hero-icon {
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

    .pswdo-list-eyebrow {
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #d98200;
        margin-bottom: 0.15rem;
    }

    .pswdo-list-title {
        font-size: 1.35rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        letter-spacing: -0.02em;
    }

    .pswdo-list-sub {
        font-size: 0.84rem;
        color: #475569;
        margin: 0.2rem 0 0;
    }

    .pswdo-list-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.22);
        color: #002858;
        border-radius: 10px;
        padding: 0.5rem 0.9rem;
        font-size: 0.82rem;
        font-weight: 700;
    }

    .pswdo-back-btn {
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

    .pswdo-back-btn:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
        text-decoration: none;
    }

    .pswdo-table-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }

    .pswdo-table-modern thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1.5px solid #e2e8f0;
        padding: 0.9rem 1.2rem;
        white-space: normal;
    }

    .pswdo-table-modern tbody td {
        padding: 1rem 1.2rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.86rem;
        color: #1e293b;
    }

    .pswdo-table-modern tbody tr:hover {
        background: #f8fafc;
    }

    .pswdo-ref-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 800;
        font-size: 0.9rem;
        color: #002858;
    }

    .pswdo-ref-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.2);
        color: #0b4da2;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .pswdo-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
        border-radius: 999px;
        padding: 0.26rem 0.7rem;
        font-size: 0.74rem;
        font-weight: 800;
    }

    .pswdo-status-pill.is-done {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }

    .pswdo-status-pill.is-pending {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }

    .pswdo-row-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #eef4fc;
        color: #002858;
        border: 1.5px solid rgba(11, 77, 162, 0.24);
        border-radius: 8px;
        padding: 0.42rem 0.88rem;
        font-size: 0.8rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .pswdo-row-btn:hover {
        background: #002858;
        border-color: #002858;
        color: #ffffff;
        text-decoration: none;
    }
</style>
@endpush

@section('content')
<div class="pswdo-list-wrap">
    <div class="pswdo-list-hero">
        <div class="pswdo-list-hero-left">
            <div class="pswdo-list-hero-icon">
                <i class="mdi mdi-clipboard-text-outline"></i>
            </div>
            <div>
                <div class="pswdo-list-eyebrow">Provincial Social Welfare and Development Office Enrollment</div>
                <h1 class="pswdo-list-title">Former Rebels for Enrollment</h1>
                <p class="pswdo-list-sub">Eligible surfaced Former Rebels with completed Custodial Debriefing Report and Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee certification.</p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="pswdo-list-chip">
                <i class="mdi mdi-account-multiple-check"></i>
                <strong>{{ $enrollments->total() }}</strong>
                <span>Total Eligible</span>
            </span>
            <a href="{{ route('pswdo.dashboard') }}" class="pswdo-back-btn">
                <i class="mdi mdi-arrow-left"></i>
                <span>Dashboard</span>
            </a>
        </div>
    </div>

    <section class="pswdo-table-card">
        <form method="GET" action="{{ route('pswdo.enrollments.index') }}" class="d-flex flex-wrap align-items-end gap-2 p-3">
            @if (in_array($status, ['pending', 'completed'], true))
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div>
                <label for="enrollment-year" class="mb-1">Year</label>
                <select id="enrollment-year" name="year" class="form-select" title="Recorded enrollment intake year">
                    <option value="">All Years</option>
                    @if ($year !== null && ! in_array($year, $years, true))
                        <option value="{{ $year }}" selected hidden>{{ $year }}</option>
                    @endif
                    @foreach ($years as $availableYear)
                        <option value="{{ $availableYear }}" @selected($year === $availableYear)>{{ $availableYear }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="{{ route('pswdo.enrollments.index') }}" class="btn btn-light border">Reset Filters</a>
        </form>
        <div class="table-responsive">
            <table class="table pswdo-table-modern mb-0">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Category</th>
                        <th>Area Location</th>
                        <th>Documents Status</th>
                        <th>Enrollment</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($enrollments as $enrollment)
                    @php
                        $fr = $enrollment->surfacedFormerRebel;
                        $doneCount = $enrollment->completedDocumentCount();
                    @endphp
                    <tr>
                        <td>
                            <span class="pswdo-ref-badge">
                                <span class="pswdo-ref-icon"><i class="mdi mdi-shield-account-outline"></i></span>
                                <span>{{ $fr->reference_number }}</span>
                            </span>
                        </td>
                        <td>
                            <span class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; font-weight: 700; font-size: 0.74rem; border-radius: 6px; padding: 0.3rem 0.6rem;">
                                {{ $fr->category->value }}
                            </span>
                        </td>
                        <td class="text-muted">
                            <i class="mdi mdi-map-marker-outline mr-1" style="color: #0b4da2;"></i>
                            {{ $fr->barangay?->name ? $fr->barangay->name.', ' : '' }}{{ $fr->municipality->name }}
                        </td>
                        <td>
                            <div class="d-flex align-items-center" style="gap: 0.55rem;">
                                <div style="width: 96px; height: 7px; background: #e2e8f0; border-radius: 9999px; overflow: hidden;">
                                    <div style="width: {{ ($doneCount / 4) * 100 }}%; height: 100%; background: {{ $doneCount === 4 ? '#059669' : 'linear-gradient(90deg, #002858, #0b4da2)' }}; border-radius: 9999px;"></div>
                                </div>
                                <span class="small font-weight-bold text-muted">
                                    {{ $doneCount }} / 4 completed
                                </span>
                            </div>
                        </td>
                        <td>
                            @if($enrollment->isCompleted())
                                <span class="pswdo-status-pill is-done">
                                    <i class="mdi mdi-check-circle-outline"></i>
                                    <span>Completed</span>
                                </span>
                            @else
                                <span class="pswdo-status-pill is-pending">
                                    <i class="mdi mdi-clock-outline"></i>
                                    <span>Pending</span>
                                </span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a class="pswdo-row-btn" href="{{ route('pswdo.enrollments.show', $enrollment) }}">
                                <span>View Profile</span>
                                <i class="mdi mdi-arrow-right"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="mdi mdi-folder-outline d-block mb-2" style="font-size: 2.35rem; color: #94a3b8;"></i>
                            @if ($year !== null || in_array($status, ['pending', 'completed'], true))
                                <div class="font-weight-bold mb-1" style="color: #002858;">No records found matching the selected filters.</div>
                            @else
                                <div class="font-weight-bold mb-1" style="color: #002858;">No Eligible Surfaced Former Rebels</div>
                                <p class="mb-0 small">No eligible surfaced Former Rebels are available for enrollment.</p>
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($enrollments->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $enrollments->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
