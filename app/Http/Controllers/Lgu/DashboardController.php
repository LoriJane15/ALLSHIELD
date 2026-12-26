<?php

namespace App\Http\Controllers\Lgu;

use App\Http\Controllers\Controller;
use App\Models\Implementation;
use App\Models\RcspBarangay;
use App\Models\RcspPhase;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const RETURNED = [
        'disapproved' => 'Correct a returned submission',
        'to be complied' => 'Complete the requested compliance',
        'to be conducted' => 'Conduct the returned activity',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->municipality_id, 403, 'No municipality is assigned to this Local Government Unit account.');
        $now = now()->toImmutable();
        $barangays = RcspBarangay::query()->where('municipality_id', $user->municipality_id)
            ->with([
                'barangay:id,name', 'phaseStatus',
                'phaseTransitions:id,rcsp_barangay_id,from_phase,to_phase,advanced_at',
                'activities:id,rcsp_barangay_id,rcsp_phase_id',
                'forms' => fn ($forms) => $forms->select([
                    'id', 'rcsp_barangay_id', 'rcsp_phase_id', 'rcsp_activity_id',
                    'submitted_at', 'reviewed_at', 'submission_version', 'status',
                ])->with([
                    'phase:id,number,catalog_key', 'activity:id,rcsp_barangay_id,rcsp_phase_id',
                ])->orderByDesc('submission_version')->orderByDesc('id'),
            ])->get();
        $plans = Implementation::forMunicipality((int) $user->municipality_id)
            ->with(['responses' => fn ($responses) => $responses->where('response_status', 'rejected')
                ->select(['id', 'implementation_id', 'gov_agency_id'])])
            ->get(['id', 'lgu_user_id', 'issues', 'status', 'agencies', 'uploaded_at', 'created_at']);
        $planDates = $plans->map(fn (Implementation $plan) => $plan->created_at ?? $plan->uploaded_at);
        $currentPlans = $plans->filter(fn (Implementation $plan, int $index) => $planDates[$index] === null || $planDates[$index] <= $now);
        $reportingYears = $barangays->flatMap(fn (RcspBarangay $barangay) => [
            $barangay->created_at,
            ...$barangay->forms->pluck('submitted_at'),
            ...$barangay->phaseTransitions->pluck('advanced_at'),
        ])->concat($planDates)->filter(fn ($date) => $date !== null && $date <= $now)
            ->map(fn ($date) => $date->year)->push($now->year)->unique()->sortDesc()->values()->all();
        $rawYear = $request->query('chart_year');
        $reportingYear = is_string($rawYear) && preg_match('/^[0-9]{4}$/D', $rawYear) && in_array((int) $rawYear, $reportingYears, true)
            ? (int) $rawYear
            : $now->year;
        $start = $now->setDate($reportingYear, 1, 1)->startOfDay();
        $isCurrentYear = $reportingYear === $now->year;
        $cutoff = $isCurrentYear ? $now : $start->endOfYear();
        $months = collect(range(0, 11))->map(fn (int $offset) => $start->addMonths($offset));
        $histories = $barangays->mapWithKeys(fn (RcspBarangay $barangay) => [$barangay->id => $this->documentedHistory($barangay, $now)]);
        $snapshot = $this->barangaySnapshot($barangays, $histories, $cutoff, $isCurrentYear);
        $barangayEvents = $this->barangayEvents($barangays, $months, $cutoff, $now);

        return view('lgu.dashboard', [
            'municipalName' => $user->municipality->name,
            'reportingYears' => $reportingYears,
            'reportingYear' => $reportingYear,
            'reportingPeriod' => 'As of '.$reportingYear,
            'isCurrentYear' => $isCurrentYear,
            'snapshot' => $snapshot,
            'eventCoverage' => $barangayEvents['coverage'],
            'stats' => [
                'completed_barangays' => $snapshot['completed'],
                'incomplete_barangays' => $snapshot['incomplete'],
                'completed_plans' => null,
                'ongoing_plans' => $isCurrentYear ? $currentPlans->where('status', 'ongoing')->count() : null,
            ],
            'charts' => [
                'phases' => $snapshot['phases'],
                'months' => $months->map->format('F')->all(),
                'monthNames' => $months->map->format('F Y')->all(),
                'registered' => $barangayEvents['registered'],
                'completed' => $barangayEvents['completed'],
                'created' => $this->countEvents($planDates, $months, $cutoff),
            ],
            'attention' => $this->attentionCases(
                $barangays->filter(fn (RcspBarangay $barangay) => $barangay->created_at === null || $barangay->created_at <= $now),
                $currentPlans,
                $user->id,
            ),
        ]);
    }

    /** Use the official saved phase and reject contradictory completion evidence. */
    private function currentPhase(RcspBarangay $barangay): ?int
    {
        $phase = filter_var($barangay->current_phase, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 5],
        ]);
        $completed = $barangay->status === 'Completed';
        if ($phase === false
            || ! in_array($barangay->status, ['Pending', 'Not Started', 'Ongoing', 'Completed'], true)
            || ($completed && $phase !== 5)
            || ($phase > 0 && in_array($barangay->status, ['Pending', 'Not Started'], true))) {
            return null;
        }

        for ($number = $completed ? 0 : $phase; $number <= 5; $number++) {
            $flag = $barangay->phaseStatus?->{"phase{$number}_completed"};
            if ($flag !== null && $flag !== $completed) {
                return null;
            }
        }

        return $completed ? 6 : $phase;
    }

    /** A complete modern event chain can be replayed without using saved status as a historical shortcut. */
    private function documentedHistory(RcspBarangay $barangay, CarbonImmutable $now): ?Collection
    {
        $phase = $this->currentPhase($barangay);
        if ($barangay->catalog_key !== RcspPhase::CONFIGURABLE_CATALOG_KEY
            || $barangay->created_at === null || $phase === null) {
            return null;
        }

        $forms = $barangay->forms;
        $started = $forms->where('phase.catalog_key', $barangay->catalog_key)->where('phase.number', 0)->min('submitted_at');
        if ($forms->contains(fn ($form) => $form->submitted_at === null || $form->phase?->catalog_key !== $barangay->catalog_key)
            || ($started !== null && ($started < $barangay->created_at || $started > $now))
            || (($started === null) !== in_array($barangay->status, ['Pending', 'Not Started'], true))) {
            return null;
        }

        $transitions = $barangay->phaseTransitions->sortBy('from_phase')->values();
        if ($transitions->count() !== $phase) {
            return null;
        }
        $last = $started;
        foreach ($transitions as $index => $transition) {
            $next = $index === 5 ? null : $index + 1;
            $date = $transition->advanced_at;
            if ((int) $transition->from_phase !== $index || $transition->to_phase !== $next
                || $last === null || $date === null || $date < $last || $date > $now) {
                return null;
            }
            $last = $date;
        }

        return $transitions;
    }

    private function barangaySnapshot(Collection $barangays, Collection $histories, CarbonImmutable $cutoff, bool $current): array
    {
        $counts = ['known' => 0, 'unknown' => 0, 'completed' => 0, 'incomplete' => 0, 'phases' => array_fill(0, 6, 0)];
        foreach ($barangays as $barangay) {
            if ($barangay->created_at !== null && $barangay->created_at > $cutoff) {
                continue;
            }
            $history = $histories->get($barangay->id);
            $phase = $current ? $this->currentPhase($barangay) : $history?->where('advanced_at', '<=', $cutoff)->count();
            if ($phase === null) {
                $counts['unknown']++;

                continue;
            }
            $counts['known']++;
            if ($phase === 6) {
                $counts['completed']++;

                continue;
            }
            $counts['incomplete']++;
            $counts['phases'][$phase]++;
        }

        if ($counts['unknown'] > 0) {
            $counts['phases'] = array_map(fn (int $count) => $count ?: null, $counts['phases']);
            $counts['completed'] = $counts['completed'] ?: null;
            $counts['incomplete'] = $counts['incomplete'] ?: null;
        }

        return $counts;
    }

    private function barangayEvents(Collection $barangays, Collection $months, CarbonImmutable $cutoff, CarbonImmutable $now): array
    {
        $registered = $barangays->pluck('created_at');
        $completed = collect();
        $unknownCompletionDates = collect();
        foreach ($barangays as $barangay) {
            $registration = $barangay->created_at;
            if ($registration !== null && $registration > $cutoff) {
                continue;
            }
            $phase = $this->currentPhase($barangay);
            $final = $barangay->phaseTransitions->firstWhere('from_phase', 5);
            $date = $final?->advanced_at;
            // The workflow records this terminal transition only after approving the final phase.
            if ($phase === 6 && $final?->to_phase === null && $date !== null && $date <= $now
                && ($registration === null || $date >= $registration)) {
                $completed->push($date);
            } elseif ($phase === 6 || $phase === null || $final !== null) {
                $unknownCompletionDates->push($registration ?? $months->first());
            }
        }
        $unknownRegistrations = $registered->filter(fn ($date) => $date === null)->count();

        return [
            'registered' => $this->countEvents($registered, $months, $cutoff, $unknownRegistrations > 0 ? $months->first() : null),
            'completed' => $this->countEvents($completed, $months, $cutoff, $unknownCompletionDates->min()),
            'coverage' => [
                'undated_registrations' => $unknownRegistrations,
                'undated_completions' => $unknownCompletionDates->count(),
            ],
        ];
    }

    private function countEvents(Collection $dates, Collection $months, CarbonImmutable $cutoff, ?CarbonInterface $unknownSince = null): array
    {
        $start = $months->first();
        $counts = $dates->filter(fn ($date) => $date !== null && $date >= $start && $date <= $cutoff)
            ->countBy(fn ($date) => $date->month);

        return $months->map(fn (CarbonImmutable $month) => $month > $cutoff ? null
            : $counts->get($month->month, $unknownSince === null || $month->endOfMonth() < $unknownSince ? 0 : null))->all();
    }

    private function attentionCases(Collection $barangays, Collection $plans, int $userId): Collection
    {
        $cases = collect();
        $phases = RcspPhase::query()->whereIn('number', $barangays->pluck('current_phase')->unique())->get(['id', 'number', 'catalog_key']);
        foreach ($barangays->where('status', '!=', 'Completed') as $barangay) {
            $phase = $phases->first(fn (RcspPhase $phase) => $phase->catalog_key === $barangay->catalog_key
                && (int) $phase->number === (int) $barangay->current_phase);
            if (! $phase) {
                continue;
            }
            $latest = $barangay->forms->where('rcsp_phase_id', $phase->id)
                ->filter(fn ($form) => $form->activity && $form->activity->rcsp_phase_id === $phase->id
                    && in_array($form->activity->rcsp_barangay_id, [null, $barangay->id], true))
                ->unique('rcsp_activity_id');
            $returned = $latest->whereIn('status', array_keys(self::RETURNED))->sortByDesc('reviewed_at')->first();
            $missing = $barangay->status === 'Ongoing'
                && $barangay->activities->where('rcsp_phase_id', $phase->id)->pluck('id')->diff($latest->pluck('rcsp_activity_id'))->isNotEmpty();
            if (! $returned && ! $missing) {
                continue;
            }

            $cases->push([
                'name' => $barangay->barangay->name,
                'module' => 'Retooled Community Support Program',
                'concern' => $returned ? self::RETURNED[$returned->status] : 'Submit outstanding activities for the current phase',
                'status' => $returned ? ucfirst($returned->status) : 'Ongoing',
                'date' => $returned?->reviewed_at,
                'url' => route('lgu.monitoring.show', $barangay),
                'priority' => $returned ? 1 : 3,
            ]);
        }

        foreach ($plans->where('lgu_user_id', $userId) as $plan) {
            $assigned = array_map('intval', $plan->agencies ?? []);
            $rejected = in_array($plan->status, ['submitted', 'ongoing'], true)
                && $plan->responses->whereIn('gov_agency_id', $assigned)->isNotEmpty();
            if (! $rejected && $plan->status !== 'not yet started') {
                continue;
            }

            $cases->push([
                'name' => $plan->issues ?: 'Implementation Plan #'.$plan->id,
                'module' => 'Implementation Plan',
                'concern' => $rejected ? 'Review a rejection from a responsible agency'
                    : (empty($assigned) ? 'Assign a responsible agency before submitting' : 'Submit to responsible agencies'),
                'status' => ucfirst($plan->status),
                'date' => $rejected ? null : ($plan->created_at ?? $plan->uploaded_at),
                'url' => route('lgu.implan.show', $plan),
                'priority' => $rejected ? 2 : 4,
            ]);
        }

        return $cases->sortBy([['priority', 'asc'], ['name', 'asc']])->values();
    }
}
