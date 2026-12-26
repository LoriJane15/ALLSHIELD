<?php

namespace App\Http\Controllers\Mblrc;

use App\Http\Controllers\Controller;
use App\Models\FormerRebel;
use App\Models\FrProgramStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PROGRAM_SERIES = [
        'Not-Started' => 'not_started',
        'On-going' => 'ongoing',
        'Completed' => 'completed',
        FrProgramStatus::NOT_COMPLETED => 'not_completed',
    ];

    private const NEARING_COMPLETION_DAYS = 14;

    public function index(Request $request): View
    {
        $today = now()->toImmutable()->startOfDay();
        ['years' => $reportingYears, 'year' => $reportingYear, 'start' => $start, 'until' => $until] =
            $this->reportingPeriod($request, $today);
        $firstDate = $start->toDateString();
        $nextDate = $until->toDateString();

        $counts = $this->programRecords()
            ->whereIn('reintegration_status', ['Completed', FrProgramStatus::NOT_COMPLETED])
            ->where('reintegration_date', '>=', $firstDate)
            ->where('reintegration_date', '<', $nextDate)
            ->selectRaw('reintegration_status, COUNT(*) AS total')
            ->groupBy('reintegration_status')->pluck('total', 'reintegration_status');

        $stats = [
            'registered' => FormerRebel::query()->where('registered_at', '>=', $firstDate)->where('registered_at', '<', $nextDate)->count(),
            'ongoing' => $reportingYear === $today->year ? $this->programRecords()->where('reintegration_status', 'On-going')->count() : null,
            'completed' => (int) $counts->get('Completed', 0),
            'not_completed' => (int) $counts->get(FrProgramStatus::NOT_COMPLETED, 0),
        ];

        $attention = $this->attentionCases();

        $reportingPeriod = 'As of '.$reportingYear;

        return view('mblrc.dashboard', compact('stats', 'attention', 'reportingYears', 'reportingYear', 'reportingPeriod'));
    }

    public function analytics(Request $request): JsonResponse
    {
        ['start' => $start, 'until' => $until] = $this->reportingPeriod($request, now()->toImmutable()->startOfDay());
        $months = collect(range(0, 11))->map(fn (int $offset) => $start->addMonths($offset));
        $monthKeys = $months->map(fn ($month) => $month->format('Y-m'))->all();
        $monthCounts = $months->mapWithKeys(fn ($month) => [$month->format('Y-m') => $month < $until ? 0 : null])->all();
        $program = array_fill_keys(self::PROGRAM_SERIES, $monthCounts);
        $reasons = array_fill_keys($monthKeys, []);
        $recordsInPeriod = false;

        $records = $this->programRecords()
            ->where('reintegration_date', '>=', $start->toDateString())
            ->where('reintegration_date', '<', $until->toDateString())
            ->select(['reintegration_status', 'reintegration_date'])
            ->selectRaw('CASE WHEN reintegration_status = ? THEN non_completion_reason END AS non_completion_reason', [FrProgramStatus::NOT_COMPLETED])
            ->cursor();

        // Only the current status and its recorded date are available.
        foreach ($records as $record) {
            $recordsInPeriod = true;
            $month = $record->reintegration_date->format('Y-m');
            $program[self::PROGRAM_SERIES[$record->reintegration_status]][$month]++;

            if ($record->reintegration_status === FrProgramStatus::NOT_COMPLETED) {
                $reason = Str::squish($record->non_completion_reason ?? '');
                $reasons[$month][$reason] = ($reasons[$month][$reason] ?? 0) + 1;
            }
        }

        $statusLabels = [];
        foreach (self::PROGRAM_SERIES as $status => $key) {
            $statusLabels[$key] = FrProgramStatus::STATUS_LABELS[$status];
        }

        return response()->json([
            'labels' => $months->map(fn ($month) => $month->format('M')),
            'month_names' => $months->map(fn ($month) => $month->format('F Y')),
            'program' => array_map('array_values', $program),
            'status_labels' => $statusLabels,
            'reasons' => array_values(array_map($this->summarizeReasons(...), $reasons)),
            'empty_message' => match (true) {
                $recordsInPeriod => null,
                $this->programRecords()->exists() => 'No program statuses have a recorded date in this reporting period.',
                default => 'No reintegration records available for this period.',
            },
        ], 200, ['Cache-Control' => 'private, no-store'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    private function reportingPeriod(Request $request, CarbonImmutable $today): array
    {
        $tomorrow = $today->addDay()->toDateString();
        $registrations = FormerRebel::query()->where('registered_at', '<', $tomorrow)
            ->distinct()->pluck('registered_at');
        $programDates = $this->programRecords()->where('reintegration_date', '<', $tomorrow)
            ->distinct()->pluck('reintegration_date');
        $years = $registrations->concat($programDates)->map(fn ($date) => $date->year)
            ->push($today->year)->unique()->sortDesc()->values()->all();

        $requested = $request->query('chart_year');
        $year = is_string($requested) && preg_match('/^[0-9]{4}$/D', $requested) && in_array((int) $requested, $years, true)
            ? (int) $requested
            : $today->year;
        $start = $today->setDate($year, 1, 1);

        return [
            'years' => $years,
            'year' => $year,
            'start' => $start,
            'until' => $year === $today->year ? $today->addDay() : $start->addYear(),
        ];
    }

    private function programRecords(): Builder
    {
        return FrProgramStatus::query()
            ->join('former_rebels', 'former_rebels.id', '=', 'fr_program_statuses.former_rebel_id')
            ->whereIn('reintegration_status', array_keys(self::PROGRAM_SERIES));
    }

    private function summarizeReasons(array $counts): array
    {
        $missing = $counts[''] ?? 0;
        unset($counts['']);
        ksort($counts, SORT_STRING);
        arsort($counts);

        $summary = [];
        foreach (array_slice($counts, 0, 3, true) as $reason => $count) {
            $summary[] = ['label' => Str::limit((string) $reason, 32, '…'), 'count' => $count];
        }
        if ($missing > 0) {
            $summary[] = ['label' => 'Reason not recorded', 'count' => $missing];
        }
        $other = array_sum(array_slice($counts, 3));
        if ($other > 0) {
            $summary[] = ['label' => 'Other recorded reasons', 'count' => $other];
        }

        return $summary;
    }

    private function attentionCases(): Collection
    {
        $today = today();
        $soon = $today->copy()->addDays(self::NEARING_COMPLETION_DAYS);
        $records = $this->programRecords()
            ->where('reintegration_status', '<>', 'Completed')
            ->select(['former_rebel_id', 'classified_id', 'reintegration_status', 'reintegration_date', 'non_completion_reason'])
            ->cursor();

        return $records->map(function (FrProgramStatus $record) use ($today, $soon): ?array {
            $status = $record->reintegration_status;
            $date = $record->reintegration_date;
            $due = $status === 'On-going' ? $date?->copy()->addMonthsNoOverflow(3) : null;
            [$priority, $message, $timing] = match (true) {
                $due !== null && $due->lt($today) => [1, 'Past estimated completion', 'Estimated due '.$due->format('M j, Y')],
                $due !== null && $due->lte($soon) => [2, 'Nearing estimated completion', 'Estimated due '.$due->format('M j, Y')],
                $status === FrProgramStatus::NOT_COMPLETED && Str::squish($record->non_completion_reason ?? '') === '' => [3, 'Reason not recorded', $date?->format('M j, Y') ?? 'Outcome date missing'],
                $status === 'Not-Started' && $date === null => [4, 'Review program start', 'Program date missing'],
                default => [null, null, null],
            };

            if ($priority === null) {
                return null;
            }

            return [
                'reference' => $record->classified_id,
                'profile_url' => route('mblrc.fr.show', $record->former_rebel_id),
                'status' => FrProgramStatus::STATUS_LABELS[$status],
                'timing' => $timing,
                'message' => $message,
                'priority' => $priority,
                'due' => $due?->toDateString() ?? '',
                'id' => $record->former_rebel_id,
            ];
        })->filter()->sortBy([['priority', 'asc'], ['due', 'asc'], ['id', 'asc']])->take(5)->collect();
    }

    /** Distribution stats for pie/bar widgets. */
    public function statistics(): JsonResponse
    {
        return response()->json([
            'status' => FormerRebel::select('status', DB::raw('COUNT(*) as count'))
                ->groupBy('status')->pluck('count', 'status'),
            'gender' => FormerRebel::select('gender', DB::raw('COUNT(*) as count'))
                ->whereNotNull('gender')->groupBy('gender')->pluck('count', 'gender'),
            'batch' => FormerRebel::select('batch_year', DB::raw('COUNT(*) as count'))
                ->whereNotNull('batch_year')->groupBy('batch_year')->orderBy('batch_year')->pluck('count', 'batch_year'),
        ]);
    }
}
