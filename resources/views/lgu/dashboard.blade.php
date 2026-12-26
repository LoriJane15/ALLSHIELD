@extends('layouts.skydash-v')
@section('title', 'Local Government Unit Dashboard')
@section('heading', 'Department of the Interior and Local Government — Local Government Unit')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/lgu-dashboard.css') }}">
@endpush

@section('content')
@php
    $cards = [
        'completed_barangays' => ['Completed Retooled Community Support Program Barangays', 'green', 'mdi-map-marker-check', 'Barangays that have completed all five phases.'],
        'incomplete_barangays' => ['Ongoing / Not Started Retooled Community Support Program Barangays', 'amber', 'mdi-map-marker-radius', 'Barangays that have not completed all five phases.'],
        'ongoing_plans' => ['Ongoing Implementation Plans', 'purple', 'mdi-clipboard-text-outline', $isCurrentYear ? 'Plans with a saved ongoing status.' : 'Historical plan statuses are unavailable.'],
    ];
    $chartCards = [
        'phases' => ['Retooled Community Support Program Barangay Progress Distribution', 'lgu.rcsp.index', 'Retooled Community Support Program Barangays'],
        'barangays' => ['Registered versus Completed Retooled Community Support Program Barangays', 'lgu.rcsp.index', 'Retooled Community Support Program Barangays'],
        'plans' => ['Implementation Plan Creations', 'lgu.implan.index', 'Implementation Plans'],
    ];
    $coverage = fn (array $counts) => number_format($counts['known']).' barangays covered. '.number_format($counts['unknown']).' unavailable.';
    $hasPhaseBars = (bool) array_filter($charts['phases']);
@endphp

