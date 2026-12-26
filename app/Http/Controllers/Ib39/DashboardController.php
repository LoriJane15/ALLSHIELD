<?php

namespace App\Http\Controllers\Ib39;

use App\Enums\Ib39CdrStatus;
use App\Enums\Ib39FeaOverallStatus;
use App\Http\Controllers\Controller;
use App\Models\ColorHistory;
use App\Models\Ib39CdrProcessing;
use App\Models\Ib39CdrStatusHistory;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\MapBarangay;
use App\Models\PswdoEnrollment;
use App\Services\PswdoEligibilityService;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, PswdoEligibilityService $eligibility): View
    {
        $now = Carbon::now()->toImmutable();
        $cases = Ib39SurfacedFormerRebel::query()
            ->whereDoesntHave('cancellation')
            ->with([
                'cdrProcessing:id,ib39_surfaced_former_rebel_id,status,created_at,started_at,completed_at',
                'feaProcessing:id,ib39_surfaced_former_rebel_id,created_at,updated_at',
                'feaProcessing.documents:id,fea_processing_id,is_required,status,compliance_status',
            ])
            ->get(['id', 'reference_number', 'possessed_firearms', 'created_at']);

        $areas = MapBarangay::query()
            ->select(['id', 'barangay_id', 'barangay', 'municipality', 'status', 'updated_at'])
            ->selectRaw('CASE WHEN geometry IS NULL THEN 1 ELSE 0 END AS missing_boundary')
            ->with([
                'barangayRecord.municipality',
                'colorHistories' => fn ($query) => $query
                    ->select(['id', 'map_barangay_id', 'status', 'frs', 'effective_date'])
                    ->whereNotNull('effective_date')
                    ->orderByDesc('effective_date')
                    ->orderByDesc('id'),
            ])
            ->get();

        $years = $this->reportingYears($cases, $areas, $now->year);
        $query = $request->query();
        $year = $query['chart_year'] ?? null;
        $selectedYear = is_string($year) && preg_match('/^[0-9]{4}$/D', $year) && in_array((int) $year, $years, true)
            ? (int) $year
            : $now->year;
        $isCurrentYear = $selectedYear === $now->year;
        $periodStart = $now->setDate($selectedYear, 1, 1)->startOfDay();
        $cutoff = $isCurrentYear ? $now->startOfDay() : $periodStart->setDate($selectedYear, 12, 31);
        $periodEnd = $cutoff->addDay();
        $period = 'As of '.$selectedYear;
        $months = collect(range(0, 11))->map(fn (int $offset) => $periodStart->addMonths($offset));
        $monthlyCounts = array_fill(1, 12, 0);
        $registeredFrs = 0;

        $cdrs = collect();
        $feaCounts = $this->emptyStatusCounts([
            Ib39FeaOverallStatus::Pending,
            Ib39FeaOverallStatus::ReadyForProcessing,
            Ib39FeaOverallStatus::Processing,
            Ib39FeaOverallStatus::ForCompliance,
            Ib39FeaOverallStatus::Completed,
            Ib39FeaOverallStatus::NotApplicable,
        ]);
        $readyFeaCases = $this->readyFeaCases($eligibility);
        $activeFea = 0;
        $attention = collect();

        foreach ($cases as $case) {
            if ($case->created_at !== null && $case->created_at < $periodEnd) {
                $registeredFrs++;
                if ($case->created_at >= $periodStart) {
                    $monthlyCounts[$case->created_at->month]++;
                }
            }

            $cdr = $case->cdrProcessing;
            if ($cdr !== null) {
                if ($cdr->created_at !== null && $cdr->created_at < $periodEnd) {
                    $cdrs->push($cdr);
                }
                if ($cdr->status !== Ib39CdrStatus::Completed) {
                    $attention->push($this->attentionItem(
                        2, 'CDR', $case->reference_number, $cdr->status->value,
                        $cdr->created_at, route('ib39.cdr.show', $cdr), $cdr->id,
                    ));
                }
            }

            $fea = $case->feaProcessing;
            if ($fea === null) {
                continue;
            }

            $ready = $readyFeaCases->has($case->id);
            $status = $case->possessed_firearms ? $fea->statusFromDocuments() : Ib39FeaOverallStatus::NotApplicable;
            // Match overallStatus() when all requirements are completed before the workspace is unlocked.
            if ($status === Ib39FeaOverallStatus::Completed && ! $ready) {
                $status = Ib39FeaOverallStatus::Processing;
            }
            $actionable = $ready && $status !== Ib39FeaOverallStatus::Completed && $status !== Ib39FeaOverallStatus::NotApplicable;
            if ($fea->created_at !== null && $fea->created_at >= $periodStart && $fea->created_at < $periodEnd) {
                $feaCounts[$status->value]++;
                $activeFea += (int) $actionable;
            }
            if ($status === Ib39FeaOverallStatus::ForCompliance || $actionable) {
                $attention->push($this->attentionItem(
                    $status === Ib39FeaOverallStatus::ForCompliance ? 1 : 3,
                    'FEA', $case->reference_number, $status->value,
                    $fea->updated_at ?? $fea->created_at, route('ib39.fea.show', $fea), $fea->id,
                ));
            }
        }

        // Include later transitions so a milestone cannot stand in for a history event after the selected cutoff.
        $cdrHistory = $cdrs->isEmpty() ? collect() : Ib39CdrStatusHistory::query()
            ->whereIntegerInRaw('cdr_processing_id', $cdrs->pluck('id')->all())
            ->whereNotNull('created_at')
            ->where(fn ($query) => $query->whereNull('from_status')->orWhereColumn('from_status', '!=', 'to_status'))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['cdr_processing_id', 'created_at', 'to_status'])
            ->groupBy('cdr_processing_id');

        $cdrRequiringCompletion = 0;
        foreach ($cdrs as $cdr) {
            // Keep the existing annual summary cohort and its fallback rules.
            if ($cdr->completed_at !== null && $cdr->completed_at < $periodStart) {
                continue;
            }

            $latest = $cdrHistory->get($cdr->id)?->last(fn (Ib39CdrStatusHistory $entry) => $entry->created_at < $periodEnd);
            $status = $latest?->to_status ?? match (true) {
                $cdr->completed_at !== null && $cdr->completed_at < $periodEnd => Ib39CdrStatus::Completed,
                $cdr->started_at !== null && $cdr->started_at < $periodEnd => Ib39CdrStatus::Ongoing,
                default => Ib39CdrStatus::Pending,
            };
            $cdrRequiringCompletion += (int) ($status !== Ib39CdrStatus::Completed);
        }

        $rules = collect(MapBarangay::legend())->keyBy('status');
        $areaCounts = $rules->map(fn () => 0)->all();
        $minimums = $rules->pluck('minimum');
        $ranges = $rules->values()->map(function (array $rule, int $index) use ($minimums): string {
            if (filled($rule['label'])) {
                return $rule['label'];
            }

            $minimum = $rule['minimum'];

            return $index === 0 ? "$minimum or more Former Rebels" : $minimum.'–'.($minimums[$index - 1] - 1).' Former Rebels';
        })->all();
        foreach ($areas as $area) {
            // Past reports can show recorded classifications for areas that have since been removed.
            if (! $isCurrentYear || $area->status !== null) {
                $effective = $area->colorHistories->first(fn (ColorHistory $entry) => $entry->effective_date <= $cutoff);
                if ($this->areaConcern($area, $effective) === null) {
                    $status = MapBarangay::classify($effective->frs)['status'];
                    if (isset($areaCounts[$status])) {
                        $areaCounts[$status]++;
                    }
                }
            }

            if ($area->status === null) {
                continue;
            }

            $history = $area->colorHistories->first();
            $barangay = $area->barangayRecord;
            $concern = $this->areaConcern($area, $history);
            if ($concern === null && ! isset($areaCounts[MapBarangay::classify($history->frs)['status']])) {
                $concern = 'Needs Classification';
            }

            if ($concern !== null || $area->missing_boundary) {
                $name = $barangay?->name ?? $area->barangay;
                $municipality = $barangay?->municipality?->name ?? $area->municipality;
                $reference = collect([$name, $municipality])->filter()->implode(', ') ?: 'Unassigned Area';
                $attention->push($this->attentionItem(
                    $concern !== null ? 4 : 5, 'Area', $reference, $concern ?? 'Missing boundary',
                    $concern !== null ? ($history?->effective_date ?? $area->updated_at) : $area->updated_at,
                    route('ib39.areas.index', ['search' => $name]), $area->id,
                ));
            }
        }

        return view('ib39.dashboard', [
            'stats' => [
                'registered_frs' => $registeredFrs,
                'cdr_requiring_completion' => $cdrRequiringCompletion,
                'active_fea' => $activeFea,
                'konsolidado_barangays' => $areaCounts['Konsolidado'] ?? 0,
            ],
            'charts' => [
                'cdr' => [...$this->cdrMonthlyHistory($cdrs, $cdrHistory, $months, $periodEnd), 'period' => $period],
                'fea' => [...$this->distribution($feaCounts), 'period' => $period],
                'registrations' => [
                    'labels' => $months->map(fn (CarbonInterface $month) => $month->format('M'))->all(),
                    'counts' => array_values($monthlyCounts),
                    'period' => $period,
                ],
                'geography' => [
                    ...$this->distribution($areaCounts),
                    'ranges' => $ranges,
                    'colors' => $rules->pluck('color')->all(),
                    'period' => $period,
                ],
            ],
            'reportingFilter' => [
                'years' => $years,
                'year' => $selectedYear,
                'asOf' => $period,
                'query' => Arr::except($query, ['chart_year', 'year', 'month']),
            ],
            'attentionItems' => $attention
                ->sortBy([['priority', 'asc'], ['sort_at', 'asc'], ['id', 'asc']])
                ->take(5)
                ->values(),
        ]);
    }

    private function cdrMonthlyHistory(Collection $cdrs, Collection $history, Collection $months, CarbonInterface $periodEnd): array
    {
        $ends = $months->map(fn (CarbonInterface $month) => $month < $periodEnd ? $month->addMonth()->min($periodEnd) : null);
        $series = array_fill_keys(
            array_column(Ib39CdrStatus::cases(), 'value'),
            $ends->map(fn (?CarbonInterface $end) => $end === null ? null : 0)->all(),
        );

        foreach ($cdrs as $cdr) {
            $transitions = $this->cdrTransitions($cdr, $history->get($cdr->id, collect()));
            foreach ($ends as $index => $end) {
                if ($end === null || $cdr->created_at >= $end) {
                    continue;
                }

                $status = $transitions->last(fn (array $transition) => $transition['at'] < $end)['status'] ?? Ib39CdrStatus::Pending;
                $series[$status->value][$index]++;
            }
        }

        return [
            'labels' => $months->map(fn (CarbonInterface $month) => $month->format('M'))->all(),
            'monthLabels' => $months->map(fn (CarbonInterface $month) => $month->format('F Y'))->all(),
            'series' => $series,
            'reportedMonths' => $ends->filter()->count(),
            'hasRecords' => $cdrs->isNotEmpty(),
        ];
    }

    private function cdrTransitions(Ib39CdrProcessing $cdr, Collection $history): Collection
    {
        $transitions = $history->map(fn (Ib39CdrStatusHistory $entry) => ['at' => $entry->created_at, 'status' => $entry->to_status]);
        $completion = $history->firstWhere('to_status', Ib39CdrStatus::Completed);
        $completedAt = $completion?->created_at ?? $cdr->completed_at;

        if ($cdr->started_at !== null && ! $history->contains('to_status', Ib39CdrStatus::Ongoing)
            && ($completedAt === null || $cdr->started_at < $completedAt)) {
            $transitions->push(['at' => $cdr->started_at, 'status' => Ib39CdrStatus::Ongoing]);
        }
        if ($completion === null && $completedAt !== null) {
            $transitions->push(['at' => $completedAt, 'status' => Ib39CdrStatus::Completed]);
        }

        return $transitions->sortBy('at');
    }

    private function reportingYears(Collection $cases, Collection $areas, int $currentYear): array
    {
        $years = [$currentYear => true];
        foreach ($cases as $case) {
            $cdr = $case->cdrProcessing;
            foreach ([$case->created_at, $cdr?->created_at, $cdr?->started_at, $cdr?->completed_at, $case->feaProcessing?->created_at] as $date) {
                if ($date !== null && $date->year <= $currentYear) {
                    $years[$date->year] = true;
                }
            }
        }
        foreach ($areas as $area) {
            if ($area->barangayRecord?->municipality !== null) {
                foreach ($area->colorHistories as $history) {
                    if ($history->effective_date->year <= $currentYear) {
                        $years[$history->effective_date->year] = true;
                    }
                }
            }
        }

        $years = array_keys($years);
        rsort($years, SORT_NUMERIC);

        return $years;
    }

    private function areaConcern(MapBarangay $area, ?ColorHistory $history): ?string
    {
        return match (true) {
            $area->barangayRecord?->municipality === null => 'Unresolved barangay',
            $history === null => 'Needs Classification (no effective record)',
            $history->frs === null => 'Needs Classification (missing reported Former Rebel count)',
            blank($history->status) || $history->frs < 0 => 'Needs Classification',
            default => null,
        };
    }

    private function readyFeaCases(PswdoEligibilityService $eligibility): Collection
    {
        // Batch the eligibility and completed-enrollment checks used by the FEA readiness service.
        $eligible = $eligibility->apply(Ib39SurfacedFormerRebel::query()
            ->where('possessed_firearms', true)
            ->whereHas('feaProcessing'))
            ->select('ib39_surfaced_former_rebels.id');

        return PswdoEnrollment::query()
            ->whereIn('ib39_surfaced_former_rebel_id', $eligible)
            ->with('documents:id,pswdo_enrollment_id,document_type,correct_document_type_confirmed,belongs_to_fr_confirmed,final_signed_confirmed,uploaded_at')
            ->get(['id', 'ib39_surfaced_former_rebel_id'])
            ->filter(fn (PswdoEnrollment $enrollment) => $enrollment->isCompleted())
            ->keyBy('ib39_surfaced_former_rebel_id');
    }

    private function emptyStatusCounts(array $statuses): array
    {
        return array_fill_keys(array_column($statuses, 'value'), 0);
    }

    private function distribution(array $counts): array
    {
        $total = array_sum($counts);

        return [
            'labels' => array_keys($counts),
            'counts' => array_values($counts),
            'percentages' => array_values(array_map(fn (int $count) => $total ? round($count / $total * 100, 1) : 0, $counts)),
        ];
    }

    private function attentionItem(int $priority, string $type, string $reference, string $concern, ?CarbonInterface $date, string $url, int $id): array
    {
        return [
            'priority' => $priority,
            'type' => $type,
            'reference' => $reference,
            'concern' => $concern,
            'date' => $date?->format('M j, Y'),
            'sort_at' => $date?->timestamp ?? PHP_INT_MAX,
            'url' => $url,
            'id' => $id,
        ];
    }
}
