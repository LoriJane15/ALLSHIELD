<?php

namespace App\Http\Controllers\Ib39;

use App\Enums\Ib39CdrStatus;
use App\Enums\Ib39FeaOverallStatus;
use App\Http\Controllers\Controller;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\MapBarangay;
use App\Models\PswdoEnrollment;
use App\Services\PswdoEligibilityService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(PswdoEligibilityService $eligibility): View
    {
        $firstMonth = Carbon::now()->startOfMonth()->subMonths(11)->toImmutable();
        $months = collect(range(0, 11))->map(fn (int $offset) => $firstMonth->addMonths($offset));
        $monthlyCounts = $months->mapWithKeys(fn (CarbonInterface $month) => [$month->format('Y-m') => 0])->all();

        $cases = Ib39SurfacedFormerRebel::query()
            ->whereDoesntHave('cancellation')
            ->with([
                'cdrProcessing:id,ib39_surfaced_former_rebel_id,status,created_at',
                'feaProcessing:id,ib39_surfaced_former_rebel_id,created_at,updated_at',
                'feaProcessing.documents:id,fea_processing_id,is_required,status,compliance_status',
            ])
            ->get(['id', 'reference_number', 'possessed_firearms', 'created_at']);

        $cdrCounts = $this->emptyStatusCounts(Ib39CdrStatus::cases());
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
            $month = $case->created_at?->format('Y-m');
            if ($month !== null && isset($monthlyCounts[$month])) {
                $monthlyCounts[$month]++;
            }

            $cdr = $case->cdrProcessing;
            if ($cdr !== null) {
                $cdrCounts[$cdr->status->value]++;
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
            $feaCounts[$status->value]++;

            $actionable = $ready && $status !== Ib39FeaOverallStatus::Completed && $status !== Ib39FeaOverallStatus::NotApplicable;
            $activeFea += (int) $actionable;
            if ($status === Ib39FeaOverallStatus::ForCompliance || $actionable) {
                $attention->push($this->attentionItem(
                    $status === Ib39FeaOverallStatus::ForCompliance ? 1 : 3,
                    'FEA', $case->reference_number, $status->value,
                    $fea->updated_at ?? $fea->created_at, route('ib39.fea.show', $fea), $fea->id,
                ));
            }
        }

        $rules = collect(MapBarangay::legend())->keyBy('status');
        $areaCounts = $rules->map(fn () => 0)->all();
        $minimums = $rules->pluck('minimum');
        $ranges = $rules->values()->map(function (array $rule, int $index) use ($minimums): string {
            if (filled($rule['label'])) {
                return $rule['label'];
            }

            $minimum = $rule['minimum'];

            return $index === 0 ? "$minimum or more FRs" : $minimum.'–'.($minimums[$index - 1] - 1).' FRs';
        })->all();
        $areas = MapBarangay::query()
            ->select(['id', 'barangay_id', 'barangay', 'municipality', 'updated_at'])
            ->selectRaw('CASE WHEN geometry IS NULL THEN 1 ELSE 0 END AS missing_boundary')
            ->with(['barangayRecord.municipality', 'latestColorHistory'])
            ->whereNotNull('status')
            ->get();

        foreach ($areas as $area) {
            $history = $area->latestColorHistory;
            $barangay = $area->barangayRecord;
            $concern = match (true) {
                $barangay?->municipality === null => 'Unresolved barangay',
                $history === null => 'Needs Classification (no effective record)',
                $history->frs === null => 'Needs Classification (missing reported FR count)',
                $history->effective_date === null || blank($history->status) || $history->frs < 0 => 'Needs Classification',
                default => null,
            };

            if ($concern === null) {
                $status = MapBarangay::classify($history->frs)['status'];
                if (isset($areaCounts[$status])) {
                    $areaCounts[$status]++;
                } else {
                    $concern = 'Needs Classification';
                }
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
                'registered_frs' => $cases->count(),
                'cdr_requiring_completion' => $cdrCounts[Ib39CdrStatus::Pending->value] + $cdrCounts[Ib39CdrStatus::Ongoing->value],
                'active_fea' => $activeFea,
                'konsolidado_barangays' => $areaCounts['Konsolidado'] ?? 0,
            ],
            'charts' => [
                'cdr' => $this->distribution($cdrCounts),
                'fea' => $this->distribution($feaCounts),
                'registrations' => [
                    'labels' => $months->map(fn (CarbonInterface $month) => $month->format("M 'y"))->all(),
                    'counts' => array_values($monthlyCounts),
                ],
                'geography' => [
                    ...$this->distribution($areaCounts),
                    'ranges' => $ranges,
                    'colors' => $rules->pluck('color')->all(),
                ],
            ],
            'attentionItems' => $attention
                ->sortBy([['priority', 'asc'], ['sort_at', 'asc'], ['id', 'asc']])
                ->take(5)
                ->values(),
        ]);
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
