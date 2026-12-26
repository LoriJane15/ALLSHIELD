@extends('layouts.skydash-v')
@section('title', 'Users')
@section('heading', 'System Users & Stakeholders')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/users-overview.css') }}">
@endpush

@php
    $totalUsers = $users->flatten()->count();
    $totalRoles = $users->count();
    $lguCount = $users->get('lgu', collect())->count();
    $adminCount = $users->get('admin', collect())->count() + $users->get('super_admin', collect())->count();
    $partnerCount = max(0, $totalUsers - $lguCount - $adminCount);

    $lguPct = $totalUsers > 0 ? round(($lguCount / $totalUsers) * 100) : 0;
    $partnerPct = $totalUsers > 0 ? round(($partnerCount / $totalUsers) * 100) : 0;

    $roleIcons = [
        'super_admin' => 'mdi-account-settings',
        'admin'       => 'mdi-shield-check',
        'lgu'         => 'mdi-city',
        'gov_agency'  => 'mdi-bank',
        'mblrc'       => 'mdi-home-map-marker',
        '39th_ib'     => 'mdi-shield-account',
        'afp'         => 'mdi-shield',
        'japic'       => 'mdi-certificate',
        'pswdo'       => 'mdi-account-heart',
    ];
@endphp

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield">
    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">System Users &amp; Stakeholders</h1>
            <p class="sa-hero-subtitle">Directory of active administrative, military, municipal, and partner agency focal persons</p>
        </div>
        <div class="sa-header-chips">
            <span class="sa-header-chip">
                <i class="mdi mdi-account-group-outline"></i>
                <strong>{{ number_format($totalUsers) }}</strong>
                <span>Users</span>
            </span>
            <span class="sa-header-chip">
                <i class="mdi mdi-shield-account-outline"></i>
                <strong>{{ number_format($totalRoles) }}</strong>
                <span>Roles</span>
            </span>
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <span>{{ now()->format('M d, Y') }}</span>
            </span>
        </div>
    </div>

    {{-- Top Metrics Overview (4 Pillars) --}}
    <div class="sa-stat-grid">
        <div class="sa-stat-card sa-card-accent-primary">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-primary">
                        <i class="mdi mdi-account-group"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-primary">Directory</span>
                </div>
                <div class="sa-stat-title">Total System Users</div>
                <div class="sa-stat-number" style="color: var(--sa-primary);">{{ number_format($totalUsers) }}</div>
                <div class="sa-stat-hint">Registered stakeholder accounts</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-primary" style="width: {{ $totalUsers > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-royal">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-royal">
                        <i class="mdi mdi-shield-account"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-royal">Access Tiers</span>
                </div>
                <div class="sa-stat-title">Stakeholder Roles</div>
                <div class="sa-stat-number" style="color: var(--sa-royal);">{{ number_format($totalRoles) }}</div>
                <div class="sa-stat-hint">{{ number_format($adminCount) }} administrative accounts</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-royal" style="width: {{ $totalRoles > 0 ? 100 : 0 }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-sky">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-sky">
                        <i class="mdi mdi-city"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-sky">{{ $lguPct }}% of users</span>
                </div>
                <div class="sa-stat-title">Municipal / Local Government Unit Users</div>
                <div class="sa-stat-number" style="color: var(--sa-sky);">{{ number_format($lguCount) }}</div>
                <div class="sa-stat-hint">Department of the Interior and Local Government &amp; Retooled Community Support Program focal coordinators</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-sky" style="width: {{ $lguPct }}%;"></div>
            </div>
        </div>

        <div class="sa-stat-card sa-card-accent-amber">
            <div>
                <div class="sa-stat-header">
                    <div class="sa-stat-icon-wrap sa-icon-amber">
                        <i class="mdi mdi-domain"></i>
                    </div>
                    <span class="sa-stat-badge sa-badge-amber">{{ $partnerPct }}% of users</span>
                </div>
                <div class="sa-stat-title">Partner Agencies &amp; Units</div>
                <div class="sa-stat-number" style="color: var(--sa-amber);">{{ number_format($partnerCount) }}</div>
                <div class="sa-stat-hint">Line agencies, Armed Forces of the Philippines, Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee &amp; Provincial Social Welfare and Development Office</div>
            </div>
            <div class="sa-stat-progress-bar">
                <div class="sa-stat-progress-fill sa-fill-amber" style="width: {{ $partnerPct }}%;"></div>
            </div>
        </div>
    </div>

    {{-- Stakeholder Directory Card --}}
    <div class="sa-card mb-0">
        <div class="sa-card-header">
            <div class="sa-card-header-left">
                <div class="sa-card-header-icon">
                    <i class="mdi mdi-account-multiple-check"></i>
                </div>
                <div>
                    <h3 class="sa-card-title">System Stakeholder Directory</h3>
                    <p class="sa-card-subtitle">Filter by stakeholder role, full name, username handle, or assigned station</p>
                </div>
            </div>

            <div class="sa-search-box" style="width: 320px;">
                <i class="mdi mdi-magnify"></i>
                <input type="text" id="userFilterInput" placeholder="Search by name, handle, or agency..." autocomplete="off">
            </div>
        </div>

        <div class="sa-card-body">
            {{-- Role Filter Pills --}}
            <div class="users-role-pills">
                <button type="button" class="role-pill-btn active" data-filter-role="all">
                    All Stakeholders ({{ $totalUsers }})
                </button>
                @foreach ($users as $role => $group)
                    @php
                        $roleLabel = config("shield.roles.$role.label", ucwords(str_replace('_', ' ', $role)));
                    @endphp
                    <button type="button" class="role-pill-btn" data-filter-role="{{ $role }}">
                        {{ $roleLabel }} ({{ $group->count() }})
                    </button>
                @endforeach
            </div>

            {{-- Role Groups --}}
            <div class="users-role-groups" id="usersDirectoryContainer">
                @forelse ($users as $role => $group)
                    @php
                        $roleLabel = config("shield.roles.$role.label", ucwords(str_replace('_', ' ', $role)));
                        $icon = $roleIcons[$role] ?? 'mdi-account-outline';
                    @endphp
                    <div class="users-role-section role-search-group" data-role-key="{{ $role }}" data-role-name="{{ strtolower($roleLabel) }}">
                        <div class="users-role-header">
                            <div class="users-role-title-wrap">
                                <div class="users-role-icon">
                                    <i class="mdi {{ $icon }}"></i>
                                </div>
                                <div>
                                    <h4 class="users-role-name">{{ $roleLabel }}</h4>
                                    <div class="users-role-sub">SHIELD Operational Stakeholder Group</div>
                                </div>
                            </div>
                            <span class="sa-stat-badge sa-badge-primary">{{ $group->count() }} {{ Str::plural('User', $group->count()) }}</span>
                        </div>

                        <div class="users-cards-grid">
                            @foreach ($group as $u)
                                @php
                                    $station = $u->municipality?->name ?? $u->govAgency?->name ?? $u->govAgency?->acronym ?? '';
                                    $initials = collect(explode(' ', $u->name))->map(fn ($s) => mb_substr($s, 0, 1))->take(2)->implode('');
                                @endphp
                                <div class="user-item-wrapper" data-user-text="{{ strtolower($u->name . ' ' . $u->username . ' ' . $station . ' ' . $roleLabel) }}">
                                    <div class="user-item-card">
                                        <div class="user-main-info">
                                            <div class="user-avatar-circle" title="{{ $u->name }}">
                                                {{ strtoupper($initials ?: 'U') }}
                                            </div>
                                            <div class="user-details-wrap">
                                                <h5 class="user-display-name" title="{{ $u->name }}">{{ $u->name }}</h5>
                                                <p class="user-username-handle">{{ '@'.$u->username }}</p>
                                                @if ($station)
                                                    <div class="user-station-line" title="{{ $station }}">
                                                        <i class="mdi mdi-map-marker-outline"></i>
                                                        <span class="text-truncate">{{ $station }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        <a href="{{ route('chat.index') }}" class="users-chat-btn" title="Message {{ $u->name }}">
                                            <i class="mdi mdi-comment-text-outline"></i>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="sa-empty-state">
                        <div class="sa-empty-icon"><i class="mdi mdi-account-off-outline"></i></div>
                        <div class="sa-empty-title">No Users Registered</div>
                        <p class="sa-empty-subtitle">No system stakeholder accounts are currently available.</p>
                    </div>
                @endforelse
            </div>

            <div class="sa-empty-state d-none" id="usersEmptyState">
                <div class="sa-empty-icon"><i class="mdi mdi-magnify"></i></div>
                <div class="sa-empty-title">No Matching Stakeholders</div>
                <p class="sa-empty-subtitle">Try another name, handle, agency, or role filter.</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const filterInput = document.getElementById('userFilterInput');
        const roleGroups = document.querySelectorAll('.role-search-group');
        const rolePills = document.querySelectorAll('.role-pill-btn');
        const emptyState = document.getElementById('usersEmptyState');

        let activeRoleFilter = 'all';

        function applyFilters() {
            const term = (filterInput ? filterInput.value : '').toLowerCase().trim();
            let visibleGroups = 0;

            roleGroups.forEach(function (group) {
                const groupRole = group.getAttribute('data-role-key');
                const matchesRole = (activeRoleFilter === 'all' || activeRoleFilter === groupRole);

                if (!matchesRole) {
                    group.classList.add('d-none');
                    return;
                }

                let visibleCount = 0;
                const itemsInGroup = group.querySelectorAll('.user-item-wrapper');

                itemsInGroup.forEach(function (item) {
                    const text = item.getAttribute('data-user-text') || '';
                    const match = !term || text.includes(term);
                    item.classList.toggle('d-none', !match);
                    if (match) visibleCount++;
                });

                const showGroup = visibleCount > 0;
                group.classList.toggle('d-none', !showGroup);
                if (showGroup) visibleGroups++;
            });

            if (emptyState) {
                emptyState.classList.toggle('d-none', visibleGroups > 0 || roleGroups.length === 0);
            }
        }

        if (filterInput) {
            filterInput.addEventListener('input', applyFilters);
        }

        rolePills.forEach(function (pill) {
            pill.addEventListener('click', function () {
                rolePills.forEach((p) => p.classList.remove('active'));
                pill.classList.add('active');
                activeRoleFilter = pill.getAttribute('data-filter-role');
                applyFilters();
            });
        });
    });
</script>
@endpush
