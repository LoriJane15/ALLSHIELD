@extends('layouts.skydash-v')
@section('title', 'Municipality Implementation Plan Monitoring')
@section('heading', 'Municipality Implementation Plan Monitoring')

@push('styles')
    <style>
        .gov-agency-monitoring-detail .implan-official-scroll { max-width:100%; overflow-x:auto; }
        .gov-agency-monitoring-detail .implan-official-table { width:2100px; min-width:2100px; table-layout:fixed; }
        .gov-agency-monitoring-detail .implan-official-table th,
        .gov-agency-monitoring-detail .implan-official-table td {
            box-sizing:border-box;
            height:auto;
            white-space:normal !important;
            overflow-wrap:anywhere;
            word-break:normal;
            vertical-align:top;
        }
        .gov-agency-monitoring-detail .implan-official-table th:nth-child(1),
        .gov-agency-monitoring-detail .implan-official-table td:nth-child(1) { width:220px; }
        .gov-agency-monitoring-detail .implan-official-table th:nth-child(2),
        .gov-agency-monitoring-detail .implan-official-table td:nth-child(2) { width:300px; }
        .gov-agency-monitoring-detail .implan-official-table th:nth-child(3),
        .gov-agency-monitoring-detail .implan-official-table td:nth-child(3) { width:180px; }
        .gov-agency-monitoring-detail .implan-official-table th:nth-child(4),
        .gov-agency-monitoring-detail .implan-official-table td:nth-child(4) { width:190px; }
        .gov-agency-monitoring-detail .implan-official-table th:nth-child(5),
        .gov-agency-monitoring-detail .implan-official-table td:nth-child(5) { width:220px; }
        .gov-agency-monitoring-detail .implan-official-table th:nth-child(6),
        .gov-agency-monitoring-detail .implan-official-table td:nth-child(6) { width:170px; }
        .gov-agency-monitoring-detail .implan-official-table th:nth-child(7),
        .gov-agency-monitoring-detail .implan-official-table td:nth-child(7) { width:170px; }
        .gov-agency-monitoring-detail .implan-official-table th:nth-child(8),
        .gov-agency-monitoring-detail .implan-official-table td:nth-child(8) { width:190px; }
        .gov-agency-monitoring-detail .implan-official-table th:nth-child(9),
        .gov-agency-monitoring-detail .implan-official-table td:nth-child(9) { width:130px; }
        .gov-agency-monitoring-detail .implan-official-table th:nth-child(10),
        .gov-agency-monitoring-detail .implan-official-table td:nth-child(10) { width:170px; }
        .gov-agency-monitoring-detail .implan-official-table th:nth-child(11),
        .gov-agency-monitoring-detail .implan-official-table td:nth-child(11) { width:160px; }
    </style>
@endpush

@section('content')
    <div class="gov-agency-monitoring-detail" data-monitoring-detail>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 no-print"
         style="background: linear-gradient(135deg, #ffffff 0%, #f8fafc 55%, #fff8eb 100%); border: 1.5px solid #cbd5e1; border-left: 4px solid #002858; border-radius: 16px; padding: 1.25rem 1.5rem; box-shadow: 0 2px 10px rgba(0, 40, 88, 0.05);">
        <div>
            <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #d98200;">Read-Only Municipality Monitoring</div>
            <h3 class="font-weight-bold mb-1" style="color: #002858; font-size: 1.3rem;">{{ $municipality->name }} Official Implementation Plan</h3>
            <p class="text-muted mb-0 small" data-monitoring-total="{{ $implans->count() }}">
                Total Implementation Plans: {{ $implans->count() }} &middot; Read-only municipality monitoring
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn" style="background: #002858; color: #ffffff; border: 1.5px solid #002858; border-radius: 10px; font-weight: 700; font-size: 0.83rem; padding: 0.5rem 1rem;" onclick="window.print()" data-print-implan>
                <i class="mdi mdi-printer mr-1"></i> Print
            </button>
            <a href="{{ route('gov_agency.implan.index') }}" class="btn" style="background: #ffffff; color: #002858; border: 1.5px solid #cbd5e1; border-radius: 10px; font-weight: 700; font-size: 0.83rem; padding: 0.5rem 1rem;">
                <i class="mdi mdi-arrow-left mr-1"></i> Back
            </a>
        </div>
    </div>

    @include('implan._official_format', [
        'showAllResponsibleAgencies' => true,
        'showAgencyResponseAttribution' => false,
        'emptyResponseValue' => '—',
    ])
    </div>
@endsection