<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield lgu-reporting-dashboard">
    <header class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">{{ $municipalName }}</h1>
            <p class="sa-hero-subtitle">Local Government Unit Dashboard</p>
        </div>
        <div class="sa-header-chips">
            <a href="{{ route('lgu.rcsp.index') }}" class="sa-header-chip">
                <i class="mdi mdi-map" aria-hidden="true"></i>
                <span>Retooled Community Support Program Barangays</span>
            </a>
            <a href="{{ route('lgu.implan.index') }}" class="sa-header-chip">
                <i class="mdi mdi-file-document-box-outline" aria-hidden="true"></i>
                <span>Implementation Plans</span>
            </a>
        </div>
    </header>

    <form method="get" action="{{ route('lgu.dashboard') }}" class="lgu-year-filter" aria-label="Dashboard reporting year">
        <label for="lgu-reporting-year">Reporting Year</label>
        <select class="form-select form-select-sm" id="lgu-reporting-year" name="chart_year">
            @foreach ($reportingYears as $year)
                <option value="{{ $year }}" @selected($reportingYear === $year)>{{ $year }}</option>
            @endforeach
        </select>
        <button class="sa-header-btn-primary" type="submit">Apply</button>
    </form>

    <section class="sa-stat-grid lgu-summary-grid" aria-label="Municipality reporting summary" data-allshield-summary-grid>
        @foreach ($cards as $key => [$title, $color, $icon, $description])
            <div class="sa-stat-card" data-allshield-summary="{{ $color }}">
                <div class="sa-stat-header" data-summary-header>
                    <div class="sa-stat-icon-wrap" data-summary-icon aria-hidden="true"><i class="mdi {{ $icon }}"></i></div>
                </div>
                <h2 class="sa-stat-title" data-summary-label>{{ $title }}</h2>
                <div class="sa-stat-number" data-summary-value>
                    @if ($stats[$key] === null)
                        <span class="lgu-unavailable">Unavailable</span>
                    @else
                        {{ number_format($stats[$key]) }}
                    @endif
                </div>
                <p data-summary-note>{{ $reportingPeriod }}</p>
                <div class="lgu-summary-description" data-summary-note>
                    <p class="mb-0">{{ $description }}</p>
                    @if (str_ends_with($key, '_barangays') && $snapshot['unknown'] > 0)
                        <p class="mb-0 mt-1">{{ $coverage($snapshot) }}</p>
                    @endif
                </div>
            </div>
        @endforeach
    </section>

    <div class="lgu-reporting-charts">
        @foreach ($chartCards as $key => [$title, $destination, $module])
            <section class="sa-card lgu-chart-card" data-chart-card="{{ $key }}" aria-labelledby="lgu-{{ $key }}-heading">
                <header class="sa-card-header lgu-chart-header">
                    <div>
                        <h2 class="sa-card-title" id="lgu-{{ $key }}-heading">{{ $title }}</h2>
                        <p class="lgu-chart-note" id="lgu-{{ $key }}-period">{{ $reportingPeriod }}</p>
                    </div>
                    <a class="lgu-chart-action" href="{{ route($destination) }}" aria-label="See More: {{ $module }}">See More</a>
                </header>
                <div class="sa-card-body">
                    @if ($key === 'barangays')
                        <p class="lgu-chart-note mb-2" id="lgu-barangays-note">
                            Only dated registrations and verified completions are plotted.
                            @if ($eventCoverage['undated_registrations'] || $eventCoverage['undated_completions'])
                                Missing reliable dates for {{ number_format($eventCoverage['undated_registrations']) }}
                                {{ str('registration')->plural($eventCoverage['undated_registrations']) }} and
                                {{ number_format($eventCoverage['undated_completions']) }} possible {{ str('completion')->plural($eventCoverage['undated_completions']) }}.
                                Months without confirmed counts are blank.
                            @endif
                        </p>
                    @elseif ($key === 'plans')
                        <dl class="lgu-plan-totals" id="lgu-plans-totals">
                            <dt>Total Created Implementation Plans</dt>
                            <dd class="lgu-created-total">{{ number_format(array_sum($charts['created'])) }}</dd>
                        </dl>
                    @elseif (! $hasPhaseBars || $snapshot['unknown'] > 0 || ! $isCurrentYear)
                        <p class="lgu-chart-note mb-2" id="lgu-phases-note">
                            @if (! $hasPhaseBars)
                                {{ $snapshot['unknown'] > 0 ? 'Active phase counts are unavailable.' : 'No barangays are assigned to an active phase at the reporting cutoff.' }}
                            @endif
                            @if ($snapshot['unknown'] > 0 || ! $isCurrentYear)
                                {{ $coverage($snapshot) }}
                            @endif
                        </p>
                    @endif
                    @php($hasNote = $key === 'barangays' || ($key === 'phases' && (! $hasPhaseBars || $snapshot['unknown'] > 0 || ! $isCurrentYear)))
                    <div class="lgu-chart-box">
                        <canvas id="lgu-chart-{{ $key }}" role="img" aria-labelledby="lgu-{{ $key }}-heading"
                                aria-describedby="lgu-{{ $key }}-period{{ $hasNote ? ' lgu-'.$key.'-note' : '' }}{{ $key === 'plans' ? ' lgu-plans-totals' : '' }}"></canvas>
                    </div>
                </div>
            </section>
        @endforeach
    </div>

    <section class="sa-card lgu-attention" aria-labelledby="lgu-attention-heading">
        <header class="sa-card-header">
            <div>
                <h2 class="sa-card-title" id="lgu-attention-heading">Cases Requiring Attention</h2>
                <p class="lgu-chart-note">Current records requiring municipal action</p>
            </div>
        </header>
        <div class="sa-card-body">
            @if ($attention->isEmpty())
                <p class="text-muted mb-0">No cases currently require attention.</p>
            @else
                <div class="table-responsive" tabindex="0" role="region" aria-labelledby="lgu-attention-heading">
                    <table class="sa-table">
                        <thead>
                            <tr>
                                <th scope="col">Record Name</th>
                                <th scope="col">Module</th>
                                <th scope="col">Concern</th>
                                <th scope="col">Current Status</th>
                                <th scope="col">Relevant Date</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attention as $case)
                                <tr>
                                    <th scope="row">{{ $case['name'] }}</th>
                                    <td>{{ $case['module'] }}</td>
                                    <td>{{ $case['concern'] }}</td>
                                    <td><span class="lgu-attention-status {{ $case['priority'] <= 2 ? 'lgu-attention-returned' : '' }}">{{ $case['status'] }}</span></td>
                                    <td>{{ $case['date']?->format('F j, Y') ?? '—' }}</td>
                                    <td><a href="{{ $case['url'] }}" aria-label="Review {{ $case['name'] }}">Review</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    const data = @json($charts);
    const series = (label, values, backgroundColor) => ({ label, data: values, backgroundColor });
    const charts = {
        phases: {
            labels: ['Phase 0', 'Phase 1', 'Phase 2', 'Phase 3', 'Phase 4', 'Phase 5'],
            datasets: [series('Barangays', data.phases, '#1d4ed8')],
            x: { scaleLabel: { display: true, labelString: 'Program Phase' } },
            y: { scaleLabel: { display: true, labelString: 'Number of Barangays' } }
        },
        barangays: {
            labels: data.months,
            datasets: [
                series('Registered Barangays', data.registered, '#1d4ed8'),
                {
                    ...series('Completed Barangays', data.completed, '#15803d'),
                    type: 'line',
                    borderColor: '#15803d',
                    fill: false,
                    spanGaps: false,
                    lineTension: 0,
                    order: -1
                }
            ],
            x: { scaleLabel: { display: true, labelString: 'Month' } },
            y: { scaleLabel: { display: true, labelString: 'Number of Barangays' } }
        },
        plans: {
            labels: data.months,
            datasets: [series('Created Implementation Plans', data.created, '#1d4ed8')],
            x: { scaleLabel: { display: true, labelString: 'Month' } },
            y: { scaleLabel: { display: true, labelString: 'Number of Implementation Plans' } }
        }
    };

    Object.entries(charts).forEach(([key, options]) => {
        const canvas = document.getElementById('lgu-chart-' + key);
        if (!canvas || canvas.dataset.chartInitialized) return;
        new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: { labels: options.labels, datasets: options.datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: key !== 'phases', position: 'bottom', labels: { boxWidth: 12 } },
                tooltips: {
                    filter: (item) => options.datasets[item.datasetIndex].data[item.index] !== null,
                    callbacks: {
                        title: (items) => items.length ? (key === 'phases' ? items[0].xLabel : data.monthNames[items[0].index]) : ''
                    }
                },
                scales: {
                    xAxes: [{ ...options.x, ticks: { maxRotation: key === 'phases' ? 0 : 45 }, gridLines: { display: false } }],
                    yAxes: [{ ...options.y, ticks: { beginAtZero: true, precision: 0 } }]
                }
            }
        });
        canvas.dataset.chartInitialized = 'true';
    });
});
</script>
@endpush
