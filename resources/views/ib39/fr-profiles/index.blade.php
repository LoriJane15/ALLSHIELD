@extends('layouts.skydash-v')
@section('title', 'Former Rebel Profiles')
@section('heading', 'Surfaced Former Rebel Profiles')

@push('styles')
<style>
    .fr-list-page {
        --navy: #002858;
        --border: #cbd5e1;
    }
    .fr-list-hero {
        align-items: center;
        background: linear-gradient(135deg, #ffffff 0%, #f8fbff 68%, #fffaf0 100%) !important;
        border: 1.5px solid #cbd5e1 !important;
        border-left: 4px solid #002858 !important;
        border-radius: 16px !important;
        color: #0f172a !important;
        display: flex;
        justify-content: space-between;
        overflow: hidden !important;
        padding: 1.35rem 1.75rem !important;
        position: relative !important;
        margin-bottom: 1.35rem !important;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08) !important;
    }
    .fr-list-hero::after {
        display: none;
    }
    .hero-title-main {
        align-items: center;
        display: flex;
        gap: 1.15rem;
        min-width: 0;
        position: relative;
        z-index: 1;
    }
    .module-title-icon {
        align-items: center;
        background: #eef4fc;
        border: 1.5px solid rgba(11, 77, 162, 0.2);
        border-radius: 14px;
        color: #002858;
        display: flex;
        flex: 0 0 52px;
        font-size: 1.5rem;
        height: 52px;
        justify-content: center;
        width: 52px;
        box-shadow: 0 2px 8px rgba(0, 40, 88, 0.08);
    }
    .hero-content {
        position: relative;
        z-index: 1;
    }
    .hero-eyebrow {
        color: #d98200;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 0.2rem;
    }
    .fr-list-hero h2 {
        color: #0f172a !important;
        font-size: 1.35rem !important;
        font-weight: 800 !important;
        letter-spacing: -0.02em !important;
        margin-bottom: 0.2rem !important;
        line-height: 1.25 !important;
    }
    .fr-list-hero p {
        color: #475569 !important;
        font-size: 0.85rem !important;
        margin-bottom: 0 !important;
        font-weight: 500 !important;
    }
    .register-button {
        align-items: center;
        background: linear-gradient(135deg, #002858, #0b4da2) !important;
        border: none !important;
        border-radius: 10px !important;
        box-shadow: 0 4px 12px -4px rgba(0, 40, 88, 0.42) !important;
        color: #ffffff !important;
        display: inline-flex;
        font-size: 0.84rem !important;
        font-weight: 700 !important;
        min-height: 40px !important;
        padding: 0.5rem 1.15rem !important;
        gap: 0.45rem !important;
        position: relative;
        text-decoration: none !important;
        transition: all 0.18s ease !important;
        z-index: 1;
    }
    .register-button i {
        color: #ffffff !important;
        font-size: 1.12rem !important;
    }
    .register-button:hover {
        filter: brightness(1.07);
        color: #ffffff !important;
        transform: translateY(-1px);
        box-shadow: 0 8px 18px -6px rgba(0, 40, 88, 0.5) !important;
    }
    .list-card {
        background: #ffffff;
        border: 1.5px solid var(--border);
        border-radius: 16px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.06);
        overflow: hidden;
    }
    .filter-bar {
        align-items: flex-end;
        background: #f8fafc;
        border-bottom: 1px solid #cbd5e1;
        display: flex;
        flex-wrap: wrap;
        gap: 0.85rem;
        padding: 1.25rem 1.5rem;
    }
    .filter-field {
        min-width: 160px;
    }
    .filter-search {
        flex: 1 1 260px;
    }
    .filter-field label {
        color: #475569;
        display: block;
        font-size: 0.7rem;
        font-weight: 700;
        margin-bottom: 0.35rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .filter-actions {
        display: flex;
        gap: 0.5rem;
    }
    .fr-list-page .form-control {
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        font-size: 0.84rem;
        padding: 0.52rem 0.85rem;
        min-height: 42px;
        height: auto;
        color: #0f172a;
        background: #ffffff;
    }
    .fr-list-page .form-control:focus {
        border-color: #0b4da2;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.14);
        outline: none;
    }
    .fr-list-page .btn-outline-primary {
        background: #ffffff !important;
        border: 1.5px solid #0b4da2 !important;
        color: #002858 !important;
        font-weight: 700;
        transition: all 0.15s ease;
    }
    .fr-list-page .btn-outline-primary:hover {
        background: linear-gradient(135deg, #002858, #0b4da2) !important;
        border-color: #002858 !important;
        color: #ffffff !important;
    }
    .records-table {
        margin: 0;
    }
    .records-table thead th {
        background: #f8fafc;
        border: 0;
        border-bottom: 1px solid #e2e8f0;
        color: #475569;
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        padding: 0.95rem 1rem;
        text-transform: uppercase;
        white-space: normal;
    }
    .records-table tbody tr {
        transition: background-color 0.15s ease;
    }
    .records-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .records-table tbody td {
        border-color: #f1f5f9;
        color: #334155;
        font-size: 0.8125rem;
        padding: 0.95rem 1rem;
        vertical-align: middle;
    }
    .reference {
        color: #002858;
        font-weight: 750;
        font-family: monospace;
        font-size: 0.85rem;
    }
    .record-name {
        color: #0f172a;
        font-weight: 700;
    }
    .area-text {
        min-width: 190px;
        color: #64748b;
    }
    .badge-readonly {
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        font-size: 0.6875rem;
        font-weight: 700;
        padding: 0.25rem 0.65rem;
        letter-spacing: 0.03em;
    }
    .badge-yes {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
    }
    .badge-no {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .badge-new {
        background: #eef4fc;
        color: #002858;
        border: 1px solid rgba(11, 77, 162, 0.24);
    }
    .list-footer {
        align-items: center;
        border-top: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        justify-content: space-between;
        padding: 1rem 1.5rem;
        background: #fafbfc;
    }
    .pagination-summary {
        color: #64748b;
        font-size: 0.75rem;
        font-weight: 500;
    }
    .empty-state {
        color: #64748b;
        padding: 4rem 1.5rem;
        text-align: center;
    }
    .empty-state i {
        color: #94a3b8;
        display: block;
        font-size: 2.75rem;
        margin-bottom: 0.75rem;
    }
    .empty-state strong {
        color: #0f172a;
        display: block;
        font-size: 0.95rem;
        margin-bottom: 0.35rem;
    }
    @media(max-width:767px){
        .fr-list-hero {
            align-items: flex-start;
            flex-direction: column;
            gap: 1.25rem;
            padding: 1.25rem;
        }
        .filter-field, .filter-search {
            flex: 1 1 100%;
            min-width: 100%;
        }
        .filter-actions {
            width: 100%;
        }
        .filter-actions .btn {
            flex: 1;
        }
        .list-footer {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>
@endpush

@section('content')
<div class="fr-list-page">
    <header class="fr-list-hero mb-4">
        <div class="hero-title-main">
            <span class="module-title-icon"><i class="mdi mdi-account-group-outline" aria-hidden="true"></i></span>
            <div class="hero-content">
                <h2 class="mb-0">Surfaced Former Rebel Profiles</h2>
            </div>
        </div>
        <a href="{{ route('ib39.fr-profiles.create') }}" class="register-button"><i class="mdi mdi-account-plus"></i>Record Surfaced Former Rebel</a>
    </header>

    <section class="card list-card" aria-label="Surfaced Former Rebel profiles">
        <form method="GET" action="{{ route('ib39.fr-profiles.index') }}" class="filter-bar">
            <div class="filter-field filter-search">
                <label for="search">Reference or name</label>
                <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="100" class="form-control" placeholder="Search reference, first name, or last name" autocomplete="off">
            </div>
            <div class="filter-field">
                <label for="category">Former Rebel category</label>
                <select id="category" name="category" class="form-control">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected(($filters['category'] ?? null) === $category->value)>{{ $category->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label for="municipality_id">Municipality</label>
                <select id="municipality_id" name="municipality_id" class="form-control">
                    <option value="">All municipalities</option>
                    @foreach ($municipalities as $municipality)
                        <option value="{{ $municipality->id }}" @selected((string) ($filters['municipality_id'] ?? '') === (string) $municipality->id)>{{ $municipality->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label for="possessed_firearms">Firearms</label>
                <select id="possessed_firearms" name="possessed_firearms" class="form-control">
                    <option value="">All records</option>
                    <option value="1" @selected(($filters['possessed_firearms'] ?? null) === true)>Yes</option>
                    <option value="0" @selected(array_key_exists('possessed_firearms', $filters) && $filters['possessed_firearms'] === false)>No</option>
                </select>
            </div>
            <div class="filter-field">
                <label for="profile-year">Year</label>
                <select id="profile-year" name="year" class="form-control" title="Recorded profile registration year">
                    <option value="">All Years</option>
                    @if ($year !== null && ! in_array($year, $years, true))
                        <option value="{{ $year }}" selected hidden>{{ $year }}</option>
                    @endif
                    @foreach ($years as $availableYear)
                        <option value="{{ $availableYear }}" @selected($year === $availableYear)>{{ $availableYear }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary font-weight-bold px-3 py-2" style="background: linear-gradient(135deg, #002858, #0b4da2); border: none; border-radius: 9px; min-height: 42px;">Apply Filters</button>
                <a href="{{ route('ib39.fr-profiles.index') }}" class="btn btn-light font-weight-bold px-3 py-2 border" style="border-radius: 9px; min-height: 42px; display: inline-flex; align-items: center;">Reset Filters</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table records-table">
                <caption class="sr-only">Authorized surfaced former rebel profiles</caption>
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Area</th>
                        <th>Surfaced Date</th>
                        <th>Firearms</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($records as $record)
                    <tr>
                        <td><span class="reference">{{ $record->reference_number }}</span></td>
                        <td><span class="record-name">{{ $record->display_name }}</span></td>
                        <td><span class="font-weight-medium text-dark">{{ $record->category->value }}</span></td>
                        <td class="area-text">{{ collect([$record->barangay?->name, $record->municipality->name, $record->province])->filter()->join(', ') }}</td>
                        <td><span class="text-secondary">{{ $record->surfaced_at->format('M d, Y') }}</span></td>
                        <td><span class="badge-readonly {{ $record->possessed_firearms ? 'badge-yes' : 'badge-no' }}">{{ $record->possessed_firearms ? 'Yes' : 'No' }}</span></td>
                        <td>
                            @php
                                $caseStatus = $caseStatuses[$record->id];
                                $caseStatusLabel = \App\Models\Ib39SurfacedFormerRebel::caseStatusLabel($caseStatus);
                            @endphp
                            <span class="badge-readonly badge-new">
                                <span aria-hidden="true" title="{{ $caseStatusLabel }}">{{ $caseStatus }}</span>
                                <span class="sr-only">{{ $caseStatusLabel }}</span>
                            </span>
                        </td>
                        <td><a href="{{ route('ib39.fr-profiles.show', $record) }}" class="btn btn-sm btn-outline-primary rounded-pill font-weight-bold px-3">View Profile</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="mdi mdi-account-search" aria-hidden="true"></i>
                                <strong>{{ $hasActiveFilters ? 'No matching Former Rebel profiles found' : 'No surfaced Former Rebel profiles recorded' }}</strong>
                                <span>{{ $hasActiveFilters ? 'Adjust or reset the filters to view other records.' : 'Use Record Surfaced Former Rebel to create the first authorized record.' }}</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($records->isNotEmpty())
            <footer class="list-footer">
                <div class="pagination-summary">Showing {{ number_format($records->firstItem()) }}–{{ number_format($records->lastItem()) }} of {{ number_format($records->total()) }} records</div>
                @if ($records->hasPages())<div>{{ $records->onEachSide(1)->links() }}</div>@endif
            </footer>
        @endif
    </section>

    {{-- Success Modal for Record Surfaced FR --}}
    @php
        $modalData = session('surfaced_fr_modal');
    @endphp
    @if ($modalData || (session('success') && str_contains(session('success'), 'was recorded successfully')))
        <div class="modal fade" id="recordSuccessModal" tabindex="-1" aria-labelledby="recordSuccessModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                    <div class="modal-body p-4 text-center">
                        <div class="mb-3 mx-auto d-flex align-items-center justify-content-center"
                             style="width: 72px; height: 72px; border-radius: 50%; background: #ecfdf5; color: #10b981; font-size: 2.5rem; box-shadow: 0 0 0 8px rgba(16, 185, 129, 0.1);">
                            <i class="mdi mdi-check-circle-outline"></i>
                        </div>
                        <h3 class="h4 font-weight-bold text-dark mb-1" id="recordSuccessModalLabel">Surfaced Former Rebel Recorded!</h3>
                        <p class="text-muted small mb-3">
                            The former rebel profile has been successfully registered and assigned a unique reference code.
                        </p>

                        @if ($modalData)
                            <div class="p-3 mb-3 text-start" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px;">
                                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                    <span class="text-muted small font-weight-bold text-uppercase">Reference Code</span>
                                    <span class="badge font-monospace" style="background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.24); font-size: 0.9rem; padding: 0.35rem 0.65rem;">
                                        {{ $modalData['reference_number'] }}
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted small">Name</span>
                                    <span class="font-weight-bold text-dark small">{{ $modalData['name'] }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted small">Category</span>
                                    <span class="text-dark small font-weight-medium">{{ $modalData['category'] }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted small">Area</span>
                                    <span class="text-dark small text-truncate" style="max-width: 220px;">{{ $modalData['area'] }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted small">Firearms</span>
                                    <span class="badge {{ $modalData['possessed_firearms'] ? 'bg-warning text-dark' : 'bg-light text-secondary border' }}" style="font-size: 0.72rem;">
                                        {{ $modalData['possessed_firearms'] ? 'Yes, Possessed' : 'No Firearms' }}
                                    </span>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-success py-2 px-3 small mb-3">
                                {{ session('success') }}
                            </div>
                        @endif

                        <div class="d-grid gap-2">
                            @if ($modalData && !empty($modalData['show_url']))
                                <a href="{{ $modalData['show_url'] }}" class="btn btn-primary font-weight-bold py-2" style="background: linear-gradient(135deg, #002858, #0b4da2); border: none; border-radius: 10px;">
                                    <i class="mdi mdi-account-card-details-outline me-1"></i> View Former Rebel Profile
                                </a>
                            @endif
                            <button type="button" class="btn btn-light border font-weight-bold py-2 text-muted" data-bs-dismiss="modal" style="border-radius: 10px;">
                                Dismiss & View List
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    @if ($modalData || (session('success') && str_contains(session('success'), 'was recorded successfully')))
        var successModalEl = document.getElementById('recordSuccessModal');
        if (successModalEl) {
            if (window.bootstrap && bootstrap.Modal) {
                var successModal = new bootstrap.Modal(successModalEl);
                successModal.show();
            } else if (window.$ && $.fn.modal) {
                $('#recordSuccessModal').modal('show');
            }
        }
    @endif
})();
</script>
@endpush

