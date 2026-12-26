@extends($layout)
@section('title', 'Implementation Timeline')

@php
    $rows = $timelineData['rows'];
    $current = $timelineData['current'];
    $statusClasses = [
        'not_scheduled' => 'timeline-status-muted',
        'scheduled' => 'timeline-status-scheduled',
        'delayed_no_evidence' => 'timeline-status-red',
        'in_progress' => 'timeline-status-amber',
        'delayed_incomplete_evidence' => 'timeline-status-red',
        'submitted_on_time_pending_review' => 'timeline-status-blue',
        'submitted_late_pending_review' => 'timeline-status-red',
        'revision_required' => 'timeline-status-orange',
        'completed_verified_on_time' => 'timeline-status-green',
        'completed_verified_late' => 'timeline-status-green',
    ];
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<style>
    .rcsp-timeline .sa-page-header h3.font-weight-bold {
        font-size: 1.45rem;
        font-weight: 800;
        color: var(--sa-slate-900);
        letter-spacing: -0.02em;
        line-height: 1.25;
    }
    .rcsp-timeline .timeline-header-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem 0.75rem;
        margin-top: 0.35rem;
    }
    .rcsp-timeline .timeline-muni-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.24rem 0.7rem;
        border-radius: 9999px;
        background: var(--sa-primary-light);
        color: var(--sa-primary);
        border: 1px solid rgba(11, 77, 162, 0.18);
        font-size: 0.78rem;
        font-weight: 700;
    }
    .rcsp-timeline .timeline-range-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.24rem 0.7rem;
        border-radius: 9999px;
        background: #fffbeb;
        color: #92400e;
        border: 1px solid rgba(217, 130, 0, 0.25);
        font-size: 0.76rem;
        font-weight: 600;
    }

    /* Status Palette Tokens */
    .rcsp-timeline .timeline-status-muted { --timeline-color: #64748b; --timeline-soft: #f1f5f9; --timeline-border: #cbd5e1; }
    .rcsp-timeline .timeline-status-scheduled { --timeline-color: #0b4da2; --timeline-soft: #eef4fc; --timeline-border: rgba(11, 77, 162, 0.26); }
    .rcsp-timeline .timeline-status-blue { --timeline-color: #1a6fc4; --timeline-soft: #eff6ff; --timeline-border: rgba(26, 111, 196, 0.28); }
    .rcsp-timeline .timeline-status-amber { --timeline-color: #d98200; --timeline-soft: #fffbeb; --timeline-border: rgba(217, 130, 0, 0.28); }
    .rcsp-timeline .timeline-status-green { --timeline-color: #059669; --timeline-soft: #ecfdf5; --timeline-border: rgba(5, 150, 105, 0.26); }
    .rcsp-timeline .timeline-status-orange { --timeline-color: #c2410c; --timeline-soft: #fff7ed; --timeline-border: rgba(194, 65, 12, 0.25); }
    .rcsp-timeline .timeline-status-red { --timeline-color: #dc2626; --timeline-soft: #fef2f2; --timeline-border: rgba(220, 38, 38, 0.24); }

    .rcsp-timeline .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.25rem 0.68rem;
        background: var(--timeline-soft);
        border: 1px solid var(--timeline-border);
        border-radius: 999px;
        color: var(--timeline-color);
        font-size: 0.73rem;
        font-weight: 700;
        line-height: 1.3;
        white-space: nowrap;
    }
    .rcsp-timeline .status-pill::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--timeline-color);
        flex-shrink: 0;
    }

    /* Legend Toolbar */
    .rcsp-timeline .timeline-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem 0.85rem;
        padding: 0.7rem 0.95rem;
        border-radius: 12px;
        background: var(--sa-slate-50);
        border: 1px solid var(--sa-slate-200);
    }
    .rcsp-timeline .legend-item {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        color: var(--sa-slate-700);
        font-size: 0.76rem;
        font-weight: 600;
    }
    .rcsp-timeline .legend-swatch {
        width: 0.68rem;
        height: 0.68rem;
        border-radius: 999px;
        background: var(--timeline-color);
        box-shadow: 0 0 0 2px var(--timeline-soft);
    }

    /* Gantt Board */
    .rcsp-timeline .gantt-scroll { overflow-x: auto; overscroll-behavior-inline: contain; }
    .rcsp-timeline .gantt-board {
        min-width: max(58rem, calc(23rem + (var(--week-count) * 7rem)));
        border: 1px solid var(--sa-slate-200);
        border-radius: 14px;
        background: #fff;
        overflow: hidden;
    }
    .rcsp-timeline .gantt-board.gantt-board-unscheduled {
        min-width: 100%;
    }
    .rcsp-timeline .gantt-axis,
    .rcsp-timeline .gantt-phase-main {
        display: grid;
        grid-template-columns: 23rem minmax(calc(var(--week-count) * 7rem), 1fr);
    }
    .rcsp-timeline .gantt-board.gantt-board-unscheduled .gantt-phase-main {
        grid-template-columns: 1fr;
    }
    .rcsp-timeline .phase-axis-heading,
    .rcsp-timeline .gantt-phase-summary {
        position: sticky;
        left: 0;
        z-index: 3;
        border-right: 1px solid var(--sa-slate-200);
        background: #fff;
    }
    .rcsp-timeline .gantt-board.gantt-board-unscheduled .gantt-phase-summary {
        position: static;
        border-right: 0;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: 0.75rem 1.5rem;
        padding: 1rem 1.25rem;
    }
    .rcsp-timeline .phase-axis-heading {
        display: flex;
        align-items: center;
        padding: 0.75rem 1.1rem;
        background: var(--sa-slate-50);
        color: var(--sa-slate-600);
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }
    .rcsp-timeline .week-grid {
        display: grid;
        grid-template-columns: repeat(var(--week-count), minmax(7rem, 1fr));
        background: var(--sa-slate-50);
    }
    .rcsp-timeline .week-heading {
        border-left: 1px solid var(--sa-slate-200);
        padding: 0.6rem 0.4rem;
        color: var(--sa-primary);
        text-align: center;
    }
    .rcsp-timeline .week-heading strong { display: block; font-size: 0.75rem; font-weight: 700; }
    .rcsp-timeline .week-heading small { display: block; color: var(--sa-slate-500); font-size: 0.68rem; white-space: nowrap; }

    .rcsp-timeline .gantt-phase { border-top: 1px solid var(--sa-slate-200); transition: background-color 0.15s ease; }
    .rcsp-timeline .gantt-phase:first-child { border-top: 0; }
    .rcsp-timeline .gantt-phase:hover .gantt-phase-summary { background: #fbfdff; }
    .rcsp-timeline .gantt-phase-summary { padding: 0.85rem 1rem; }

    .rcsp-timeline .phase-heading { display: flex; align-items: flex-start; gap: 0.6rem; }
    .rcsp-timeline .phase-heading-actions { display: inline-flex; align-items: center; gap: 0.35rem; flex-shrink: 0; }
    .rcsp-timeline .phase-heading-text { min-width: 0; flex: 1; }
    .rcsp-timeline .phase-name {
        color: var(--sa-primary);
        font-size: 0.9rem;
        font-weight: 700;
        line-height: 1.35;
    }
    .rcsp-timeline .phase-objective-brief {
        display: -webkit-box;
        margin-top: 0.2rem;
        overflow: hidden;
        color: var(--sa-slate-600);
        font-size: 0.76rem;
        line-height: 1.45;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
    }
    .rcsp-timeline .gantt-board.gantt-board-unscheduled .phase-objective-brief {
        -webkit-line-clamp: 3;
    }
    .rcsp-timeline .phase-meta-side {
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }
    .rcsp-timeline .gantt-board.gantt-board-unscheduled .phase-meta-side {
        align-items: flex-end;
        text-align: right;
    }
    .rcsp-timeline .phase-plan {
        margin-top: 0.45rem;
        color: var(--sa-slate-600);
        font-size: 0.75rem;
        font-weight: 500;
        line-height: 1.4;
    }
    .rcsp-timeline .gantt-board.gantt-board-unscheduled .phase-plan {
        margin-top: 0;
    }
    .rcsp-timeline .phase-status-line {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        margin-top: 0.15rem;
    }
    .rcsp-timeline .view-activities-btn {
        flex: 0 0 auto;
        width: 2.05rem;
        height: 2.05rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        padding: 0;
        border: 1px solid var(--sa-slate-200);
        background: #ffffff;
        color: var(--sa-slate-600);
        transition: all 0.18s ease;
    }
    .rcsp-timeline .view-activities-btn:hover {
        background: var(--sa-primary-light);
        border-color: rgba(11, 77, 162, 0.35);
        color: var(--sa-primary);
        transform: translateY(-1px);
    }
    .rcsp-timeline .view-activities-btn[data-timeline-phase-edit] {
        border-color: rgba(11, 77, 162, 0.25);
        color: var(--sa-royal);
        background: #f5f9ff;
    }
    .rcsp-timeline .view-activities-btn[data-timeline-phase-edit]:hover {
        background: var(--sa-primary);
        border-color: var(--sa-primary);
        color: #ffffff;
    }
    .rcsp-timeline .view-activities-btn i { font-size: 1rem; line-height: 1; }

    .rcsp-timeline .week-lane {
        display: grid;
        grid-template-columns: repeat(var(--week-count), minmax(7rem, 1fr));
        align-items: stretch;
        background: #fafcff;
    }
    .rcsp-timeline .week-cell { grid-row: 1; min-height: 5.5rem; border-left: 1px solid #eef2f7; }
    .rcsp-timeline .planned-bar {
        grid-row: 1;
        z-index: 2;
        align-self: center;
        min-height: 2.2rem;
        margin: 0.55rem 0.25rem;
        border-radius: 8px;
        background: var(--timeline-color);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0.3rem 0.6rem;
        font-size: 0.72rem;
        font-weight: 700;
        text-align: center;
        box-shadow: 0 4px 10px -4px rgba(15, 23, 42, 0.35);
        overflow-wrap: anywhere;
    }
    .rcsp-timeline .unscheduled-lane {
        grid-column: 1 / -1;
        grid-row: 1;
        z-index: 2;
        align-self: center;
        justify-self: start;
        margin-left: 1rem;
        padding: 0.25rem 0.7rem;
        border-radius: 999px;
        background: var(--sa-slate-100);
        border: 1px dashed var(--sa-slate-300);
        color: var(--sa-slate-500);
        font-size: 0.74rem;
        font-weight: 600;
    }

    /* Modals */
    .rcsp-timeline .activities-modal-dialog { width: 96vw; max-width: 1600px; padding: 0 1.25rem; box-sizing: border-box; }
    .rcsp-timeline .activities-modal-dialog .modal-content,
    .rcsp-timeline .timeline-phase-modal-dialog .modal-content {
        width: 100%;
        max-height: 88vh;
        max-height: min(88vh, calc(100vh - 2.5rem)) !important;
        display: flex !important;
        flex-direction: column !important;
        border-radius: 18px;
        border: 1px solid var(--sa-slate-200);
        overflow: hidden !important;
        background: #ffffff;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.25);
    }
    .rcsp-timeline .activities-modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        height: auto !important;
        min-height: 0;
        flex-shrink: 0;
        padding: 1.15rem 1.4rem;
        background: linear-gradient(135deg, #ffffff 0%, #f8fbff 70%, #fffaf0 100%);
        border-bottom: 1px solid var(--sa-slate-200);
        position: relative;
    }
    .rcsp-timeline .activities-modal-header::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--sa-primary) 0%, var(--sa-royal) 68%, var(--sa-gold) 100%);
    }
    .rcsp-timeline .activities-modal-title-wrap {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        min-width: 0;
    }
    .rcsp-timeline .activities-modal-heading { min-width: 0; text-align: left; }
    .rcsp-timeline .activities-modal-heading .modal-title {
        color: var(--sa-slate-900) !important;
        font-size: 1.12rem;
        font-weight: 800;
        letter-spacing: -0.015em;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }
    .rcsp-timeline .activities-modal-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        margin-top: 0.32rem;
        padding: 0.2rem 0.65rem;
        border-radius: 9999px;
        background: var(--sa-primary-light);
        border: 1px solid rgba(11, 77, 162, 0.16);
        color: var(--sa-primary);
        font-size: 0.74rem;
        font-weight: 600;
        line-height: 1.25;
    }
    .rcsp-timeline .timeline-modal-close-btn {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: var(--sa-slate-100);
        border: 1px solid var(--sa-slate-200);
        color: var(--sa-slate-600);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .rcsp-timeline .timeline-modal-close-btn:hover {
        background: #fee2e2;
        border-color: #fecaca;
        color: #dc2626;
    }
    .rcsp-timeline .activities-modal-body {
        padding: 1.1rem 1.35rem;
        background: #f8fafc;
        overflow-y: auto;
        flex: 1 1 auto;
    }
    .rcsp-timeline .activities-table-wrap {
        width: 100%;
        overflow-x: auto;
        overscroll-behavior-inline: contain;
        background: #ffffff;
        border: 1px solid var(--sa-slate-200);
        border-radius: 14px;
        box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.06);
    }
    .rcsp-timeline .activities-modal-table { width: 100%; min-width: 1350px; table-layout: fixed; }
    .rcsp-timeline .activities-modal-table th,
    .rcsp-timeline .activities-modal-table td { box-sizing: border-box; padding: 0.85rem 0.78rem; line-height: 1.45; overflow-wrap: anywhere; white-space: normal !important; word-break: normal; vertical-align: top; }
    .rcsp-timeline .activities-modal-table th:last-child,
    .rcsp-timeline .activities-modal-table td:last-child { padding-left: 0.4rem; padding-right: 0.4rem; overflow-wrap: normal; }
    .rcsp-timeline .activities-modal-table td > * { max-width: 100%; min-width: 0; }
    .rcsp-timeline .activities-modal-table th { position: sticky; top: 0; z-index: 2; border-top: 0; border-bottom: 1px solid var(--sa-slate-200); background: #f1f5f9; color: var(--sa-slate-700); font-size: 0.71rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; }
    .rcsp-timeline .activities-modal-table td { border-bottom: 1px solid #f1f5f9; color: var(--sa-slate-700); font-size: 0.8rem; }
    .rcsp-timeline .activities-modal-table tbody tr:hover td { background: #f8fbff; }
    .rcsp-timeline .activities-modal-table tbody tr:last-child td { border-bottom: 0; }
    .rcsp-timeline .activity-text { display: block; min-width: 0; color: var(--sa-slate-900); font-weight: 600; overflow-wrap: anywhere; white-space: normal !important; }
    .rcsp-timeline .activity-result,
    .rcsp-timeline .activity-remarks { display: block; min-width: 0; color: var(--sa-slate-700); overflow-wrap: anywhere; white-space: normal !important; }
    .rcsp-timeline .activity-responsibility {
        display: inline-block;
        max-width: 100%;
        padding: 0.22rem 0.55rem;
        border-radius: 8px;
        background: var(--sa-primary-light);
        border: 1px solid rgba(11, 77, 162, 0.14);
        color: var(--sa-primary);
        font-size: 0.74rem;
        font-weight: 600;
        overflow-wrap: anywhere;
        white-space: normal !important;
    }
    .rcsp-timeline .activity-evidence-filename { display: block; color: var(--sa-slate-900); font-weight: 600; overflow-wrap: anywhere; }
    .rcsp-timeline .activity-state,
    .rcsp-timeline .activity-version { display: block; margin-top: 0.2rem; color: var(--sa-slate-500); font-size: 0.72rem; line-height: 1.35; }
    .rcsp-timeline .activity-date { display: block; font-weight: 500; color: var(--sa-slate-700); white-space: normal !important; }
    .rcsp-timeline .activity-time { display: block; margin-top: 0.15rem; color: var(--sa-slate-500); font-size: 0.72rem; white-space: normal !important; }
    .rcsp-timeline .activity-review-badge { display: inline-flex; align-items: center; gap: 0.32rem; max-width: 100%; padding: 0.28rem 0.6rem; border: 1px solid var(--sa-slate-200); border-radius: 999px; background: var(--sa-slate-100); color: var(--sa-slate-700); font-size: 0.72rem; font-weight: 700; line-height: 1.25; white-space: normal !important; }
    .rcsp-timeline .activity-review-badge::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; flex-shrink: 0; }
    .rcsp-timeline .activity-review-approved { border-color: rgba(5, 150, 105, 0.28); background: #ecfdf5; color: #047857; }
    .rcsp-timeline .activity-review-pending_review { border-color: rgba(26, 111, 196, 0.28); background: #eff6ff; color: var(--sa-royal); }
    .rcsp-timeline .activity-review-revision_required { border-color: rgba(217, 130, 0, 0.3); background: #fffbeb; color: #b45309; }
    .rcsp-timeline .activity-review-no_evidence { border-color: var(--sa-slate-200); background: var(--sa-slate-100); color: var(--sa-slate-600); }
    .rcsp-timeline .activity-actions { display: flex; min-width: 0; flex-direction: column; align-items: stretch; gap: 0.35rem; }
    .rcsp-timeline .activity-actions .btn { width: 100%; margin: 0; padding: 0.3rem 0.45rem; border-radius: 8px; font-size: 0.74rem; font-weight: 600; white-space: normal !important; }
    .rcsp-timeline .file-unavailable { display: block; width: 100%; padding: 0.24rem 0.28rem; border-radius: 7px; background: var(--sa-slate-50); border: 1px dashed var(--sa-slate-200); color: var(--sa-slate-500); font-size: 0.67rem; font-weight: 600; line-height: 1.3; text-align: center; overflow-wrap: normal; word-break: normal; }

    /* History Accordion & Editor Modal */
    .rcsp-timeline .history-toggle {
        cursor: pointer;
        color: var(--sa-primary);
        font-size: 0.96rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }
    .rcsp-timeline .form-label { color: var(--sa-slate-800); font-size: 0.8rem; font-weight: 700; }
    .rcsp-timeline .timeline-phase-modal-header {
        display: grid;
        grid-template-columns: 2.25rem minmax(0, 1fr) 2.25rem;
        align-items: center;
        height: auto !important;
        min-height: 4.25rem;
        flex-shrink: 0;
        padding: 0.95rem 1.25rem;
        background: linear-gradient(135deg, var(--sa-primary), var(--sa-royal));
        color: #fff;
    }
    .rcsp-timeline .timeline-phase-modal-title { grid-column: 2; min-width: 0; text-align: center; }
    .rcsp-timeline .timeline-phase-modal-title .modal-title { color: #fff !important; font-weight: 700; line-height: 1.3; overflow-wrap: anywhere; }
    .rcsp-timeline .timeline-phase-modal-header .btn-close { grid-column: 3; justify-self: end; margin: 0; }
    .rcsp-timeline .timeline-phase-modal-dialog { width: calc(100% - 2rem); max-width: 900px; }
    .rcsp-timeline .timeline-phase-modal-body { padding: 1.25rem 1.4rem; overflow-y: auto; flex: 1 1 auto; }
    .rcsp-timeline .timeline-phase-modal-body textarea { resize: vertical; }
    .rcsp-timeline .activities-modal-dialog .modal-footer,
    .rcsp-timeline .timeline-phase-modal-footer { flex-shrink: 0; padding: 0.85rem 1.4rem; background: var(--sa-slate-50); border-top: 1px solid var(--sa-slate-200); }
    .rcsp-timeline .calculated-duration { min-height: 2.5rem; border: 1.5px solid var(--sa-slate-200); border-radius: 10px; background: var(--sa-slate-50); padding: 0.55rem 0.85rem; color: var(--sa-primary); font-weight: 600; font-size: 0.85rem; }

    @media (max-width: 767.98px) {
        .rcsp-timeline .gantt-scroll { overflow: visible; }
        .rcsp-timeline .gantt-board { min-width: 0; border: 0; background: transparent; }
        .rcsp-timeline .gantt-axis { display: none; }
        .rcsp-timeline .gantt-phase { margin-bottom: 0.75rem; border: 1px solid var(--sa-slate-200); border-radius: 12px; overflow: hidden; background: #fff; }
        .rcsp-timeline .gantt-phase-main { display: block; }
        .rcsp-timeline .gantt-phase-summary { position: static; border-right: 0; display: block; }
        .rcsp-timeline .gantt-board.gantt-board-unscheduled .gantt-phase-summary { display: block; }
        .rcsp-timeline .gantt-board.gantt-board-unscheduled .phase-meta-side { align-items: flex-start; text-align: left; margin-top: 0.55rem; }
        .rcsp-timeline .week-lane { display: none; }
        .rcsp-timeline .phase-objective-brief { -webkit-line-clamp: 3; }
    }
    @media (max-width: 575.98px) {
        .rcsp-timeline .activities-modal-dialog,
        .rcsp-timeline .timeline-phase-modal-dialog { width: calc(100% - 1rem); margin: 0.5rem auto; }
        .rcsp-timeline .activities-modal-header { padding: 0.9rem 1rem; }
        .rcsp-timeline .activities-modal-body { padding: 0.75rem; }
        .rcsp-timeline .timeline-phase-modal-header { grid-template-columns: 2rem minmax(0, 1fr) 2rem; padding: 0.65rem 0.75rem; }
        .rcsp-timeline .activities-modal-heading .modal-title,
        .rcsp-timeline .timeline-phase-modal-title .modal-title { font-size: 1.05rem; }
        .rcsp-timeline .timeline-phase-modal-body { padding: 0.9rem; }
        .rcsp-timeline .timeline-phase-modal-footer { padding: 0.65rem 0.9rem; }
    }
</style>
@endpush

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield rcsp-timeline">
    <div class="sa-page-header">
        <div>
            <h3 class="font-weight-bold mb-1">Implementation Timeline</h3>
            <div class="timeline-header-meta">
                <span class="timeline-muni-pill">
                    <i class="mdi mdi-map-marker-radius"></i>
                    <span>{{ $rcspBarangay->barangay?->name }} · {{ $rcspBarangay->municipality?->name }}</span>
                </span>
                @if ($timelineData['chart'])
                    <span class="timeline-range-pill" data-timeline-range>
                        <i class="mdi mdi-calendar-range"></i>
                        <span>{{ $timelineData['chart']['start']->format('M j, Y') }} – {{ $timelineData['chart']['end']->format('M j, Y') }} · {{ $timelineData['chart']['weekCount'] }} {{ Str::plural('week', $timelineData['chart']['weekCount']) }}</span>
                    </span>
                @endif
            </div>
        </div>
        <div class="sa-header-chips">
            <a href="{{ $backRoute }}" class="sa-btn-clear"><i class="mdi mdi-arrow-left"></i> Back to Retooled Community Support Program Activities</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="sa-card mb-4"><div class="card-body">
        <div class="timeline-legend mb-3" aria-label="Timeline status legend">
            @foreach ([
                ['timeline-status-muted', 'Not scheduled'], ['timeline-status-scheduled', 'Scheduled'],
                ['timeline-status-amber', 'In progress'], ['timeline-status-blue', 'Pending review'],
                ['timeline-status-red', 'Delayed'], ['timeline-status-orange', 'Revision required'],
                ['timeline-status-green', 'Completed and verified'],
            ] as [$class, $label])
                <span class="legend-item {{ $class }}"><span class="legend-swatch"></span>{{ $label }}</span>
            @endforeach
        </div>
        <div class="gantt-scroll" data-week-gantt-scroll>
            <div class="gantt-board {{ $timelineData['chart'] ? '' : 'gantt-board-unscheduled' }}" style="--week-count:{{ max(1, $timelineData['chart']['weekCount'] ?? 1) }}" data-week-gantt>
                @if ($timelineData['chart'])
                    <div class="gantt-axis">
                        <div class="phase-axis-heading">Retooled Community Support Program phase</div>
                        <div class="week-grid" aria-label="Timeline weeks">
                            @foreach ($timelineData['chart']['weeks'] as $week)
                                <div class="week-heading" data-week-number="{{ $week['number'] }}">
                                    <strong>Week {{ $week['number'] }}</strong>
                                    <small>{{ $week['start']->format('M j') }}–{{ $week['end']->format('M j') }}</small>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @foreach ($rows as $row)
                    <section class="gantt-phase {{ $statusClasses[$row['status']['key']] ?? 'timeline-status-muted' }}" data-phase-row="{{ $row['number'] }}">
                        <div class="gantt-phase-main">
                            <div class="gantt-phase-summary">
                                <div class="phase-heading">
                                    <div class="phase-heading-text">
                                        <div class="phase-name">Phase {{ $row['number'] }} – {{ $row['name'] }}</div>
                                        <div class="phase-objective-brief" title="{{ $row['effective_objective'] }}">{{ $row['effective_objective'] }}</div>
                                    </div>
                                    <div class="phase-heading-actions">
                                        <button type="button"
                                                class="btn btn-sm view-activities-btn"
                                                data-timeline-activities-view
                                                data-phase-number="{{ $row['number'] }}"
                                                title="View Phase {{ $row['number'] }} activities"
                                                aria-label="View Phase {{ $row['number'] }} activities">
                                            <i class="mdi mdi-eye-outline" aria-hidden="true"></i>
                                        </button>
                                        @if ($canEdit)
                                            <button type="button"
                                                    class="btn btn-sm view-activities-btn"
                                                    data-timeline-phase-edit
                                                    data-phase-number="{{ $row['number'] }}"
                                                    title="Edit Phase {{ $row['number'] }} schedule"
                                                    aria-label="Edit Phase {{ $row['number'] }} – {{ $row['name'] }} schedule">
                                                <i class="mdi mdi-pencil-outline" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                                <div class="phase-meta-side">
                                    <div class="phase-plan">
                                        @if ($row['schedule'])
                                            {{ $row['schedule']->planned_start_date->format('M j, Y') }}–{{ $row['schedule']->planned_end_date->format('M j, Y') }}<br>
                                            {{ $row['duration_days'] }} {{ Str::plural('day', $row['duration_days']) }} · approximately {{ $row['duration_weeks'] }} {{ Str::plural('week', $row['duration_weeks']) }}
                                        @else
                                            Not scheduled
                                        @endif
                                    </div>
                                    <div class="phase-status-line">
                                        <span class="status-pill">{{ $row['status']['label'] }}</span>
                                    </div>
                                </div>
                            </div>
                            @if ($timelineData['chart'])
                                <div class="week-lane" aria-label="Phase {{ $row['number'] }} planned schedule">
                                    @foreach ($timelineData['chart']['weeks'] as $week)
                                        <span class="week-cell" style="grid-column:{{ $week['number'] }}" aria-hidden="true"></span>
                                    @endforeach
                                    @if ($row['week_start'] !== null)
                                        <span class="planned-bar" style="grid-column:{{ $row['week_start'] }} / span {{ $row['week_span'] }}" title="{{ $row['status']['label'] }}" aria-label="{{ $row['status']['label'] }}"></span>
                                    @else
                                        <span class="unscheduled-lane">Not scheduled</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </div></div>

    @php
        $activitiesModalData = $rows->mapWithKeys(fn (array $row): array => [
            (string) $row['number'] => [
                'number' => $row['number'],
                'name' => $row['name'],
                'status' => $row['status']['label'],
                'manageUrl' => $canEdit && (int) $row['number'] === (int) $rcspBarangay->current_phase
                    ? route('lgu.monitoring.show', ['rcspBarangay' => $rcspBarangay, 'phase' => $row['number']])
                    : null,
                'activities' => $row['activities']->map(fn (array $activity): array => [
                    'name' => $activity['name'],
                    'expectedResult' => $activity['expected_result'],
                    'responsibleOfficePerson' => $activity['responsible_office_person'],
                    'evidence' => $activity['filename'] ?: 'No evidence submitted',
                    'evidenceState' => $activity['status']['label'],
                    'evidenceStatusKey' => $activity['status']['key'],
                    'submittedDate' => $activity['submitted_at']?->format('M j, Y') ?? 'Not submitted',
                    'submittedTime' => $activity['submitted_at']?->format('g:i A'),
                    'reviewStatus' => $activity['review_status'] ? Str::headline($activity['review_status']) : 'Not reviewed',
                    'reviewedDate' => $activity['reviewed_at']?->format('M j, Y') ?? 'Not yet reviewed',
                    'reviewedTime' => $activity['reviewed_at']?->format('g:i A'),
                    'remarks' => $activity['reviewer_remarks'] ?: 'No reviewer remarks',
                    'version' => $activity['version'],
                    'fileAvailable' => $activity['file_available'],
                    'previewUrl' => $activity['file_available'] ? route('rcsp.evidence', $activity['form']) : null,
                    'downloadUrl' => $activity['file_available'] ? route('rcsp.evidence', $activity['form']) : null,
                ])->values(),
            ],
        ]);
    @endphp
    <script type="application/json" id="timelineActivitiesData">{!! json_encode($activitiesModalData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
    <div class="modal fade" id="timelineActivitiesModal" tabindex="-1" aria-labelledby="timelineActivitiesTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable activities-modal-dialog">
            <div class="modal-content">
                <div class="modal-header activities-modal-header">
                    <div class="activities-modal-title-wrap">
                        <div class="clean-modal-icon">
                            <i class="mdi mdi-clipboard-text-outline"></i>
                        </div>
                        <div class="activities-modal-heading">
                            <h4 class="modal-title mb-0" id="timelineActivitiesTitle">Phase Activities</h4>
                            <small class="activities-modal-status-badge" id="timelineActivitiesStatus"></small>
                        </div>
                    </div>
                    <button type="button" class="timeline-modal-close-btn" data-bs-dismiss="modal" aria-label="Close phase activities">
                        <i class="mdi mdi-close"></i>
                    </button>
                </div>
                <div class="modal-body activities-modal-body">
                    <div class="activities-table-wrap" tabindex="0" role="region" aria-label="Phase activities table; scroll horizontally on smaller screens">
                        <table class="table table-hover mb-0 activities-modal-table">
                            <colgroup>
                                <col style="width: 16%">
                                <col style="width: 15%">
                                <col style="width: 12%">
                                <col style="width: 13%">
                                <col style="width: 9%">
                                <col style="width: 9%">
                                <col style="width: 9%">
                                <col style="width: 11%">
                                <col style="width: 6%">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th scope="col">Activity</th>
                                    <th scope="col">Expected Result/Output</th>
                                    <th scope="col">Office/Person Responsible</th>
                                    <th scope="col">Evidence</th>
                                    <th scope="col">Submitted</th>
                                    <th scope="col">Review Status</th>
                                    <th scope="col">Reviewed</th>
                                    <th scope="col">Reviewer Remarks</th>
                                    <th scope="col">Action</th>
                                </tr>
                            </thead>
                            <tbody id="timelineActivitiesBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer justify-content-end clean-modal-footer">
                    <a class="sa-header-btn-primary d-none" id="timelineManageEvidence" href="#">Manage activity evidence</a>
                    <button type="button" class="sa-btn-clear" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @if ($canEdit)
        @php
            $editorSchedule = $editPhase['schedule'] ?? null;
            $editorPhaseNumber = old('phase_number', $editPhase['number'] ?? '');
            $phaseEditorData = $rows->mapWithKeys(fn (array $row): array => [
                (string) $row['number'] => [
                    'number' => $row['number'], 'name' => $row['name'],
                    'suggestedTimeline' => $row['suggested_timeline'],
                    'officialObjective' => $row['objective'], 'objective' => $row['effective_objective'],
                    'plannedStart' => $row['schedule']?->planned_start_date?->format('Y-m-d'),
                    'plannedEnd' => $row['schedule']?->planned_end_date?->format('Y-m-d'),
                    'implementationNote' => $row['schedule']?->implementation_note,
                    'hasSchedule' => $row['schedule'] !== null,
                ],
            ]);
        @endphp
        <script type="application/json" id="timelinePhaseEditorData">{!! json_encode($phaseEditorData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
        <div class="modal fade" id="timelinePhaseEditorModal" tabindex="-1" aria-labelledby="timelinePhaseEditorTitle" aria-hidden="true" data-validation-reopen="{{ $errors->any() && $editPhase ? 'true' : 'false' }}">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable timeline-phase-modal-dialog">
                <div class="modal-content">
                    <div class="modal-header timeline-phase-modal-header">
                        <div class="timeline-phase-modal-title">
                            <h4 class="modal-title mb-0" id="timelinePhaseEditorTitle">{{ $editPhase ? 'Edit Phase '.$editPhase['number'].' – '.$editPhase['name'] : 'Edit Retooled Community Support Program Phase' }}</h4>
                            <small class="text-white-50" id="timelinePhaseEditorGuidance">@if ($editPhase) Official suggested timeline: {{ $editPhase['suggested_timeline'] }} @endif</small>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close timeline phase editor"></button>
                    </div>
                    <form method="POST" action="{{ $updateRoute }}" data-timeline-phase-editor>
                        @csrf
                        @method('PUT')
                        <input id="timeline_phase_number" type="hidden" name="phase_number" value="{{ $editorPhaseNumber }}">
                        <div class="modal-body timeline-phase-modal-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="strategic_objective">Strategic objective</label>
                                    <textarea id="strategic_objective" name="schedule[strategic_objective]" maxlength="1000" rows="3" required class="form-control @error('schedule.strategic_objective') is-invalid @enderror" @error('schedule.strategic_objective') aria-describedby="strategic_objective_error" @enderror>{{ old('schedule.strategic_objective', $editPhase['effective_objective'] ?? '') }}</textarea>
                                    <small class="text-muted" id="timelinePhaseOfficialObjective">@if ($editPhase) Official default: {{ $editPhase['objective'] }} @endif</small>
                                    @error('schedule.strategic_objective')<div class="invalid-feedback" id="strategic_objective_error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="planned_start_date">Planned start date</label>
                                    <input id="planned_start_date" type="date" required class="form-control @error('schedule.planned_start_date') is-invalid @enderror" name="schedule[planned_start_date]" value="{{ old('schedule.planned_start_date', $editorSchedule?->planned_start_date?->format('Y-m-d')) }}" @error('schedule.planned_start_date') aria-describedby="planned_start_date_error" @enderror>
                                    @error('schedule.planned_start_date')<div class="invalid-feedback" id="planned_start_date_error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="planned_end_date">Planned end date</label>
                                    <input id="planned_end_date" type="date" required class="form-control @error('schedule.planned_end_date') is-invalid @enderror" name="schedule[planned_end_date]" value="{{ old('schedule.planned_end_date', $editorSchedule?->planned_end_date?->format('Y-m-d')) }}" @error('schedule.planned_end_date') aria-describedby="planned_end_date_error" @enderror>
                                    @error('schedule.planned_end_date')<div class="invalid-feedback" id="planned_end_date_error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <span class="form-label d-block">Calculated duration</span>
                                    <div class="calculated-duration" id="timelineCalculatedDuration" aria-live="polite">Select planned dates.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="implementation_note">Optional implementation note</label>
                                    <textarea id="implementation_note" maxlength="2000" rows="2" class="form-control @error('schedule.implementation_note') is-invalid @enderror" name="schedule[implementation_note]" @error('schedule.implementation_note') aria-describedby="implementation_note_error" @enderror>{{ old('schedule.implementation_note', $editorSchedule?->implementation_note) }}</textarea>
                                    @error('schedule.implementation_note')<div class="invalid-feedback" id="implementation_note_error">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 {{ $editorSchedule ? '' : 'd-none' }}" id="timelineAdjustmentReasonGroup">
                                    <label class="form-label" for="adjustment_reason">Adjustment reason</label>
                                    <textarea id="adjustment_reason" name="adjustment_reason" maxlength="2000" rows="2" class="form-control @error('adjustment_reason') is-invalid @enderror" aria-describedby="adjustment-help @error('adjustment_reason') adjustment_reason_error @enderror">{{ old('adjustment_reason') }}</textarea>
                                    <small id="adjustment-help" class="text-muted">Required when changing a saved planned date or strategic objective.</small>
                                    @error('adjustment_reason')<div class="invalid-feedback" id="adjustment_reason_error">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer timeline-phase-modal-footer justify-content-end clean-modal-footer">
                            <button type="button" class="sa-btn-clear" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="sa-header-btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="sa-card"><div class="card-body">
        <details>
            <summary class="history-toggle"><i class="mdi mdi-history"></i><span>Timeline adjustment history ({{ $timelineData['adjustments']->count() }})</span></summary>
            <div class="table-responsive mt-3"><table class="table sa-table">
                <thead><tr><th>Phase</th><th>Date change</th><th>Strategic objective change</th><th>Reason</th><th>Changed by</th><th>Adjusted</th></tr></thead>
                <tbody>
                @forelse ($timelineData['adjustments'] as $adjustment)
                    <tr>
                        <td>Phase {{ $adjustment['phase_number'] }}</td>
                        <td>{{ $adjustment['previous_start']->format('M j, Y') }} – {{ $adjustment['previous_end']->format('M j, Y') }}<br><span class="text-muted">to</span><br>{{ $adjustment['updated_start']->format('M j, Y') }} – {{ $adjustment['updated_end']->format('M j, Y') }}</td>
                        <td>@if ($adjustment['previous_objective'] !== null)<span class="text-muted">Previous:</span> {{ $adjustment['previous_objective'] }}<br><span class="text-muted">Updated:</span> {{ $adjustment['updated_objective'] }}@else<span class="text-muted">No objective change</span>@endif</td>
                        <td>{{ $adjustment['reason'] }}</td><td>{{ $adjustment['actor_name'] }}</td><td>{{ $adjustment['adjusted_at']->format('M j, Y g:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No schedule adjustments recorded.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </details>
    </div></div>
</div>
@endsection

@push('scripts')
    <script>
        (() => {
            const initializeTimelineModals = () => {
                const root = document.querySelector('.rcsp-timeline');
                const activitiesModal = document.getElementById('timelineActivitiesModal');
                const activitiesDataElement = document.getElementById('timelineActivitiesData');
                if (!root || !activitiesModal || !activitiesDataElement || root.dataset.timelineModalsInitialized === 'true') return;

                let activitiesData;
                try { activitiesData = JSON.parse(activitiesDataElement.textContent); }
                catch (error) { console.error('[RCSP timeline] Activity data could not be parsed.'); return; }

                const editorModal = document.getElementById('timelinePhaseEditorModal');
                const editorDataElement = document.getElementById('timelinePhaseEditorData');
                let editorData = null;
                if (editorModal && editorDataElement) {
                    try { editorData = JSON.parse(editorDataElement.textContent); }
                    catch (error) { console.error('[RCSP timeline] Phase editor data could not be parsed.'); return; }
                }

                root.dataset.timelineModalsInitialized = 'true';
                const activitiesTitle = document.getElementById('timelineActivitiesTitle');
                const activitiesStatus = document.getElementById('timelineActivitiesStatus');
                const activitiesBody = document.getElementById('timelineActivitiesBody');
                const manageEvidence = document.getElementById('timelineManageEvidence');
                let activitiesOpeningButton = null;
                let editorOpeningButton = null;

                const showModal = (modal, button = null, reportUnavailable = true) => {
                    if (window.bootstrap?.Modal) {
                        const instance = window.bootstrap.Modal.getInstance(modal) ?? new window.bootstrap.Modal(modal);
                        instance.show(button);
                        return true;
                    }
                    if (window.jQuery?.fn?.modal) { window.jQuery(modal).modal('show'); return true; }
                    if (reportUnavailable) console.error('[RCSP timeline] The Bootstrap modal component is unavailable.');
                    return false;
                };
                const appendTextCell = (row, value, className = '') => {
                    const cell = document.createElement('td');
                    const text = document.createElement('span');
                    text.className = className;
                    text.textContent = value;
                    cell.appendChild(text);
                    row.appendChild(cell);
                    return cell;
                };
                const appendDateCell = (row, date, time) => {
                    const cell = document.createElement('td');
                    const dateText = document.createElement('span');
                    dateText.className = 'activity-date';
                    dateText.textContent = date;
                    cell.appendChild(dateText);
                    if (time) {
                        const timeText = document.createElement('span');
                        timeText.className = 'activity-time';
                        timeText.textContent = time;
                        cell.appendChild(timeText);
                    }
                    row.appendChild(cell);
                    return cell;
                };
                const populateActivities = (phase) => {
                    activitiesTitle.textContent = `Phase ${phase.number} – ${phase.name} Activities`;
                    activitiesStatus.textContent = `Current status: ${phase.status}`;
                    activitiesBody.replaceChildren();

                    if (!phase.activities.length) {
                        const emptyRow = document.createElement('tr');
                        const emptyCell = document.createElement('td');
                        emptyCell.colSpan = 9;
                        emptyCell.className = 'text-center text-muted py-4';
                        emptyCell.textContent = 'No activities are configured for this phase.';
                        emptyRow.appendChild(emptyCell);
                        activitiesBody.appendChild(emptyRow);
                    }

                    phase.activities.forEach((activity) => {
                        const row = document.createElement('tr');
                        appendTextCell(row, activity.name, 'activity-text');
                        appendTextCell(row, activity.expectedResult, 'activity-result');
                        appendTextCell(row, activity.responsibleOfficePerson, 'activity-responsibility');

                        const evidenceCell = document.createElement('td');
                        const evidenceName = document.createElement('span');
                        evidenceName.className = 'activity-evidence-filename';
                        evidenceName.textContent = activity.evidence;
                        evidenceName.title = activity.evidence;
                        evidenceCell.appendChild(evidenceName);
                        const state = document.createElement('span');
                        state.className = 'activity-state';
                        state.textContent = activity.evidenceState;
                        evidenceCell.appendChild(state);
                        if (activity.version) {
                            const version = document.createElement('span');
                            version.className = 'activity-version';
                            version.textContent = `Version ${activity.version}`;
                            evidenceCell.appendChild(version);
                        }
                        row.appendChild(evidenceCell);

                        appendDateCell(row, activity.submittedDate, activity.submittedTime);
                        const reviewCell = document.createElement('td');
                        const reviewBadge = document.createElement('span');
                        reviewBadge.className = `activity-review-badge activity-review-${activity.evidenceStatusKey}`;
                        reviewBadge.textContent = activity.evidenceState;
                        reviewBadge.setAttribute('aria-label', `Review status: ${activity.evidenceState}`);
                        reviewCell.appendChild(reviewBadge);
                        row.appendChild(reviewCell);
                        appendDateCell(row, activity.reviewedDate, activity.reviewedTime);
                        appendTextCell(row, activity.remarks, 'activity-remarks');

                        const actionCell = document.createElement('td');
                        const actionControls = document.createElement('div');
                        actionControls.className = 'activity-actions';
                        if (activity.fileAvailable) {
                            const preview = document.createElement('a');
                            preview.className = 'btn btn-sm btn-outline-primary';
                            preview.href = activity.previewUrl;
                            preview.target = '_blank';
                            preview.rel = 'noopener';
                            preview.textContent = 'Preview';
                            preview.title = `Preview ${activity.evidence}`;
                            preview.setAttribute('aria-label', `Preview evidence: ${activity.evidence}`);
                            const download = document.createElement('a');
                            download.className = 'btn btn-sm btn-outline-secondary';
                            download.href = activity.downloadUrl;
                            download.download = '';
                            download.textContent = 'Download';
                            download.title = `Download ${activity.evidence}`;
                            download.setAttribute('aria-label', `Download evidence: ${activity.evidence}`);
                            actionControls.append(preview, download);
                        } else {
                            const unavailable = document.createElement('span');
                            unavailable.className = 'file-unavailable';
                            unavailable.textContent = activity.evidence === 'No evidence submitted' ? 'No evidence submitted' : 'File unavailable';
                            actionControls.appendChild(unavailable);
                        }
                        actionCell.appendChild(actionControls);
                        row.appendChild(actionCell);
                        activitiesBody.appendChild(row);
                    });

                    if (phase.manageUrl) {
                        manageEvidence.href = phase.manageUrl;
                        manageEvidence.classList.remove('d-none');
                    } else {
                        manageEvidence.removeAttribute('href');
                        manageEvidence.classList.add('d-none');
                    }
                };
                const openActivities = (button) => {
                    const phaseNumber = String(button.dataset.phaseNumber ?? '');
                    const phase = activitiesData[phaseNumber];
                    if (!phase) { console.error(`RCSP timeline activity data was not found for phase ${phaseNumber}.`); return; }
                    activitiesOpeningButton = button;
                    populateActivities(phase);
                    showModal(activitiesModal, button);
                };

                const editorTitle = document.getElementById('timelinePhaseEditorTitle');
                const editorGuidance = document.getElementById('timelinePhaseEditorGuidance');
                const officialObjective = document.getElementById('timelinePhaseOfficialObjective');
                const adjustmentGroup = document.getElementById('timelineAdjustmentReasonGroup');
                const durationOutput = document.getElementById('timelineCalculatedDuration');
                const plannedStart = document.getElementById('planned_start_date');
                const plannedEnd = document.getElementById('planned_end_date');
                const setValue = (id, value = '') => { const field = document.getElementById(id); if (field) field.value = value ?? ''; };
                const updateCalculatedDuration = () => {
                    if (!durationOutput) return;
                    if (!plannedStart?.value || !plannedEnd?.value) { durationOutput.textContent = 'Select planned dates.'; return; }
                    const start = Date.parse(`${plannedStart.value}T00:00:00Z`);
                    const end = Date.parse(`${plannedEnd.value}T00:00:00Z`);
                    if (!Number.isFinite(start) || !Number.isFinite(end) || end < start) { durationOutput.textContent = 'Enter a valid date range.'; return; }
                    const days = Math.floor((end - start) / 86400000) + 1;
                    const weeks = Math.ceil(days / 7);
                    durationOutput.textContent = `${days} ${days === 1 ? 'day' : 'days'} · approximately ${weeks} ${weeks === 1 ? 'week' : 'weeks'}`;
                };
                const clearValidationState = () => {
                    editorModal?.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
                    editorModal?.querySelectorAll('.invalid-feedback').forEach((feedback) => feedback.classList.add('d-none'));
                };
                const populatePhaseFields = (phase) => {
                    editorTitle.textContent = `Edit Phase ${phase.number} – ${phase.name}`;
                    editorGuidance.textContent = `Official suggested timeline: ${phase.suggestedTimeline}`;
                    officialObjective.textContent = `Official default: ${phase.officialObjective}`;
                    setValue('timeline_phase_number', phase.number);
                    setValue('strategic_objective', phase.objective);
                    setValue('planned_start_date', phase.plannedStart);
                    setValue('planned_end_date', phase.plannedEnd);
                    setValue('implementation_note', phase.implementationNote);
                    setValue('adjustment_reason');
                    adjustmentGroup?.classList.toggle('d-none', !phase.hasSchedule);
                    updateCalculatedDuration();
                };
                const openPhaseEditor = (button) => {
                    const phaseNumber = String(button.dataset.phaseNumber ?? '');
                    const phase = editorData?.[phaseNumber];
                    if (!phase || !editorModal) { console.error(`RCSP timeline phase data was not found for phase ${phaseNumber}.`); return; }
                    editorOpeningButton = button;
                    clearValidationState();
                    populatePhaseFields(phase);
                    showModal(editorModal, button);
                };

                document.addEventListener('click', (event) => {
                    const activitiesButton = event.target?.closest?.('[data-timeline-activities-view]');
                    const editButton = event.target?.closest?.('[data-timeline-phase-edit]');
                    if (!activitiesButton && !editButton) return;
                    event.preventDefault();
                    if (activitiesButton) openActivities(activitiesButton);
                    else openPhaseEditor(editButton);
                });
                activitiesModal.addEventListener('hidden.bs.modal', () => activitiesOpeningButton?.focus());
                editorModal?.addEventListener('hidden.bs.modal', () => editorOpeningButton?.focus());
                plannedStart?.addEventListener('change', updateCalculatedDuration);
                plannedEnd?.addEventListener('change', updateCalculatedDuration);
                updateCalculatedDuration();
                if (editorModal?.dataset.validationReopen === 'true') {
                    if (!showModal(editorModal, null, false)) window.addEventListener('load', () => showModal(editorModal), { once: true });
                }
            };

            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initializeTimelineModals, { once: true });
            else initializeTimelineModals();
        })();
    </script>
@endpush
