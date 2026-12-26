@extends('layouts.skydash-v')
@section('title', 'Retooled Community Support Program Barangays')
@section('heading', 'Retooled Community Support Program Barangay Monitoring')

@php
    $statusStyle = fn ($s) => match ($s) {
        'Completed' => 'background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;',
        'Ongoing' => 'background:#fffbeb;color:#b45309;border:1px solid #fde68a;',
        default => 'background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;',
    };
@endphp

@push('styles')
<style>
    .afp-rcsp-wrap {
        width: 100%;
        max-width: none;
        margin: 0;
        padding-bottom: 2.25rem;
    }

    .afp-rcsp-hero {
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

    .afp-rcsp-icon {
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

    .afp-btn-outline {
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

    .afp-btn-outline:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
        text-decoration: none;
    }

    .afp-rcsp-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }

    .afp-filter-bar {
        padding: 1rem 1.35rem;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
    }

    .afp-select {
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.48rem 2rem 0.48rem 0.85rem;
        font-size: 0.84rem;
        font-weight: 600;
        color: #0f172a;
        background-color: #ffffff;
    }

    .afp-select:focus {
        border-color: #0b4da2;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.12);
    }

    .afp-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1.5px solid #e2e8f0;
        padding: 0.9rem 1.2rem;
        white-space: nowrap;
    }

    .afp-table tbody td {
        padding: 0.95rem 1.2rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.86rem;
        color: #1e293b;
    }

    .afp-table tbody tr:hover {
        background: #f8fafc;
    }

    .afp-row-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #eef4fc;
        color: #002858;
        border: 1.5px solid rgba(11, 77, 162, 0.24);
        border-radius: 8px;
        padding: 0.38rem 0.85rem;
        font-size: 0.79rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .afp-row-btn:hover {
        background: #002858;
        border-color: #002858;
        color: #ffffff;
        text-decoration: none;
    }
</style>
@endpush

@section('content')
<div class="afp-rcsp-wrap">
    <div class="afp-rcsp-hero">
        <div class="d-flex align-items-center" style="gap: 1rem;">
            <div class="afp-rcsp-icon">
                <i class="mdi mdi-clipboard-check-outline"></i>
            </div>
            <div>
                <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #d98200;">Armed Forces of the Philippines &middot; Read-Only Monitoring</div>
                <h1 class="mb-0 font-weight-bold" style="font-size: 1.35rem; color: #002858;">Retooled Community Support Program Barangay Monitoring</h1>
                <p class="text-muted mb-0" style="font-size: 0.83rem;">Retooled Community Support Program evaluation status, phase progress, and timelines across all municipalities and cities.</p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge" style="background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.22); border-radius: 10px; font-weight: 800; font-size: 0.8rem; padding: 0.5rem 0.85rem;">
                {{ $barangays->total() }} {{ $barangays->total() === 1 ? 'Barangay' : 'Barangays' }}
            </span>
            <a href="{{ route('afp.dashboard') }}" class="afp-btn-outline">
                <i class="mdi mdi-arrow-left"></i>
                <span>Back to Dashboard</span>
            </a>
        </div>
    </div>

    <section class="afp-rcsp-card">
        <form method="GET" class="afp-filter-bar">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select name="municipality_id" class="form-select afp-select" style="width: 13.5rem;" onchange="this.form.submit()" aria-label="Filter by municipality">
                    <option value="">All municipalities</option>
                    @foreach ($municipalities as $m)
                        <option value="{{ $m->id }}" @selected(request('municipality_id') == $m->id)>{{ $m->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select afp-select" style="width: 11rem;" onchange="this.form.submit()" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    @foreach (['Pending', 'Ongoing', 'Completed'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                @if (request('municipality_id') || request('status'))
                    <a href="{{ route('afp.rcsp.index') }}" class="afp-btn-outline" style="padding: 0.44rem 0.85rem;">
                        Clear
                    </a>
                @endif
            </div>
            <span class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; border-radius: 999px; font-weight: 700; font-size: 0.74rem; padding: 0.3rem 0.75rem;">
                <i class="mdi mdi-eye-outline mr-1"></i> Read-only monitoring view
            </span>
        </form>

        <div class="table-responsive">
            <table class="table afp-table mb-0">
                <thead>
                    <tr>
                        <th>Province</th>
                        <th>Municipality/City</th>
                        <th>Barangay</th>
                        <th>Status</th>
                        <th style="width: 16rem;">Progress</th>
                        <th>Uploaded</th>
                        <th class="text-end">Timeline</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($barangays as $b)
                        <tr>
                            <td class="text-muted">Davao del Sur</td>
                            <td class="font-weight-bold" style="color: #0f172a;">{{ $b->municipality?->name }}</td>
                            <td class="font-weight-bold" style="color: #002858;">{{ $b->barangay?->name ?? 'Barangay #'.$b->barangay_id }}</td>
                            <td>
                                <span class="badge" style="border-radius: 999px; font-size: 0.73rem; font-weight: 800; padding: 0.28rem 0.7rem; {{ $statusStyle($b->status) }}">
                                    {{ $b->status }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center" style="gap: 0.6rem;">
                                    <div class="progress flex-grow-1" style="height: 7px; background: #e2e8f0; border-radius: 999px;">
                                        <div class="progress-bar" style="width: {{ $b->progress }}%; background: {{ $b->status === 'Completed' ? '#059669' : 'linear-gradient(90deg, #002858, #0b4da2)' }}; border-radius: 999px;"></div>
                                    </div>
                                    <span class="text-muted small font-weight-bold text-nowrap">Phase {{ $b->current_phase }}/5</span>
                                </div>
                            </td>
                            <td class="text-muted">{{ $b->created_at?->format('M d, Y') ?? '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('afp.rcsp.timeline.show', $b) }}" class="afp-row-btn">
                                    <span>View timeline</span>
                                    <i class="mdi mdi-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="mdi mdi-folder-outline d-block mb-2" style="font-size: 2.2rem; color: #94a3b8;"></i>
                                <span class="font-weight-bold">No Retooled Community Support Program barangays.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($barangays->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $barangays->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
