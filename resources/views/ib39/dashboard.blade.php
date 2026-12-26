@extends('layouts.skydash-v')
@section('title', '39th Infantry Battalion Dashboard')
@section('heading', '39th Infantry Battalion')

@push('styles')
<style>
    .ib39-dash {
        --ib39-ink: #002858;
        --ib39-muted: #475569;
        --ib39-border: #dee6ef;
        display: grid;
        gap: 1rem;
    }
    .ib39-dash-hero {
        display: flex;
        flex-wrap: wrap;
        gap: .75rem 1rem;
        align-items: center;
        justify-content: space-between;
    }
    .ib39-dash-title {
        margin: 0 0 .2rem;
        color: var(--ib39-ink);
        font-size: clamp(1.25rem, 2vw, 1.55rem);
        font-weight: 700;
    }
    .ib39-dash-sub {
        margin: 0;
        color: var(--ib39-muted);
        font-size: .875rem;
    }
    .ib39-dash-actions {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
    }
    .ib39-btn-primary, .ib39-btn-outline {
        border: 1px solid #0b4da2;
        border-radius: .5rem;
        font-size: .8125rem;
        font-weight: 600;
        padding: .5rem .75rem;
        text-align: center;
    }
    .ib39-btn-primary, .ib39-btn-primary:hover {
        background: #0b4da2;
        color: #fff;
    }
    .ib39-btn-outline, .ib39-btn-outline:hover {
        background: #fff;
        color: #0b4da2;
    }
    .ib39-reporting-filter {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem;
        justify-self: start;
        max-width: 100%;
    }
    .ib39-reporting-filter label {
        margin: 0;
        color: var(--ib39-ink);
        font-size: .8125rem;
        font-weight: 600;
    }
    .ib39-reporting-filter .form-select,
    .ib39-reporting-filter .ib39-btn-primary {
        min-height: 2.125rem;
    }
    .ib39-reporting-filter .form-select {
        width: auto;
        max-width: 100%;
        border-color: var(--ib39-border);
        border-radius: .5rem;
        color: var(--ib39-ink);
        font-size: .8125rem;
    }
    .ib39-reporting-filter .ib39-btn-primary { padding: .375rem .75rem; }
    .ib39-reporting-filter :focus-visible {
        outline: 2px solid #0b4da2;
        outline-offset: 2px;
    }
    .ib39-kpi-grid, .ib39-chart-grid {
        display: grid;
        gap: .75rem;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ib39-kpi-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
        grid-auto-rows: 1fr;
    }
    .ib39-panel {
        min-width: 0;
        border: 1px solid var(--ib39-border);
        border-radius: .75rem;
        background: #fff;
        padding: .875rem 1rem;
    }
    .ib39-panel h2 {
        margin: 0;
        color: var(--ib39-ink);
        font-size: .875rem;
        font-weight: 700;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }
    .ib39-chart-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        gap: .5rem .75rem;
    }
    .ib39-chart-header > div {
        flex: 1 1 10rem;
        min-width: 0;
    }
    .ib39-chart-header .ib39-btn-outline {
        margin-inline-start: auto;
        padding: .3rem .65rem;
        white-space: nowrap;
    }
    .ib39-chart-header .ib39-btn-outline:focus-visible {
        outline: 2px solid #0b4da2;
        outline-offset: 2px;
    }
    .ib39-chart {
        position: relative;
        height: 12.5rem;
        margin-top: .5rem;
    }
    .ib39-chart-wide .ib39-chart { height: 12rem; }
    .ib39-chart-note {
        margin: .35rem 0 0;
        color: var(--ib39-muted);
        font-size: .8125rem;
    }
    .ib39-attention-table {
        width: 100%;
        margin: .5rem 0 0;
        font-size: .8125rem;
    }
    .ib39-attention-table th, .ib39-attention-table td {
        padding: .5rem .625rem;
        text-align: left;
        vertical-align: top;
        overflow-wrap: anywhere;
    }
    .ib39-attention-table th {
        color: var(--ib39-muted);
        font-weight: 600;
    }
    .ib39-attention-table td {
        border-top: 1px solid var(--ib39-border);
    }
    .ib39-attention-table a {
        color: #0b4da2;
        text-decoration: underline;
        text-underline-offset: .15em;
    }
    @media (max-width: 991px) {
        .ib39-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 767px) {
        .ib39-chart-grid { grid-template-columns: minmax(0, 1fr); }
        .ib39-panel { padding: .75rem; }
        .ib39-attention-table th, .ib39-attention-table td { padding: .4rem .2rem; }
    }
    @media (max-width: 359px) {
        .ib39-reporting-filter { flex-direction: column; align-items: flex-start; }
        .ib39-kpi-grid { grid-template-columns: minmax(0, 1fr); }
    }
</style>
@endpush

