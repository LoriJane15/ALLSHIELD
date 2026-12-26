@extends('layouts.skydash-v')
@section('title', 'Implementation Plan Monitoring')
@section('heading', 'Municipality Implementation Plan Monitoring')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/implan-monitoring.css') }}">
@endpush

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    {{-- Executive Page Header --}}
    <div class="sa-page-header no-print">
        <div>
            <h1 class="sa-hero-title">{{ $municipality->name }} Implementation Plan</h1>
            <p class="sa-hero-subtitle">Read-only Local Government Unit originals, agency responses, Action Taken, Remarks, and mode of verification</p>
        </div>
        <div class="sa-header-chips">
            <button type="button" class="sa-btn-clear" onclick="window.print()" data-print-implan>
                <i class="mdi mdi-printer"></i>
                <span>Print</span>
            </button>
            <a href="{{ route('admin.implan.download', $municipality) }}" class="sa-header-btn-primary" data-download-implan>
                <i class="mdi mdi-file-excel"></i>
                <span>Download XLSX</span>
            </a>
            <a href="{{ route('admin.implan.index') }}" class="sa-header-chip">
                <i class="mdi mdi-arrow-left"></i>
                <span>Back</span>
            </a>
        </div>
    </div>

    @include('implan._official_format')

    <div class="mt-4 no-print" data-implan-supporting-records>
        <div class="sa-card mb-0">
            <div class="sa-card-header">
                <div class="sa-card-header-left">
                    <div class="sa-card-header-icon" style="background: var(--sa-amber-light); color: var(--sa-amber); border-color: rgba(248, 160, 0, 0.24);">
                        <i class="mdi mdi-folder-multiple-image"></i>
                    </div>
                    <div>
                        <h3 class="sa-card-title">Implementation Plan Supporting Records</h3>
                        <p class="sa-card-subtitle">Modes of verification are grouped by their official Implementation Plan record</p>
                    </div>
                </div>
                <span class="sa-stat-badge sa-badge-primary">{{ $implans->count() }} {{ Str::plural('record', $implans->count()) }}</span>
            </div>

            <div class="sa-card-body">
                @forelse ($implans as $implan)
                    @php
                        $movs = $implan->originalPhotos
                            ->concat($implan->responses->flatMap(
                                fn ($agencyResponse) => $agencyResponse->photos->where('implementation_id', $implan->id)
                            ))
                            ->values();

                        $statusClass = match ($implan->status) {
                            'verified' => 'approved',
                            'ongoing' => 'submitted',
                            'for verification' => 'submitted',
                            default => 'pending',
                        };
                    @endphp

                    <div class="sa-card mb-3" data-implan-supporting="{{ $implan->id }}">
                        <div class="sa-card-header">
                            <div class="sa-card-header-left">
                                <div class="sa-card-header-icon">
                                    <i class="mdi mdi-clipboard-text-outline"></i>
                                </div>
                                <div>
                                    <div class="sa-stat-title mb-1">Implementation Plan</div>
                                    <h4 class="sa-card-title">{{ filled($implan->issues) ? $implan->issues : 'No issue specified' }}</h4>
                                    @if (filled($implan->program))
                                        <p class="sa-card-subtitle">Program/Project/Activity: {{ $implan->program }}</p>
                                    @endif
                                </div>
                            </div>
                            <span class="sa-status-pill {{ $statusClass }}">
                                <span class="sa-status-dot"></span>
                                <span>{{ $implan->status }}</span>
                            </span>
                        </div>

                        <div class="sa-card-body" data-implan-mov>
                            <div class="sa-stat-title mb-3">Mode of Verification</div>

                            @if ($movs->isNotEmpty())
                                <div class="implan-mov-grid">
                                    @foreach ($movs as $photo)
                                        <div data-mov-item>
                                            <a href="{{ Storage::url($photo->image) }}" target="_blank" rel="noopener" class="implan-mov-thumb">
                                                <img src="{{ Storage::url($photo->image) }}" alt="Mode of verification">
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="small text-muted mb-0" data-empty-mov>No mode of verification available.</p>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="sa-empty-state">
                        <div class="sa-empty-icon"><i class="mdi mdi-clipboard-outline"></i></div>
                        <div class="sa-empty-title">No Submitted Implementation Plans</div>
                        <p class="sa-empty-subtitle">No submitted Implementation Plans.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