@push('styles')
    <style>
        @media print {
            @page { size:A4 landscape; margin:8mm; }

            html,
            body {
                width:100% !important;
                height:auto !important;
                margin:0 !important;
                padding:0 !important;
                overflow:visible !important;
                background:#fff !important;
            }

            .container-scroller,
            .page-body-wrapper,
            .main-panel,
            .content-wrapper,
            .gov-agency-monitoring-detail {
                display:block !important;
                position:static !important;
                inset:auto !important;
                width:100% !important;
                max-width:none !important;
                height:auto !important;
                max-height:none !important;
                margin:0 !important;
                padding:0 !important;
                overflow:visible !important;
                transform:none !important;
            }

            .content-wrapper > :not(.gov-agency-monitoring-detail),
            .gov-agency-monitoring-detail > .no-print {
                display:none !important;
            }

            .gov-agency-monitoring-detail .implan-print-area {
                display:block !important;
                visibility:visible !important;
                position:static !important;
                inset:auto !important;
                width:100% !important;
                min-width:0 !important;
                max-width:100% !important;
                height:auto !important;
                max-height:none !important;
                margin:0 !important;
                padding:0 !important;
                overflow:visible !important;
                transform:none !important;
                border:0 !important;
                box-shadow:none !important;
            }

            .gov-agency-monitoring-detail .implan-official-scroll {
                width:100% !important;
                min-width:0 !important;
                max-width:none !important;
                height:auto !important;
                max-height:none !important;
                overflow:visible !important;
                scrollbar-width:none;
                border:0 !important;
            }

            .gov-agency-monitoring-detail .implan-official-scroll::-webkit-scrollbar {
                display:none !important;
            }

            .gov-agency-monitoring-detail .implan-official-table {
                width:100% !important;
                min-width:0 !important;
                max-width:100% !important;
                table-layout:fixed !important;
                border-collapse:collapse !important;
                margin:0 !important;
                font-size:7pt !important;
            }

            .gov-agency-monitoring-detail .implan-official-table thead {
                display:table-header-group;
            }

            .gov-agency-monitoring-detail .implan-official-table tr {
                height:auto !important;
                break-inside:avoid;
                page-break-inside:avoid;
            }

            .gov-agency-monitoring-detail .implan-official-table th,
            .gov-agency-monitoring-detail .implan-official-table td {
                height:auto !important;
                padding:3px 2px !important;
                white-space:normal !important;
                overflow-wrap:anywhere;
                word-break:normal;
                vertical-align:top;
                line-height:1.2;
            }

            .gov-agency-monitoring-detail .implan-official-table th:nth-child(1),
            .gov-agency-monitoring-detail .implan-official-table td:nth-child(1) { width:10% !important; }
            .gov-agency-monitoring-detail .implan-official-table th:nth-child(2),
            .gov-agency-monitoring-detail .implan-official-table td:nth-child(2) { width:12% !important; }
            .gov-agency-monitoring-detail .implan-official-table th:nth-child(3),
            .gov-agency-monitoring-detail .implan-official-table td:nth-child(3) { width:8% !important; }
            .gov-agency-monitoring-detail .implan-official-table th:nth-child(4),
            .gov-agency-monitoring-detail .implan-official-table td:nth-child(4) { width:9% !important; }
            .gov-agency-monitoring-detail .implan-official-table th:nth-child(5),
            .gov-agency-monitoring-detail .implan-official-table td:nth-child(5) { width:10% !important; }
            .gov-agency-monitoring-detail .implan-official-table th:nth-child(6),
            .gov-agency-monitoring-detail .implan-official-table td:nth-child(6) { width:8% !important; }
            .gov-agency-monitoring-detail .implan-official-table th:nth-child(7),
            .gov-agency-monitoring-detail .implan-official-table td:nth-child(7) { width:9% !important; }
            .gov-agency-monitoring-detail .implan-official-table th:nth-child(8),
            .gov-agency-monitoring-detail .implan-official-table td:nth-child(8) { width:9% !important; }
            .gov-agency-monitoring-detail .implan-official-table th:nth-child(9),
            .gov-agency-monitoring-detail .implan-official-table td:nth-child(9) { width:7% !important; }
            .gov-agency-monitoring-detail .implan-official-table th:nth-child(10),
            .gov-agency-monitoring-detail .implan-official-table td:nth-child(10) { width:9% !important; }
            .gov-agency-monitoring-detail .implan-official-table th:nth-child(11),
            .gov-agency-monitoring-detail .implan-official-table td:nth-child(11) { width:9% !important; }

            .gov-agency-monitoring-detail .implan-official-banner {
                width:100% !important;
                min-height:60px;
                -webkit-print-color-adjust:exact;
                print-color-adjust:exact;
            }

            .gov-agency-monitoring-detail .implan-official-banner img {
                width:60px !important;
                height:auto !important;
                max-height:60px !important;
                object-fit:contain !important;
                flex:0 0 auto;
            }

            .gov-agency-monitoring-detail .implan-official-title {
                font-size:14pt !important;
                padding:8px 68px 8px 8px !important;
            }

            .gov-agency-monitoring-detail .implan-official-municipality {
                font-size:9pt !important;
            }

            .gov-agency-monitoring-detail .implan-official-table th,
            .gov-agency-monitoring-detail .implan-official-table td {
                -webkit-print-color-adjust:exact;
                print-color-adjust:exact;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        (() => {
            const resetMonitoringScroll = () => {
                const scrollContainer = document.querySelector('[data-monitoring-detail] .implan-official-scroll');
                if (scrollContainer) {
                    scrollContainer.scrollLeft = 0;
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', resetMonitoringScroll, { once: true });
            } else {
                resetMonitoringScroll();
            }
        })();
    </script>
@endpush
