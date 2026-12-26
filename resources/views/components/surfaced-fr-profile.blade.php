@props([
    'record',
    'progressTimeline',
    'informationHeading' => 'Approved Surfacing Information',
    'showStatusTiles' => true,
])

@once
@push('styles')
<style>
    .fr-profile-container {
        width: 100%;
        max-width: 100%;
        margin: 0 auto;
        padding-bottom: 2rem;
    }
    .module-nav-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        padding: 0.65rem 1.15rem;
        margin-bottom: 1.15rem;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }
    .module-back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        color: #334155;
        font-size: 0.8125rem;
        font-weight: 700;
        padding: 0.4rem 0.85rem;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        text-decoration: none !important;
        transition: all 0.18s ease;
    }
    .module-back-link:hover {
        background: #eef4fc;
        border-color: rgba(11, 77, 162, 0.3);
        color: #002858;
        transform: translateX(-2px);
    }
    .module-back-link i {
        font-size: 1.1rem;
    }
    .module-breadcrumb {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.8125rem;
        color: #64748b;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .module-breadcrumb a {
        color: #475569;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.15s ease;
    }
    .module-breadcrumb a:hover {
        color: #0b4da2;
    }
    .module-breadcrumb .active {
        color: #002858;
        font-weight: 700;
    }
    .module-breadcrumb .separator {
        color: #cbd5e1;
        font-size: 0.75rem;
    }

    /* Profile Hero (ALLSHIELD Crest Executive Style) */
    .profile-hero {
        background: linear-gradient(135deg, #ffffff 0%, #f8fbff 68%, #fffaf0 100%);
        border: 1.5px solid #cbd5e1;
        border-left: 4px solid #002858;
        border-radius: 16px;
        color: #0f172a;
        padding: 1.25rem 1.5rem;
        margin-bottom: 1.25rem;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08);
    }
    .hero-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .hero-main {
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 0;
    }
    .hero-icon-box {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 50px;
        height: 50px;
        flex: 0 0 50px;
        border-radius: 13px;
        background: linear-gradient(135deg, #eef4fc 0%, #dbeafe 100%);
        border: 1.5px solid rgba(11, 77, 162, 0.22);
        color: #002858;
        font-size: 1.45rem;
    }
    .hero-eyebrow {
        color: #b45309;
        font-size: 0.6875rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 0.15rem;
    }
    .profile-hero h1 {
        color: #0f172a;
        font-size: 1.38rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        margin-bottom: 0.15rem;
        line-height: 1.25;
    }
    .profile-hero p {
        color: #475569;
        font-size: 0.82rem;
        margin: 0;
    }
    .hero-badges {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        flex-wrap: wrap;
    }
    .hero-ref-badge, .hero-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        border-radius: 9999px;
        padding: 0.42rem 0.9rem;
        font-size: 0.8rem;
        font-weight: 700;
    }
    .hero-ref-badge {
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.24);
        color: #002858;
    }
    .hero-status-pill {
        background: linear-gradient(135deg, #002858, #0b4da2);
        border: 1px solid #002858;
        color: #ffffff;
        box-shadow: 0 4px 12px -4px rgba(0, 40, 88, 0.35);
    }

    /* Cards */
    .profile-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08);
        overflow: hidden;
    }
    .profile-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1rem 1.35rem;
        border-bottom: 1px solid #cbd5e1;
        background: #ffffff;
    }
    .profile-card-header h2, .profile-card-header h3 {
        color: #0f172a;
        font-size: 0.95rem;
        font-weight: 800;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.55rem;
    }
    .profile-card-header i {
        color: #002858;
        font-size: 1.2rem;
    }
    .profile-card-body {
        padding: 1.25rem 1.35rem;
        background: #f8fafc;
    }

    /* Info Tile Grid */
    .info-tile-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.85rem;
    }
    .info-tile {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        padding: 0.85rem 1.05rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .info-tile:hover {
        border-color: #0b4da2;
        box-shadow: 0 6px 14px -6px rgba(11, 77, 162, 0.18);
    }
    .info-tile.full-width {
        grid-column: 1 / -1;
    }
    .info-tile-label {
        display: flex;
        align-items: center;
        gap: 0.35rem;
        color: #475569;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        margin-bottom: 0.32rem;
    }
    .info-tile-value {
        color: #0f172a;
        font-size: 0.9rem;
        font-weight: 700;
        line-height: 1.4;
        margin: 0;
        overflow-wrap: anywhere;
    }
    .badge-pill-status {
        display: inline-flex;
        align-items: center;
        padding: 0.24rem 0.72rem;
        border-radius: 9999px;
        font-size: 0.74rem;
        font-weight: 700;
    }
    .badge-pill-yes {
        background: #ecfdf5;
        border: 1px solid rgba(5, 150, 105, 0.28);
        color: #047857;
    }
    .badge-pill-no {
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        color: #475569;
    }
    .badge-pill-cdr {
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.24);
        color: #002858;
    }
    .badge-pill-case {
        max-width: 100%;
        border-radius: 10px;
        line-height: 1.3;
        white-space: normal;
        overflow-wrap: anywhere;
        background: #e0f2fe;
        border: 1px solid #bae6fd;
        color: #0369a1;
    }

    /* Workflow Tiles */
    .workflow-tile-list {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.9rem;
    }
    .workflow-tile {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        padding: 1rem 1.15rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        transition: all 0.18s ease;
        display: block;
        min-width: 0;
        overflow-wrap: anywhere;
    }
    .workflow-tile:hover {
        background: #ffffff;
        border-color: #0b4da2;
        transform: translateY(-2px);
        box-shadow: 0 8px 18px -6px rgba(11, 77, 162, 0.2);
    }
    .workflow-tile strong, .workflow-tile span {
        display: block;
    }
    .workflow-tile strong {
        font-size: 0.875rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 0.25rem;
    }
    .workflow-tile span {
        font-size: 0.77rem;
        color: #475569;
    }
    .profile-footer-actions {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-top: 1.25rem;
        flex-wrap: wrap;
    }
    .btn-action-primary, .btn-action-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        font-size: 0.8125rem;
        font-weight: 700;
        padding: 0.58rem 1.2rem;
        border-radius: 10px;
        text-decoration: none !important;
        transition: all 0.18s ease;
    }
    .btn-action-primary {
        background: linear-gradient(135deg, #002858, #0b4da2);
        border: 1px solid #002858;
        color: #ffffff;
        box-shadow: 0 4px 12px -4px rgba(0, 40, 88, 0.36);
    }
    .btn-action-primary:hover {
        filter: brightness(1.06);
        color: #ffffff;
        transform: translateY(-1px);
    }
    .btn-action-secondary {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        color: #334155;
    }
    .btn-action-secondary:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .history-card-item {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 12px;
        padding: 0.95rem 1.15rem;
        display: flex;
        gap: 0.85rem;
        align-items: center;
    }
    .history-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        border-radius: 10px;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.18);
        color: #002858;
        font-size: 1.15rem;
    }
    @media(max-width:991px){
        .info-tile-grid, .workflow-tile-list {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media(max-width:767px){
        .info-tile-grid, .workflow-tile-list {
            grid-template-columns: 1fr;
        }
        .profile-hero {
            padding: 1.15rem;
        }
        .hero-top-row {
            flex-direction: column;
            align-items: flex-start;
        }
        .profile-card-body {
            padding: 1rem;
        }
        .profile-footer-actions {
            flex-direction: column;
        }
        .btn-action-primary, .btn-action-secondary {
            width: 100%;
        }
    }
</style>
@endpush
@endonce

<header class="profile-hero">
    <div class="hero-top-row">
        <div class="hero-main">
            <div class="hero-icon-box">
                <i class="mdi mdi-account-card-details" aria-hidden="true"></i>
            </div>
            <div>
                <div class="hero-eyebrow">Surfaced Former Rebel Profile</div>
                <h1>{{ $record->display_name }}</h1>
            </div>
        </div>
        <div class="hero-badges">
            <div class="hero-ref-badge">
                <i class="mdi mdi-shield-check"></i>
                <span>{{ $record->reference_number }}</span>
            </div>
            {{ $heroActions ?? '' }}
        </div>
    </div>
</header>

<section class="profile-card mb-4" aria-labelledby="surfacing-details-heading">
    <div class="profile-card-header">
        <h2 id="surfacing-details-heading">
            <i class="mdi mdi-account-card-details text-primary"></i>
            <span>{{ $informationHeading }}</span>
        </h2>
    </div>
    <div class="profile-card-body">
        <dl class="info-tile-grid mb-0">
            @foreach([
                ['First name', $record->first_name],
                ['Last name', $record->last_name],
                ['Former Rebel category', $record->category->value.($record->other_category_specification ? ' — '.$record->other_category_specification : '')],
                ['Date of surfacing', $record->surfaced_at->format('F d, Y')],
                ['Province', $record->province],
                ['Municipality', $record->municipality?->name ?? 'Not provided'],
                ['Barangay', $record->barangay?->name ?? 'Not provided'],
                ['Specific location', $record->specific_location ?: 'Not provided'],
            ] as [$label, $value])
                <div class="info-tile">
                    <dt class="info-tile-label">{{ $label }}</dt>
                    <dd class="info-tile-value">{{ $value }}</dd>
                </div>
            @endforeach
            <div class="info-tile">
                <dt class="info-tile-label">Possessed firearms</dt>
                <dd class="info-tile-value">
                    <span class="badge-pill-status {{ $record->possessed_firearms ? 'badge-pill-yes' : 'badge-pill-no' }}">
                        {{ $record->possessed_firearms ? 'Yes' : 'No' }}
                    </span>
                </dd>
            </div>
            @if($showStatusTiles)
                <div class="info-tile">
                    <dt class="info-tile-label">Custodial Debriefing Report status</dt>
                    <dd class="info-tile-value">
                        <span class="badge-pill-status badge-pill-cdr">{{ $record->cdr_status }}</span>
                    </dd>
                </div>
                <div class="info-tile">
                    <dt class="info-tile-label">Overall case status</dt>
                    <dd class="info-tile-value">
                        @php
                            $feaPhase = collect($progressTimeline)->firstWhere('key', 'fea');
                            $caseStatus = $record->profileCaseStatus(($feaPhase['state'] ?? null) === 'completed');
                            $caseStatusLabel = \App\Models\Ib39SurfacedFormerRebel::caseStatusLabel($caseStatus);
                        @endphp
                        <span class="badge-pill-status badge-pill-case">
                            <span aria-hidden="true" title="{{ $caseStatusLabel }}">{{ $caseStatus }}</span>
                            <span class="sr-only">{{ $caseStatusLabel }}</span>
                        </span>
                    </dd>
                </div>
            @endif
            <div class="info-tile">
                <dt class="info-tile-label">Created date</dt>
                <dd class="info-tile-value">{{ $record->created_at->format('F d, Y · h:i A') }}</dd>
            </div>
            <div class="info-tile full-width">
                <dt class="info-tile-label">Initial remarks</dt>
                <dd class="info-tile-value">{{ $record->initial_remarks ?: 'No initial remarks recorded.' }}</dd>
            </div>
        </dl>
    </div>
</section>

@if($record->cancellation)
    <div class="alert alert-warning" role="status">
        <strong>Cancelled {{ $record->cancellation->cancelled_at->format('F d, Y h:i A') }}</strong>
        <div>Previous status: {{ \App\Models\Ib39SurfacedFormerRebel::caseStatusLabel($record->cancellation->previous_overall_status) }}</div>
        <div>Reason: {{ $record->cancellation->reason }}</div>
    </div>
@endif

