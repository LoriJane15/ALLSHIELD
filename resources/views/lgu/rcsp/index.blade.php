@extends('layouts.skydash-v')
@section('title', 'RCSP Evaluation')
@section('heading', 'DILG — LGU')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/lgu-rcsp.css') }}">
@endpush

@php
    $municipalName = auth()->user()->municipality?->name ?? 'Municipality';
    $progressPct = fn ($rb) => round(($rb->current_phase / 5) * 100);
    $statusText = function ($rb) {
        $p = round(($rb->current_phase / 5) * 100);
        return $p === 0 ? 'Not Started' : ($p === 100 ? 'Completed' : 'Phase '.$rb->current_phase.' · Ongoing');
    };
    $statusClass = function ($rb) {
        $p = round(($rb->current_phase / 5) * 100);
        return $p === 0 ? 'not-started' : ($p === 100 ? 'completed' : 'ongoing');
    };
@endphp

@section('content')
<div class="lgu-rcsp-wrapper">
    @if ($rcspBarangays->contains(fn ($record) => $record->catalog_key === 'rcsp-demo-v1'))
        @include('rcsp._demo_notice')
    @endif

    {{-- Page Header --}}
    <div class="lgu-rcsp-header">
        <div class="lgu-rcsp-header-left">
            <div class="lgu-rcsp-header-icon">
                <i class="mdi mdi-clipboard-check-outline"></i>
            </div>
            <div>
                <h1 class="lgu-rcsp-title">RCSP Evaluation — <span class="city-name">{{ $municipalName }}</span></h1>
                <p class="lgu-rcsp-subtitle">Add and manage RCSP evaluation data, track verification milestones, and review barangay documentation.</p>
            </div>
        </div>
        <div>
            <button type="button" class="btn-rcsp-register" data-bs-toggle="modal" data-bs-target="#addRcspModal">
                <i class="mdi mdi-plus-circle-outline" style="font-size: 1.15rem;"></i>
                <span>Register RCSP Barangay</span>
            </button>
        </div>
    </div>

    {{-- Main Evaluation Table Card --}}
    <div class="lgu-rcsp-card">
        <div class="lgu-rcsp-card-header">
            <h5 class="lgu-rcsp-card-title">
                <i class="mdi mdi-format-list-bulleted text-primary"></i>
                <span>Enrolled RCSP Priority Barangays</span>
            </h5>
            <form method="GET" action="{{ route('lgu.rcsp.index') }}" class="m-0">
                <div class="lgu-search-wrapper">
                    <i class="mdi mdi-magnify lgu-search-icon"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search barangay..." class="lgu-search-input">
                </div>
            </form>
        </div>

        <div class="p-0">
            <div class="table-responsive">
                <table class="lgu-rcsp-table">
                    <thead>
                        <tr>
                            <th>Province</th>
                            <th>Municipality / City</th>
                            <th>Barangay Name</th>
                            <th style="min-width: 200px;">Implementation Progress</th>
                            <th>Enrollment Date</th>
                            <th class="text-center" style="width: 70px;">Action</th>
                            <th class="text-end" style="width: 130px;">Manage</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rcspBarangays as $rb)
                            @php
                                $sClass = $statusClass($rb);
                                $pct = $progressPct($rb);
                            @endphp
                            <tr>
                                <td>
                                    <span class="text-muted small">{{ config('shield.jurisdiction.province') }}</span>
                                </td>
                                <td>
                                    <span class="font-weight-bold text-dark">{{ $rb->municipality?->name ?? $municipalName }}</span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="lgu-rcsp-header-icon" style="width: 34px; height: 34px; font-size: 1.05rem; border-radius: 9px;">
                                            <i class="mdi mdi-home-map-marker"></i>
                                        </div>
                                        <strong class="text-dark" style="font-size: 0.9rem;">{{ $rb->barangay?->name ?? 'Barangay #'.$rb->barangay_id }}</strong>
                                    </div>
                                </td>
                                <td>
                                    <div class="lgu-progress-box">
                                        <div class="lgu-progress-meta">
                                            <span class="lgu-progress-status-badge status-{{ $sClass }}">
                                                <i class="mdi {{ $pct === 100 ? 'mdi-check-decagram' : ($pct === 0 ? 'mdi-alert-circle' : 'mdi-progress-clock') }}"></i>
                                                {{ $statusText($rb) }}
                                            </span>
                                            <strong class="text-dark">{{ $pct }}%</strong>
                                        </div>
                                        <div class="lgu-progress-track">
                                            <div class="lgu-progress-fill fill-{{ $sClass }}" style="width: {{ $pct }}%;"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-muted small">{{ $rb->created_at?->format('M d, Y') ?? '—' }}</span>
                                </td>
                                <td class="text-center">
                                    <form method="POST" action="{{ route('lgu.rcsp.destroy', $rb) }}"
                                          data-confirm="Delete this RCSP barangay record? All associated submissions will be archived."
                                          data-confirm-title="Confirm Deletion"
                                          data-confirm-action="Delete Record"
                                          class="d-inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-rcsp-delete" title="Delete record">
                                            <i class="mdi mdi-trash-can-outline"></i>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('lgu.monitoring.show', $rb) }}" class="btn-rcsp-view">
                                        <span>View Form</span>
                                        <i class="mdi mdi-chevron-right"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="mdi mdi-folder-open-outline d-block text-muted mb-2" style="font-size: 2.25rem;"></i>
                                    <p class="mb-1 font-weight-bold text-dark">No RCSP Barangays Enrolled</p>
                                    <small class="text-muted">Click "Register RCSP Barangay" above to enroll a priority barangay for monitoring.</small>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($rcspBarangays->hasPages())
                <div class="p-3 border-top d-flex justify-content-end">
                    {{ $rcspBarangays->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modern Register RCSP Barangay Modal --}}
    <div class="modal fade" id="addRcspModal" tabindex="-1" aria-labelledby="addRcspModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content rcsp-modal-content">
                <div class="modal-header rcsp-modal-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rcsp-modal-icon-badge">
                            <i class="ti-plus"></i>
                        </div>
                        <div>
                            <h5 class="modal-title rcsp-modal-title" id="addRcspModalLabel">Register RCSP Barangay</h5>
                            <p class="modal-subtitle rcsp-modal-subtitle">Enroll an identified barangay into the RCSP monitoring framework.</p>
                        </div>
                    </div>
                    <button type="button" class="rcsp-modal-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <i class="ti-close"></i>
                    </button>
                </div>
                <div class="modal-body rcsp-modal-body">
                    <form method="POST" action="{{ route('lgu.rcsp.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="rcsp-form-label">Province Jurisdiction</label>
                            <input type="text" value="{{ config('shield.jurisdiction.province') }}" readonly class="form-control rcsp-form-control-readonly">
                        </div>
                        <div class="mb-3">
                            <label class="rcsp-form-label">Municipality / City</label>
                            <input type="text" value="{{ $municipalName }}" readonly class="form-control rcsp-form-control-readonly">
                        </div>
                        <div class="mb-4">
                            <label class="rcsp-form-label">Select Barangay <span class="text-danger">*</span></label>
                            <select name="barangay_id" required class="rcsp-form-select">
                                <option value="">— Select from available barangays —</option>
                                @foreach ($available as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                                @endforeach
                            </select>
                            @error('barangay_id')
                                <p class="mt-1 text-danger small mb-0">{{ $message }}</p>
                            @enderror
                            @if ($available->isEmpty())
                                <div class="alert alert-warning py-2 px-3 mt-2 mb-0 small rounded-3">
                                    <i class="ti-info-alt me-1"></i> All barangays in your municipality are already enrolled.
                                </div>
                            @endif
                        </div>
                        <div>
                            <button type="submit" class="btn-rcsp-modal-submit" @disabled($available->isEmpty())>
                                <i class="ti-check me-1"></i> Confirm &amp; Register Barangay
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@if ($errors->any())
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modalEl = document.getElementById('addRcspModal');
                if (modalEl) {
                    new bootstrap.Modal(modalEl).show();
                }
            });
        </script>
    @endpush
@endif

