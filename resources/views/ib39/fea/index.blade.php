@extends('layouts.skydash-v')
@section('title', 'Firearms, Explosives, and Ammunition Processing')
@section('heading', 'Firearms, Explosives, and Ammunition Processing')

@push('styles')
<style>
    .fea-index-container {
        max-width: 100%;
        margin: 0 auto;
        padding-bottom: 2rem;
    }



    /* ALLSHIELD Crest Executive Hero Banner */
    .fea-hero {
        background: linear-gradient(135deg, #ffffff 0%, #f8fbff 68%, #fffaf0 100%) !important;
        border: 1.5px solid #cbd5e1 !important;
        border-left: 4px solid #002858 !important;
        border-radius: 16px !important;
        color: #0f172a !important;
        padding: 1.35rem 1.75rem !important;
        margin-bottom: 1.35rem !important;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08) !important;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1.25rem;
        position: relative !important;
        overflow: hidden !important;
    }
    .fea-hero::after {
        display: none;
    }
    .hero-main {
        display: flex;
        align-items: center;
        gap: 1.15rem;
        min-width: 0;
        position: relative;
        z-index: 1;
    }
    .hero-icon-box {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        flex: 0 0 52px;
        border-radius: 14px;
        background: #eef4fc;
        border: 1.5px solid rgba(11, 77, 162, 0.2);
        color: #002858;
        font-size: 1.5rem;
        box-shadow: 0 2px 8px rgba(0, 40, 88, 0.08);
    }
    .hero-eyebrow {
        color: #d98200;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 0.2rem;
    }
    .fea-hero h2 {
        color: #0f172a !important;
        font-size: 1.35rem !important;
        font-weight: 800 !important;
        letter-spacing: -0.02em !important;
        margin: 0 0 0.2rem 0 !important;
        line-height: 1.25 !important;
    }
    .fea-hero p {
        font-size: 0.85rem !important;
        color: #475569 !important;
        margin: 0 !important;
        font-weight: 500 !important;
        max-width: 700px;
        line-height: 1.45;
    }
    .hero-stats-group {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
        position: relative;
        z-index: 1;
    }
    .hero-stat-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 11px;
        padding: 0.55rem 0.95rem;
        min-height: 44px;
        display: flex;
        align-items: center;
        gap: 0.65rem;
        color: #0f172a;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }
    .hero-stat-card i {
        font-size: 1.25rem;
        color: #0b4da2;
    }
    .hero-stat-info .stat-val {
        font-size: 1.15rem;
        font-weight: 800;
        line-height: 1;
        color: #002858;
    }
    .hero-stat-info .stat-lbl {
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-top: 0.2rem;
    }

    /* Workflow Prerequisite Banner */
    .fea-info-strip {
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.2);
        border-left: 4px solid #002858;
        border-radius: 12px;
        padding: 0.9rem 1.25rem;
        margin-bottom: 1.35rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
    }
    .fea-info-left {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        color: #1e3a5f;
        font-size: 0.825rem;
    }
    .fea-info-left i {
        color: #002858;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .fea-info-left strong {
        color: #002858;
        font-weight: 750;
    }

    /* Modern Table Card */
    .fea-card {
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.06);
        background: #ffffff;
        margin-bottom: 1.5rem;
    }
    .fea-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        padding: 1.15rem 1.5rem;
        border-bottom: 1px solid #cbd5e1;
        background: #f8fafc;
        border-top-left-radius: 14px;
        border-top-right-radius: 14px;
    }
    .fea-card-title {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.65rem;
        min-width: 0;
    }
    .fea-card-title h3 {
        color: #0f172a;
        font-size: 0.96rem;
        font-weight: 800;
        margin: 0;
    }
    .fea-card-badge {
        white-space: nowrap;
        background: #eef4fc;
        color: #002858;
        font-size: 0.72rem;
        font-weight: 800;
        padding: 0.22rem 0.68rem;
        border-radius: 9999px;
        border: 1px solid rgba(11, 77, 162, 0.22);
    }
    .fea-filter-box {
        position: relative;
        flex: 0 1 17rem;
        min-width: 0;
        max-width: 100%;
    }
    .fea-filter-box i {
        position: absolute;
        left: 0.85rem;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 1rem;
    }
    .fea-filter-input {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        color: #0f172a;
        font-size: 0.84rem;
        padding: 0.5rem 0.85rem 0.5rem 2.25rem;
        width: 100%;
        transition: all 0.16s ease;
    }
    .fea-filter-input:focus {
        border-color: #0b4da2;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.14);
        outline: 0;
    }

    /* Table Styling */
    .fea-table {
        margin: 0;
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .fea-table thead th {
        background: #f8fafc;
        border: 0;
        border-bottom: 1px solid #e2e8f0;
        color: #475569;
        font-size: 0.7rem;
        font-weight: 750;
        letter-spacing: 0.05em;
        padding: 0.85rem 1rem;
        text-transform: uppercase;
        white-space: normal;
    }
    .fea-table tbody tr {
        transition: background-color 0.15s ease;
    }
    .fea-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .fea-table tbody td {
        border-top: 1px solid #f1f5f9;
        color: #334155;
        font-size: 0.8125rem;
        padding: 0.85rem 1rem;
        vertical-align: middle;
    }

    .fea-reference-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.22);
        color: #002858;
        font-weight: 800;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.82rem;
        padding: 0.25rem 0.65rem;
        border-radius: 7px;
        white-space: nowrap;
    }
    .fea-reference-badge i {
        color: #0b4da2;
        font-size: 0.9rem;
    }

    .fea-category-tag {
        display: inline-flex;
        align-items: center;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        color: #1e293b;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 0.25rem 0.6rem;
        border-radius: 6px;
        white-space: nowrap;
    }

    .fea-date-cell {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        color: #475569;
        font-weight: 600;
        font-size: 0.8125rem;
        white-space: nowrap;
    }
    .fea-date-cell i {
        color: #64748b;
        font-size: 0.95rem;
    }

    .fea-area-cell {
        display: flex;
        align-items: flex-start;
        gap: 0.4rem;
        color: #475569;
        font-size: 0.8125rem;
        line-height: 1.35;
        word-break: break-word;
    }
    .fea-area-cell i {
        color: #64748b;
        font-size: 1rem;
        flex-shrink: 0;
        margin-top: 0.05rem;
    }

    .fea-status-pill {
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.72rem;
        font-weight: 750;
        padding: 0.25rem 0.7rem;
        letter-spacing: 0.02em;
        white-space: nowrap;
    }
    .fea-status-pill.pending {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #b45309;
    }
    .fea-status-pill.in-progress {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8;
    }
    .fea-status-pill.completed {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #047857;
    }

    .fea-actions-col {
        min-width: 10rem;
    }
    .btn-fea-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        background: #ffffff;
        border: 1.5px solid #0b4da2;
        border-radius: 9px;
        color: #002858;
        font-size: 0.8125rem;
        font-weight: 700;
        padding: 0.45rem 1rem;
        text-decoration: none !important;
        transition: all 0.18s ease;
        box-shadow: 0 2px 6px rgba(0, 40, 88, 0.06);
    }
    .btn-fea-action:hover {
        background: linear-gradient(135deg, #002858, #0b4da2);
        border-color: #002858;
        color: #ffffff;
        box-shadow: 0 6px 14px -4px rgba(0, 40, 88, 0.38);
        transform: translateY(-1px);
    }
    .btn-fea-action i {
        font-size: 1rem;
    }

    .fea-lock-notice {
        display: flex;
        align-items: flex-start;
        gap: 0.35rem;
        margin-top: 0.45rem;
        background: #fff1f2;
        border: 1px solid #fecdd3;
        border-radius: 7px;
        padding: 0.35rem 0.55rem;
        color: #9f1239;
        font-size: 0.72rem;
        font-weight: 650;
        line-height: 1.35;
    }
    .fea-lock-notice i {
        color: #e11d48;
        font-size: 0.95rem;
        flex-shrink: 0;
        margin-top: 0.05rem;
    }

    .fea-mobile-label {
        display: none;
    }

    @media (max-width: 767.98px) {
        .fea-index-container .fea-hero,
        .fea-card-header,
        .fea-info-strip {
            padding: 1rem !important;
        }
        .fea-index-container .hero-main {
            align-items: flex-start;
            gap: 0.75rem;
        }
        .fea-index-container .hero-icon-box {
            width: 38px;
            height: 38px;
            flex-basis: 38px;
        }
        .fea-hero h2 {
            font-size: 1.15rem !important;
        }
        .fea-filter-box {
            flex-basis: 100%;
        }
        .fea-table,
        .fea-table tbody,
        .fea-table tbody tr,
        .fea-table tbody td {
            display: block;
        }
        .fea-table thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
        }
        .fea-table tbody .fea-row {
            padding: 0.65rem 1rem 1rem;
        }
        .fea-table tbody .fea-row + .fea-row {
            border-top: 1px solid #cbd5e1;
        }
        .fea-table tbody .fea-row td {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(0, 3fr);
            align-items: start;
            justify-items: start;
            gap: 0.5rem;
            padding: 0.35rem 0;
            border: 0;
        }
        .fea-mobile-label {
            display: block;
            color: #475569;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.3;
        }
        .fea-mobile-label::before {
            content: attr(data-label);
        }
        .fea-row .fea-category-tag,
        .fea-row .fea-area-cell,
        .fea-row .fea-date-cell {
            white-space: normal;
            overflow-wrap: anywhere;
            min-width: 0;
        }
        .fea-table tbody .fea-row .fea-actions-col {
            display: block;
            min-width: 0;
            padding-top: 0.65rem;
        }
    }

    /* Empty State */
    .fea-empty-state {
        padding: 4.5rem 1.5rem;
        text-align: center;
    }
    .empty-icon-circle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: #f1f5f9;
        border: 2px dashed #cbd5e1;
        color: #94a3b8;
        font-size: 2.5rem;
        margin-bottom: 1.25rem;
    }
    .fea-empty-state h4 {
        color: #0f172a;
        font-size: 1.1rem;
        font-weight: 800;
        margin-bottom: 0.45rem;
    }
    .fea-empty-state p {
        color: #64748b;
        font-size: 0.84rem;
        max-width: 520px;
        margin: 0 auto;
        line-height: 1.5;
    }

    .fea-footer {
        border-top: 1px solid #e2e8f0;
        padding: 1rem 1.5rem;
        background: #fafbfc;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        border-bottom-left-radius: 16px;
        border-bottom-right-radius: 16px;
    }