@section('content')
<div class="ib39-dash">
    <header class="ib39-dash-hero">
        <div>
            <h1 class="ib39-dash-title">39th Infantry Battalion</h1>
            <p class="ib39-dash-sub">Surfaced Former Rebel case processing and geographic threat monitoring</p>
        </div>
        <div class="ib39-dash-actions">
            <a href="{{ route('ib39.fr-profiles.create') }}" class="ib39-btn-primary">Record Surfaced Former Rebel</a>
            <a href="{{ route('ib39.areas.index') }}" class="ib39-btn-outline">Manage Areas</a>
        </div>
    </header>

    <form method="get" action="{{ route('ib39.dashboard.reporting') }}" class="ib39-reporting-filter"
          aria-label="Dashboard reporting period">
        @foreach (explode('&', http_build_query($reportingFilter['query'])) as $parameter)
            @if ($parameter !== '')
                @php
                    [$name, $value] = explode('=', $parameter, 2);
                @endphp
                <input type="hidden" name="{{ urldecode($name) }}" value="{{ urldecode($value) }}">
            @endif
        @endforeach
        <label for="ib39-reporting-year">Reporting Year</label>
        <select class="form-select form-select-sm" id="ib39-reporting-year" name="chart_year">
            @foreach ($reportingFilter['years'] as $year)
                <option value="{{ $year }}" @selected($reportingFilter['year'] === $year)>{{ $year }}</option>
            @endforeach
        </select>
        <button type="submit" class="ib39-btn-primary">Apply</button>
    </form>

    <section class="ib39-kpi-grid" aria-label="39th Infantry Battalion summary" data-allshield-summary-grid>
        @foreach ([
            'registered_frs' => ['Surfaced Former Rebels', 'blue', 'mdi-account-group-outline'],
            'cdr_requiring_completion' => ['Custodial Debriefing Reports Requiring Completion', 'amber', 'mdi-clipboard-alert-outline'],
            'active_fea' => ['Currently Active Firearms, Explosives, and Ammunition Cases Opened in '.$reportingFilter['year'], 'purple', 'mdi-folder-open-outline'],
            'konsolidado_barangays' => ['Konsolidado Barangays', 'red', 'mdi-map-marker-alert-outline'],
        ] as $metric => [$label, $tone, $icon])
            <div class="ib39-kpi" data-allshield-summary="{{ $tone }}"
                 @if ($metric === 'konsolidado_barangays') data-summary-classification="konsolidado" @endif>
                <div data-summary-header>
                    <span data-summary-icon aria-hidden="true"><i class="mdi {{ $icon }}"></i></span>
                </div>
                <h2 data-summary-label>{{ $label }}</h2>
                <strong data-summary-value>{{ number_format($stats[$metric]) }}</strong>
                <p class="ib39-chart-note" data-summary-note>{{ $reportingFilter['asOf'] }}</p>
            </div>
        @endforeach
    </section>

    @php
        $year = $reportingFilter['year'];
        $chartTitles = [
            'cdr' => ['Custodial Debriefing Report Status', "No Custodial Debriefing Report records are available for $year.", 'cases'],
            'fea' => ['Firearms, Explosives, and Ammunition Status', "No Firearms, Explosives, and Ammunition processing records are available for $year.", 'cases'],
            'registrations' => ['Monthly Former Rebel Registration Trend', "No registrations in $year.", 'registrations'],
            'geography' => ['Barangay Geographic Classification', "No barangay classifications are available as of $year.", 'barangays'],
        ];
        $chartActions = [
            'cdr' => ['route' => 'ib39.fr-profiles.index', 'label' => 'Former Rebel Profiles'],
            'fea' => ['route' => 'ib39.fea.index', 'label' => 'Firearms, Explosives, and Ammunition Processing'],
            'geography' => ['route' => 'ib39.areas.index', 'label' => 'Area Management'],
        ];
    @endphp
    @foreach ([['registrations'], ['cdr', 'fea'], ['geography']] as $keys)
        <div class="{{ count($keys) === 2 ? 'ib39-chart-grid' : 'ib39-chart-wide' }}">
            @foreach ($keys as $key)
                @php
                    [$title, $empty, $unit] = $chartTitles[$key];
                @endphp
                <section class="ib39-panel" aria-labelledby="ib39-{{ $key }}-heading">
                    <header class="ib39-chart-header">
                        <div>
                            <h2 id="ib39-{{ $key }}-heading">{{ $title }}</h2>
                            <p id="ib39-{{ $key }}-period" class="ib39-chart-note">{{ $reportingFilter['asOf'] }}</p>
                        </div>
                        @isset($chartActions[$key])
                            <a href="{{ route($chartActions[$key]['route']) }}" class="ib39-btn-outline"
                               aria-label="See More: {{ $chartActions[$key]['label'] }}">See More</a>
                        @endisset
                    </header>
                    <div class="ib39-chart">
                        <canvas data-ib39-chart="{{ $key }}" role="img" aria-labelledby="ib39-{{ $key }}-heading"
                                aria-describedby="ib39-{{ $key }}-period ib39-{{ $key }}-values"></canvas>
                    </div>
                    @if ($key === 'cdr' ? ! $charts[$key]['hasRecords'] : ! array_sum($charts[$key]['counts']))
                        <p class="ib39-chart-note">{{ $empty }}</p>
                    @endif
                    <ul class="visually-hidden" id="ib39-{{ $key }}-values">
                        @if ($key === 'cdr')
                            @foreach (array_slice($charts[$key]['monthLabels'], 0, $charts[$key]['reportedMonths']) as $index => $month)
                                <li>
                                    {{ $month }}
                                    <ul>
                                        @foreach ($charts[$key]['series'] as $status => $counts)
                                            <li>{{ $status }}, {{ number_format($counts[$index]) }} {{ Str::plural('report', $counts[$index]) }}</li>
                                        @endforeach
                                    </ul>
                                </li>
                            @endforeach
                        @else
                            @foreach ($charts[$key]['labels'] as $index => $label)
                                <li>
                                    {{ $label }}, {{ number_format($charts[$key]['counts'][$index]) }} {{ $unit }}
                                    @isset($charts[$key]['ranges'][$index])
                                        ({{ $charts[$key]['ranges'][$index] }})
                                    @endisset
                                </li>
                            @endforeach
                        @endif
                    </ul>
                </section>
            @endforeach
        </div>
    @endforeach

    <section class="ib39-panel" aria-labelledby="ib39-attention-heading">
        <h2 id="ib39-attention-heading">Cases and Areas Requiring Attention</h2>
        <table class="ib39-attention-table" aria-labelledby="ib39-attention-heading">
            <thead>
                <tr>
                    <th scope="col">Type</th>
                    <th scope="col">Case Reference or Area</th>
                    <th scope="col">Concern</th>
                    <th scope="col">Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($attentionItems as $item)
                    <tr>
                        <td>{{ $item['type'] }}</td>
                        <td><a href="{{ $item['url'] }}">{{ $item['reference'] }}</a></td>
                        <td>{{ $item['concern'] }}</td>
                        <td>{{ $item['date'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No cases or areas require attention.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>

{{-- Success Modal for Record Surfaced FR --}}
@php
    $modalData = session('surfaced_fr_modal');
@endphp
@if ($modalData || (session('success') && str_contains(session('success'), 'was recorded successfully')))
    <div class="modal fade" id="recordSuccessModal" tabindex="-1" aria-labelledby="recordSuccessModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-body p-4 text-center">
                    <div class="mb-3 mx-auto d-flex align-items-center justify-content-center"
                         style="width: 64px; height: 64px; border-radius: 50%; background: #ecfdf5; color: #059669; font-size: 2rem;">
                        <i class="mdi mdi-check-circle-outline"></i>
                    </div>
                    <h3 class="h4 font-weight-bold text-dark mb-1" id="recordSuccessModalLabel">Surfaced Former Rebel Recorded</h3>
                    <p class="text-muted small mb-3">Profile registered with its assigned reference code.</p>

                    @if ($modalData)
                        <div class="p-3 mb-3 text-start" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px;">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="text-muted small font-weight-bold text-uppercase">Reference Code</span>
                                <span class="badge font-monospace" style="background: #eef4fc; color: #002858; border: 1px solid rgba(11, 77, 162, 0.24); font-size: 0.9rem; padding: 0.3rem 0.6rem;">
                                    {{ $modalData['reference_number'] }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted small">Name</span>
                                <span class="font-weight-bold text-dark small">{{ $modalData['name'] }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted small">Category</span>
                                <span class="text-dark small">{{ $modalData['category'] }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted small">Area</span>
                                <span class="text-dark small text-truncate" style="max-width: 220px;">{{ $modalData['area'] }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Firearms</span>
                                <span class="badge {{ ($modalData['firearms'] ?? false) ? 'bg-danger' : 'bg-secondary' }} text-white small px-2 py-0">
                                    {{ ($modalData['firearms'] ?? false) ? 'Yes' : 'No' }}
                                </span>
                            </div>
                        </div>
                    @endif

                    <div class="d-flex gap-2 justify-content-center">
                        @if ($modalData && !empty($modalData['id']))
                            <a href="{{ route('ib39.fr-profiles.show', $modalData['id']) }}" class="ib39-btn-primary">
                                <i class="mdi mdi-eye"></i> View Profile
                            </a>
                        @endif
                        <button type="button" class="ib39-btn-outline" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

<script type="application/json" id="ib39ChartData">@json($charts)</script>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('recordSuccessModal');
        if (modal && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modal).show();
        }
    });
</script>
@endpush
