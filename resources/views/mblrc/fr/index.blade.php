@extends('layouts.skydash-v')
@section('title', 'Former Rebels')
@section('heading', 'Former Rebels Monitoring')

@php
    $pillClass = fn ($s) => match ($s) {
        'Active' => 'approved',
        'Inactive' => 'inactive',
        'On hold' => 'on-hold',
        'Reintegrated' => 'reintegrated',
        default => 'pending',
    };
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/mblrc-dashboard.css') }}">
@endpush

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield mblrc-dashboard-container">
    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title mb-1">Former Rebels Directory</h1>
            <p class="sa-hero-subtitle">Monitor and manage registered Former Rebels and reintegration status.</p>
        </div>

        <div class="sa-header-chips">
            <a href="{{ route('mblrc.fr.create') }}" class="sa-header-btn-primary">
                <i class="mdi mdi-account-plus"></i>
                <span>Register Former Rebel</span>
            </a>
        </div>
    </div>

    {{-- Main Directory Card --}}
    <div class="sa-card">
        <div class="sa-card-header mblrc-dir-toolbar">
            <h2 class="sa-card-title mb-0">
                <i class="mdi mdi-account-group"></i>
                <span>Registered Former Rebels ({{ $frs->total() }})</span>
            </h2>

            <form action="{{ route('mblrc.fr.index') }}" method="GET" class="mblrc-dir-filter-form flex-wrap">
                <div class="sa-search-box">
                    <i class="mdi mdi-magnify"></i>
                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Search name or Former Rebel ID..."
                           value="{{ request('search') }}"
                           aria-label="Search former rebels">
                </div>
                <select name="status" class="form-select mblrc-map-filter-select" aria-label="Filter by status" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption }}" @selected(request('status') === $statusOption)>{{ $statusOption }}</option>
                    @endforeach
                </select>
                <div>
                    <label for="registry-year" class="mb-1">Year</label>
                    <select id="registry-year" name="year" class="form-select mblrc-map-filter-select" title="Official Former Rebel registration year">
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
                @if (request('search') || request('status') || $year !== null)
                    <a href="{{ route('mblrc.fr.index') }}" class="sa-btn-clear">
                        <i class="mdi mdi-close"></i>
                        <span>Clear</span>
                    </a>
                @endif
            </form>
        </div>

        <div class="table-responsive">
            <table class="table sa-table">
                <thead>
                    <tr>
                        <th>Profile ID</th>
                        <th>Former Rebel</th>
                        <th>Address</th>
                        <th>Batch</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($frs as $fr)
                        <tr>
                            <td>
                                <span class="mblrc-id-badge">{{ $fr->classified_id }}</span>
                            </td>
                            <td>
                                <div class="mblrc-fr-person">
                                    <div class="mblrc-fr-avatar-sm">
                                        <img src="{{ asset('assets/img/fr-profile.jpg') }}" alt="Former Rebel Profile">
                                    </div>
                                    <div>
                                        <div class="mblrc-fr-name">{{ trim($fr->lastname.' '.$fr->firstname.' '.$fr->middlename.' '.$fr->suffix) }}</div>
                                        @if ($fr->nickname)
                                            <div class="mblrc-fr-alias">Alias: {{ $fr->nickname }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="text-muted">
                                    <i class="mdi mdi-map-marker-outline text-primary me-1"></i>
                                    {{ $fr->barangay?->name ? $fr->barangay->name.', ' : '' }}{{ $fr->municipality?->name ?? '—' }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark small">
                                    Batch {{ $fr->batch_section ?: '—' }} &middot; {{ $fr->batch_year ?: '—' }}
                                </span>
                            </td>
                            <td>
                                <span class="sa-status-pill {{ $pillClass($fr->status) }}">
                                    <span class="sa-status-dot"></span>
                                    <span>{{ $fr->status }}</span>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-2">
                                    <a href="{{ route('mblrc.fr.show', $fr) }}" class="mblrc-profile-link-btn">
                                        <i class="mdi mdi-eye-outline"></i>
                                        <span>Profile</span>
                                    </a>
                                    <a href="{{ route('mblrc.fr.edit', $fr) }}"
                                       class="sa-icon-btn sa-icon-btn-edit"
                                       title="Edit Profile"
                                       aria-label="Edit {{ trim($fr->firstname.' '.$fr->lastname) }}">
                                        <i class="mdi mdi-pencil"></i>
                                    </a>
                                    <form method="POST"
                                          action="{{ route('mblrc.fr.destroy', $fr) }}"
                                          data-confirm="Are you sure you want to delete this Former Rebel? This action cannot be undone."
                                          data-confirm-title="Confirm delete"
                                          data-confirm-action="Delete"
                                          class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="sa-icon-btn sa-icon-btn-delete"
                                                title="Delete Profile"
                                                aria-label="Delete {{ trim($fr->firstname.' '.$fr->lastname) }}">
                                            <i class="mdi mdi-trash-can-outline"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="sa-empty-state">
                                    <i class="mdi mdi-account-search-outline"></i>
                                    <h5>No records found.</h5>
                                    <p class="mb-3">
                                        @if (request('search') || request('status') || $year !== null)
                                            No former rebels matched your current filter criteria.
                                        @else
                                            No former rebels are currently registered in this directory.
                                        @endif
                                    </p>
                                    @if (request('search') || request('status') || $year !== null)
                                        <a href="{{ route('mblrc.fr.index') }}" class="sa-btn-clear">
                                            <i class="mdi mdi-close"></i>
                                            <span>Reset Filter</span>
                                        </a>
                                    @else
                                        <a href="{{ route('mblrc.fr.create') }}" class="sa-header-btn-primary">
                                            <i class="mdi mdi-account-plus"></i>
                                            <span>Register Former Rebel</span>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($frs->total() > 0)
            <div class="mblrc-footer">
                <div class="mblrc-footer-info">
                    Showing {{ $frs->firstItem() }}–{{ $frs->lastItem() }} of {{ $frs->total() }} former rebels
                </div>
                @if ($frs->hasPages())
                    {{ $frs->links() }}
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
