@extends('layouts.skydash-v')
@section('title', 'Government Agencies')
@section('heading', 'Government Agencies')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
@endpush

@section('content')
@php
    $totalAgencies = $stats['total'] ?? $agencies->total();
    $activeAgencyUsers = $stats['active_users'] ?? 0;
    $withActiveUsers = $stats['with_active_users'] ?? 0;
    $withoutActiveUsers = $stats['without_active_users'] ?? max(0, $totalAgencies - $withActiveUsers);
    $staffedPct = $totalAgencies > 0 ? round(($withActiveUsers / $totalAgencies) * 100) : 0;
    $unassignedPct = $totalAgencies > 0 ? round(($withoutActiveUsers / $totalAgencies) * 100) : 0;
    $hasProtectedAgencies = $agencies->contains(
        fn ($agency) => $agency->users_count || $agency->responses_count || $agency->implementation_taggings_count
    );
@endphp

<div class="sa-dashboard-wrapper sa-dashboard-clean">
    @if ($errors->has('agency_deletion'))
        <div class="alert alert-danger" role="alert" style="border-radius: 12px;">
            {{ $errors->first('agency_deletion') }}
        </div>
    @endif

    {{-- Executive Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">Government Agencies</h1>
            <p class="sa-hero-subtitle">Register and maintain partner government agencies, acronyms, and organizational profiles</p>
        </div>
        <div class="sa-header-chips">
            <span class="sa-header-chip">
                <i class="mdi mdi-domain"></i>
                <strong>{{ $totalAgencies }}</strong>
                <span>Agencies</span>
            </span>
            <button type="button" class="sa-header-btn-primary" data-bs-toggle="modal" data-bs-target="#addAgencyModal">
                <i class="mdi mdi-plus-circle-outline"></i>
                <span>Add Government Agency</span>
            </button>
        </div>
    </div>

    {{-- Top Metric Cards (4-Column Balanced Grid) --}}
    <div class="sa-stat-grid">
        <div class="sa-stat-card sa-card-accent-primary">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-primary">
                        <i class="mdi mdi-bank"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-primary">Directory</span>
                </div>
                <div class="sa-stat-title">Registered Agencies</div>
                <div class="sa-stat-number">{{ $totalAgencies }}</div>
                <div class="sa-stat-hint">Official partner agencies &amp; units</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-primary" style="width: 100%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-royal">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-royal">
                        <i class="mdi mdi-account-group"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-royal">Active Focal</span>
                </div>
                <div class="sa-stat-title">Active Agency Users</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ $activeAgencyUsers }}</div>
                <div class="sa-stat-hint">Focal person &amp; operator accounts</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-royal" style="width: {{ $activeAgencyUsers > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-sky">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-account-check"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-sky">{{ $staffedPct }}% covered</span>
                </div>
                <div class="sa-stat-title">Staffed Agencies</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ $withActiveUsers }}</div>
                <div class="sa-stat-hint">With active assigned personnel</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-sky" style="width: {{ $staffedPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-amber">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-alert-circle-outline"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-amber">{{ $unassignedPct }}%</span>
                </div>
                <div class="sa-stat-title">Unassigned Agencies</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ $withoutActiveUsers }}</div>
                <div class="sa-stat-hint">Awaiting active agency user</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-amber" style="width: {{ $unassignedPct }}%;"></div>
            </div>
        </div>
    </div>

    {{-- Main Table Card --}}
    <div class="sa-card mb-0">
        <div class="sa-card-header">
            <div class="sa-card-header-left">
                <div class="sa-card-header-icon">
                    <i class="mdi mdi-domain"></i>
                </div>
                <div>
                    <h3 class="sa-card-title">Agency Registry</h3>
                    <p class="sa-card-subtitle">Showing {{ $agencies->firstItem() ?? 0 }}–{{ $agencies->lastItem() ?? 0 }} of {{ $agencies->total() }} registered agencies</p>
                </div>
            </div>
            <span class="sa-stat-badge sa-badge-primary">{{ $agencies->total() }} records</span>
        </div>

        <div class="sa-card-body">
            {{-- Toolbar: Compact Search Form --}}
            <form method="GET" action="{{ route('super_admin.agencies.index') }}" class="sa-table-toolbar sa-table-toolbar-compact">
                @if (request()->filled('per_page'))
                    <input type="hidden" name="per_page" value="{{ $perPage }}">
                @endif
                <div class="sa-search-box" style="width: 360px;">
                    <i class="mdi mdi-magnify"></i>
                    <input name="search" value="{{ request('search') }}" placeholder="Search acronym or agency name...">
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="submit" class="sa-btn-filter">
                        <i class="mdi mdi-magnify"></i>
                        <span>Search</span>
                    </button>
                    @if(request('search'))
                        <a href="{{ route('super_admin.agencies.index') }}" class="sa-btn-clear" title="Clear Search">
                            <i class="mdi mdi-refresh"></i>
                            <span>Clear</span>
                        </a>
                    @endif
                </div>
            </form>

            {{-- Table --}}
            <div class="table-responsive">
                <table class="sa-table">
                    <thead>
                        <tr>
                            <th>Agency Profile</th>
                            <th style="width: 130px;">Acronym</th>
                            <th style="width: 180px;">Assigned Personnel</th>
                            <th class="text-end" style="width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($agencies as $a)
                            <tr>
                                {{-- Agency Profile (Logo + Official Name) --}}
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="sa-agency-logo-box">
                                            @if ($a->profile)
                                                <img src="{{ asset('assets/logoAgency/'.$a->profile) }}"
                                                     onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'mdi mdi-bank text-muted\'></i>';"
                                                     alt="{{ $a->acronym }}" class="sa-agency-logo-img">
                                            @else
                                                <i class="mdi mdi-bank text-muted" style="font-size: 1.35rem;"></i>
                                            @endif
                                        </div>
                                        <div class="fw-semibold text-dark" style="font-size: 0.9rem; line-height: 1.35;">{{ $a->name }}</div>
                                    </div>
                                </td>

                                {{-- Acronym Badge --}}
                                <td>
                                    <span class="sa-acronym-pill">{{ $a->acronym }}</span>
                                </td>

                                {{-- Active Personnel --}}
                                <td>
                                    <span class="sa-scope-badge" style="border-radius: 9999px; padding: 0.28rem 0.7rem;">
                                        <i class="mdi mdi-account-multiple text-primary"></i>
                                        <span>{{ $a->active_users_count }} Active {{ Str::plural('user', $a->active_users_count) }}</span>
                                    </span>
                                </td>

                                {{-- Action Buttons --}}
                                <td>
                                    <div class="d-flex align-items-center justify-content-end gap-2">
                                        <button type="button" class="sa-icon-btn sa-icon-btn-edit" title="Edit Agency"
                                                data-edit-agency
                                                data-name="{{ $a->name }}"
                                                data-acronym="{{ $a->acronym }}"
                                                data-profile="{{ $a->profile }}"
                                                data-action="{{ route('super_admin.agencies.update', $a) }}">
                                            <i class="mdi mdi-pencil"></i>
                                        </button>

                                        @if (! $a->users_count && ! $a->responses_count && ! $a->implementation_taggings_count)
                                            <form method="POST" action="{{ route('super_admin.agencies.destroy', $a) }}"
                                                  data-confirm="Are you sure you want to delete agency '{{ $a->acronym }}'?"
                                                  data-confirm-title="Confirm Agency Deletion"
                                                  data-confirm-action="Delete Agency"
                                                  style="display:inline;">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="sa-icon-btn sa-icon-btn-delete" title="Delete Agency">
                                                    <i class="mdi mdi-delete"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="sa-protected-pill" title="Agency cannot be deleted while linked accounts or implementation records exist.">
                                                <i class="mdi mdi-lock-outline"></i>
                                                <span>Protected</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="sa-empty-state py-5">
                                        <div class="sa-empty-icon">
                                            <i class="mdi mdi-domain"></i>
                                        </div>
                                        <div class="sa-empty-title">No Government Agencies Found</div>
                                        <p class="sa-empty-subtitle">No agency records match your current search query. Try typing another keyword or create a new agency.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($hasProtectedAgencies)
                <div class="sa-dependency-note">
                    <i class="mdi mdi-information-outline"></i>
                    <span>Agency cannot be deleted while linked accounts or implementation records exist.</span>
                </div>
            @endif

            {{-- Pagination --}}
            @include('super_admin.partials.pagination-bar', [
                'paginator' => $agencies,
                'itemLabel' => 'agencies',
                'route' => route('super_admin.agencies.index'),
                'perPage' => $perPage ?? 10,
                'perPageInputId' => 'saAgenciesPerPage',
                'ariaLabel' => 'Agency registry pagination',
                'hiddenParams' => ['search' => request('search')],
            ])
        </div>
    </div>

    {{-- Add Agency Modal --}}
    <div class="modal fade" id="addAgencyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered clean-modal-dialog">
            <div class="modal-content clean-modal-content">
                <div class="clean-modal-header d-flex justify-content-between align-items-start">
                    <div class="d-flex align-items-center gap-3">
                        <div class="clean-modal-icon">
                            <i class="mdi mdi-plus-circle-outline"></i>
                        </div>
                        <div>
                            <h5 class="clean-modal-title">Add Government Agency</h5>
                            <p class="clean-modal-subtitle">Register a partner government department or agency</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('super_admin.agencies.store') }}" enctype="multipart/form-data" data-agency-form>
                    @csrf
                    <div class="clean-modal-body">
                        @include('super_admin.agencies._fields')
                    </div>
                    <div class="clean-modal-footer">
                        <button type="button" data-bs-dismiss="modal" class="btn btn-light px-4 py-2" style="border-radius: 10px; font-weight: 600; font-size: 0.85rem; border: 1.5px solid #e2e8f0; color: #475569;">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary px-4 py-2" style="border-radius: 10px; font-weight: 600; font-size: 0.85rem; background: #4f46e5; border: none; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);">
                            <i class="mdi mdi-check me-1"></i> Add Agency
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit Agency Modal --}}
    <div class="modal fade" id="editAgencyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered clean-modal-dialog">
            <div class="modal-content clean-modal-content">
                <div class="clean-modal-header d-flex justify-content-between align-items-start">
                    <div class="d-flex align-items-center gap-3">
                        <div class="clean-modal-icon" style="background: #eff6ff; color: #2563eb;">
                            <i class="mdi mdi-pencil-box-outline"></i>
                        </div>
                        <div>
                            <h5 class="clean-modal-title">Edit Government Agency</h5>
                            <p class="clean-modal-subtitle">Update agency acronym, name, or profile logo</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data" data-agency-form data-edit-agency-form>
                    @csrf @method('PUT')
                    <div class="clean-modal-body">
                        @include('super_admin.agencies._fields')
                    </div>
                    <div class="clean-modal-footer">
                        <button type="button" data-bs-dismiss="modal" class="btn btn-light px-4 py-2" style="border-radius: 10px; font-weight: 600; font-size: 0.85rem; border: 1.5px solid #e2e8f0; color: #475569;">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary px-4 py-2" style="border-radius: 10px; font-weight: 600; font-size: 0.85rem; background: #2563eb; border: none; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);">
                            <i class="mdi mdi-content-save-outline me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script>
        const agencyLogoBaseUrl = @json(rtrim(asset('assets/logoAgency'), '/'));

        function showAgencyLogoPreview(form, source, alt = 'Selected agency logo') {
            const preview = form.querySelector('[data-agency-logo-preview]');
            preview.replaceChildren();

            if (source) {
                const image = document.createElement('img');
                image.src = source;
                image.alt = alt;
                image.className = 'sa-agency-logo-img';
                image.addEventListener('error', () => {
                    preview.innerHTML = '<i class="mdi mdi-bank text-muted" style="font-size: 1.35rem;"></i>';
                }, { once: true });
                preview.appendChild(image);
                return;
            }

            preview.innerHTML = '<i class="mdi mdi-bank text-muted" style="font-size: 1.35rem;"></i>';
        }

        function existingAgencyLogoUrl(filename) {
            return filename ? `${agencyLogoBaseUrl}/${encodeURIComponent(filename)}` : '';
        }

        function selectExistingAgencyLogo(form, filename, previewSource) {
            const value = form.querySelector('[data-agency-logo-value]');
            const upload = form.querySelector('[data-agency-logo-upload]');
            let selectedOption = null;

            form.querySelectorAll('[data-agency-logo-option]').forEach((option) => {
                const isSelected = option.dataset.logo === filename;
                option.classList.toggle('is-selected', isSelected);
                option.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                if (isSelected) selectedOption = option;
            });

            value.value = selectedOption ? selectedOption.dataset.logo : '';
            if (selectedOption) upload.value = '';

            const source = previewSource === undefined
                ? existingAgencyLogoUrl(value.value)
                : previewSource;
            showAgencyLogoPreview(form, source);
        }

        document.querySelectorAll('[data-agency-form]').forEach((form) => {
            const value = form.querySelector('[data-agency-logo-value]');
            const upload = form.querySelector('[data-agency-logo-upload]');

            form.querySelectorAll('[data-agency-logo-option]').forEach((option) => {
                option.addEventListener('click', () => {
                    selectExistingAgencyLogo(form, option.dataset.logo);
                });
            });

            upload.addEventListener('change', () => {
                const file = upload.files[0];

                if (! file) {
                    showAgencyLogoPreview(form, existingAgencyLogoUrl(value.value));
                    return;
                }

                selectExistingAgencyLogo(form, '');
                const reader = new FileReader();
                reader.addEventListener('load', () => showAgencyLogoPreview(form, reader.result));
                reader.readAsDataURL(file);
            });
        });

        document.querySelectorAll('[data-edit-agency]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const f = document.querySelector('[data-edit-agency-form]');
                f.action = btn.dataset.action;
                f.querySelector('[name=acronym]').value = btn.dataset.acronym;
                f.querySelector('[name=name]').value = btn.dataset.name;
                f.querySelector('[data-agency-logo-upload]').value = '';
                selectExistingAgencyLogo(f, btn.dataset.profile || '', existingAgencyLogoUrl(btn.dataset.profile));
                new bootstrap.Modal(document.getElementById('editAgencyModal')).show();
            });
        });
        @if ($errors->any() && ! $errors->has('agency_deletion'))
            document.addEventListener('DOMContentLoaded', () => new bootstrap.Modal(document.getElementById('addAgencyModal')).show());
        @endif
    </script>
@endpush
