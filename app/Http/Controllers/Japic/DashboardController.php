<?php

namespace App\Http\Controllers\Japic;

use App\Enums\JapicCertificationStatus;
use App\Http\Controllers\Controller;
use App\Models\JapicCertificationHistory;
use App\Models\JapicCertificationProcessing;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', JapicCertificationProcessing::class);
        $user = $request->user();
        $today = today()->toImmutable();

        $baseQuery = JapicCertificationProcessing::query()
            ->where(fn ($query) => $query->whereNull('assigned_to')->orWhere('assigned_to', $user->id));

        $cases = (clone $baseQuery)
            ->whereHas('surfacedFormerRebel')
            ->with(['histories' => fn ($query) => $query
                ->select(['id', 'processing_id', 'to_status', 'occurred_at'])
                ->whereNotNull('occurred_at')
                ->whereNotNull('to_status')
                ->where(fn ($transition) => $transition->whereNull('from_status')->orWhereColumn('from_status', '!=', 'to_status'))
                ->orderBy('occurred_at')
                ->orderBy('id')])
            ->get(['id', 'status', 'received_at', 'due_at', 'started_at', 'completed_at']);

        $years = $cases->flatMap(fn (JapicCertificationProcessing $case) => [
            $case->received_at?->year, $case->started_at?->year, $case->completed_at?->year,
            ...$case->histories->map(fn (JapicCertificationHistory $entry) => $entry->occurred_at->year),
        ])->filter(fn (?int $year) => $year !== null && $year <= $today->year)
            ->push($today->year)->unique()->sortDesc()->values()->all();
        $year = $request->query('chart_year');
        $selectedYear = is_string($year) && preg_match('/^[0-9]{4}$/D', $year) && in_array((int) $year, $years, true)
            ? (int) $year
            : $today->year;

        $attentionCases = (clone $baseQuery)
            ->with('surfacedFormerRebel:id,reference_number')
            ->whereNotIn('status', [
                JapicCertificationStatus::Completed->value,
                JapicCertificationStatus::Cancelled->value,
            ])
            ->orderBy('due_at')
            ->orderBy('id')
            ->limit(8)
            ->get();

        return view('japic.dashboard', [
            ...$this->analytics($cases, $selectedYear, $today),
            'reportingYears' => $years,
            'reportingYear' => $selectedYear,
            'reportingPeriod' => 'As of '.$selectedYear,
            'attentionCases' => $attentionCases,
        ]);
    }

    private function analytics(Collection $cases, int $year, CarbonInterface $today): array
    {
        $start = $today->setDate($year, 1, 1);
        $cutoff = $year === $today->year ? $today : $start->setDate($year, 12, 31);
        $end = $cutoff->addDay();
        $months = collect(range(0, 11))->map(fn (int $offset) => $start->addMonths($offset));
        $ends = $months->map(fn (CarbonInterface $month) => $month < $end ? $month->addMonth()->min($end) : null);
        $received = $completed = $ends->map(fn (?CarbonInterface $monthEnd) => $monthEnd === null ? null : 0)->all();
        $series = array_fill_keys(
            collect(JapicCertificationStatus::cases())->reject(fn ($status) => $status === JapicCertificationStatus::Cancelled)->pluck('value')->all(),
            $received,
        );
        $stats = ['requiring_action' => 0, 'overdue' => 0, 'cancelled' => 0];

        foreach ($cases as $case) {
            if ($case->received_at !== null && $case->received_at >= $start && $case->received_at < $end) {
                $received[$case->received_at->month - 1]++;
            }
            if ($case->status === JapicCertificationStatus::Cancelled) {
                $stats['cancelled']++;

                continue;
            }
            if ($case->status === JapicCertificationStatus::Completed
                && $case->completed_at !== null && $case->completed_at >= $start && $case->completed_at < $end) {
                $completed[$case->completed_at->month - 1]++;
            }
            if ($case->received_at === null || $case->received_at >= $end) {
                continue;
            }

            $transitions = $this->stageTransitions($case);
            foreach ($ends as $index => $monthEnd) {
                if ($monthEnd === null || $case->received_at >= $monthEnd) {
                    continue;
                }

                $status = $transitions->last(fn (array $transition) => $transition['at'] < $monthEnd)['status']
                    ?? JapicCertificationStatus::Pending;
                if ($status !== JapicCertificationStatus::Cancelled) {
                    $series[$status->value][$index]++;
                }
                if ($monthEnd->equalTo($end) && $status->isActive()) {
                    $stats['requiring_action']++;
                    $stats['overdue'] += (int) ($case->due_at?->startOfDay()->lt($cutoff) ?? false);
                }
            }
        }

        return [
            'stats' => (object) ($stats + ['total' => array_sum($received), 'completed' => array_sum($completed)]),
            'stageChartData' => [
                'labels' => $months->map(fn (CarbonInterface $month) => $month->format('M'))->all(),
                'monthLabels' => $months->map(fn (CarbonInterface $month) => $month->format('F Y'))->all(),
                'series' => $series,
                'total' => array_sum(array_column($series, $cutoff->month - 1)),
            ],
            'monthlyTrendData' => [
                'labels' => $months->map(fn (CarbonInterface $month) => $month->format('M Y'))->all(),
                'received' => $received,
                'completed' => $completed,
            ],
        ];
    }

    private function stageTransitions(JapicCertificationProcessing $case): Collection
    {
        $history = $case->histories;
        $transitions = $history->map(fn (JapicCertificationHistory $entry) => ['at' => $entry->occurred_at, 'status' => $entry->to_status]);
        $completion = $history->firstWhere('to_status', JapicCertificationStatus::Completed);
        $completedAt = $completion?->occurred_at ?? $case->completed_at;
        // Intake always opens Pending. Use dedicated milestones only if the corresponding event is absent.
        if ($case->started_at !== null && ! $history->contains('to_status', JapicCertificationStatus::Drafting)
            && ($completedAt === null || $case->started_at < $completedAt)) {
            $transitions->push(['at' => $case->started_at, 'status' => JapicCertificationStatus::Drafting]);
        }
        if ($completion === null && $completedAt !== null) {
            $transitions->push(['at' => $completedAt, 'status' => JapicCertificationStatus::Completed]);
        }

        return $transitions->sortBy('at');
    }
}