</style>
@endpush

@section('content')
<div class="fea-index-container">
    {{-- Standard Unified Hero Banner --}}
    <header class="fea-hero">
        <div class="hero-main">
            <div class="hero-icon-box">
                <i class="mdi mdi-shield" aria-hidden="true"></i>
            </div>
            <div>
                <div class="hero-eyebrow">Armament & Munitions Custody · 39th Infantry Battalion</div>
                <h2>Firearms, Explosives, and Ammunition Processing</h2>
                <p>Preliminary 39th Infantry Battalion queue for surfaced Former Rebel records with a recorded firearms indicator of Yes.</p>
            </div>
        </div>
        <div class="hero-stats-group">
            <div class="hero-stat-card">
                <i class="mdi mdi-format-list-bulleted"></i>
                <div class="hero-stat-info">
                    <div class="stat-val">{{ $processings->total() }}</div>
                    <div class="stat-lbl">In Queue</div>
                </div>
            </div>
            <div class="hero-stat-card">
                <i class="mdi mdi-clock-outline"></i>
                <div class="hero-stat-info">
                    <div class="stat-val">{{ $processings->count() }}</div>
                    <div class="stat-lbl">Active Page</div>
                </div>
            </div>
        </div>
    </header>

    {{-- Prerequisite Guidance Callout --}}
    <div class="fea-info-strip">
        <div class="fea-info-left">
            <i class="mdi mdi-information-outline"></i>
            <div id="feaQueueRequirement">
                {{ $readiness->denialMessage() }}
            </div>
        </div>
        <div>
            <span class="badge" style="background: #eef2ff; color: #4338ca; font-size: 0.72rem; font-weight: 750; padding: 0.35rem 0.65rem; border-radius: 6px;">
                Stage 2 Prerequisite
            </span>
        </div>
    </div>

    {{-- Main Queue Card --}}
    <section class="card fea-card" aria-label="Firearms, Explosives, and Ammunition processing queue">
        <div class="fea-card-header">
            <div class="fea-card-title">
                <i class="mdi mdi-file-document-box text-primary" style="font-size: 1.25rem;"></i>
                <h3>Former Rebel Processing Queue</h3>
                <span class="fea-card-badge">{{ $processings->total() }} {{ \Illuminate\Support\Str::plural('Record', $processings->total()) }}</span>
            </div>
            <form method="GET" action="{{ route('ib39.fea.index') }}" class="d-flex flex-wrap align-items-end gap-2">
                <div class="fea-filter-box">
                    <i class="mdi mdi-magnify" aria-hidden="true"></i>
                    <input type="search" id="feaQueueSearch" name="search" value="{{ $search }}" maxlength="100"
                           class="fea-filter-input" placeholder="Search reference, area, category..." aria-label="Search processing queue">
                </div>
                <div>
                    <label for="fea-year" class="mb-1">Year</label>
                    <select id="fea-year" name="year" class="form-select" title="Recorded processing creation year">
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
                <a href="{{ route('ib39.fea.index') }}" class="btn btn-light border">Reset Filters</a>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table fea-table" id="feaTable" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader" style="width: 140px;">Former Rebel Reference</th>
                        <th scope="col" role="columnheader" style="width: 140px;">Category</th>
                        <th scope="col" role="columnheader" style="width: 130px;">Surfacing Date</th>
                        <th scope="col" role="columnheader">Surfacing Area</th>
                        <th scope="col" role="columnheader" style="width: 140px;">Processing Status</th>
                        <th scope="col" role="columnheader" style="width: 11rem;">Action</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                @forelse($processings as $fea)
                    @php
                        $record = $fea->surfacedFormerRebel;
                        $statusVal = $fea->overallStatus()->value;
                        $statusClass = match(strtolower($statusVal)) {
                            'completed' => 'completed',
                            'in progress', 'ongoing' => 'in-progress',
                            default => 'pending',
                        };
                        $isReady = $readinessByProcessing[$fea->id] ?? false;
                    @endphp
                    <tr class="fea-row" role="row">
                        <td role="cell">
                            <span class="fea-mobile-label" data-label="Former Rebel Reference" aria-hidden="true"></span>
                            <span class="fea-reference-badge">
                                <i class="mdi mdi-pound"></i>
                                <span class="search-ref">{{ $record->reference_number }}</span>
                            </span>
                        </td>
                        <td role="cell">
                            <span class="fea-mobile-label" data-label="Category" aria-hidden="true"></span>
                            <span class="fea-category-tag search-cat">{{ $record->category->value }}</span>
                        </td>
                        <td role="cell">
                            <span class="fea-mobile-label" data-label="Surfacing Date" aria-hidden="true"></span>
                            <div class="fea-date-cell">
                                <i class="mdi mdi-calendar"></i>
                                <span>{{ $record->surfaced_at->format('M d, Y') }}</span>
                            </div>
                        </td>
                        <td role="cell">
                            <span class="fea-mobile-label" data-label="Surfacing Area" aria-hidden="true"></span>
                            <div class="fea-area-cell search-area">
                                <i class="mdi mdi-map-marker"></i>
                                <span>{{ $record->barangay?->name ? $record->barangay->name.', ' : '' }}{{ $record->municipality->name }}, {{ $record->province }}</span>
                            </div>
                        </td>
                        <td role="cell">
                            <span class="fea-mobile-label" data-label="Processing Status" aria-hidden="true"></span>
                            <span class="fea-status-pill {{ $statusClass }}">
                                @if($statusClass === 'completed')
                                    <i class="mdi mdi-check-circle"></i>
                                @elseif($statusClass === 'in-progress')
                                    <i class="mdi mdi-clock"></i>
                                @else
                                    <i class="mdi mdi-clock-outline"></i>
                                @endif
                                <span>{{ $statusVal }}</span>
                            </span>
                        </td>
                        <td class="fea-actions-col" role="cell">
                            <a class="btn-fea-action" href="{{ route('ib39.fea.show', $fea) }}"
                               aria-label="View Firearms, Explosives, and Ammunition Record {{ $record->reference_number }}"
                               @unless($isReady) aria-describedby="feaQueueRequirement" @endunless>
                                <i class="mdi mdi-file-document-box-outline" aria-hidden="true"></i>
                                <span>View record</span>
                            </a>
                            @unless($isReady)
                                <div class="fea-lock-notice">
                                    <i class="mdi mdi-lock"></i>
                                    <span>Enrollment documents required</span>
                                </div>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr role="row">
                        <td colspan="6" class="fea-empty-state" role="cell">
                            <div class="empty-icon-circle">
                                <i class="mdi mdi-shield-check"></i>
                            </div>
                            @if ($search !== null || $year !== null)
                                <h4>No records found matching the selected filters.</h4>
                            @else
                                <h4>No Surfaced Former Rebel Records in Firearms, Explosives, and Ammunition Queue</h4>
                                <p>There are currently no surfaced Former Rebel records with a firearms indicator of "Yes" requiring firearms and explosives custody documentation.</p>
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if($processings->hasPages())
            <div class="fea-footer">
                <div class="text-muted small">
                    Showing {{ $processings->firstItem() }} to {{ $processings->lastItem() }} of {{ $processings->total() }} results
                </div>
                <div>
                    {{ $processings->links() }}
                </div>
            </div>
        @endif
    </section>
</div>
@endsection
