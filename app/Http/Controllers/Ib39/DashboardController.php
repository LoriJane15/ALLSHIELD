<?php

namespace App\Http\Controllers\Ib39;

use App\Enums\Ib39CdrStatus;
use App\Enums\Ib39FeaOverallStatus;
use App\Http\Controllers\Controller;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\MapBarangay;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $classifications = MapBarangay::legend();

        $areas = MapBarangay::query()
            ->with(['barangayRecord.municipality', 'latestColorHistory'])
            ->whereNotNull('status')
            ->whereHas('colorHistories')
            ->get();

        $statusCounts = $areas->countBy(fn (MapBarangay $area) => $area->latestColorHistory?->status)
            ->filter(fn (int $count, ?string $status) => $status !== null && $status !== '');

        $highestClassification = $classifications[0]['status'] ?? 'Konsolidado';

        $activeFrs = Ib39SurfacedFormerRebel::query()
            ->whereDoesntHave('cancellation')
            ->with([
                'cdrProcessing.finalDocument',
                'japicCertificationProcessing.currentFinalVersion',
                'pswdoEnrollment.documents',
                'feaProcessing.documents',
                'cancellation:id,ib39_surfaced_former_rebel_id',
            ])
            ->get();

        $cdrPendingCount = 0;
        $japicStageCount = 0;
        $pswdoStageCount = 0;
        $pswdoCompletedCount = 0;
        $activeFeaCount = 0;

        $attentionItems = collect();

        foreach ($activeFrs as $fr) {
            $cdrCompleted = $fr->hasCompletedCdrWithCurrentFinalDocument();
            $japicCompleted = $cdrCompleted && $fr->hasCompletedJapicCertificationWithCurrentFinalDocument();
            $pswdoCompleted = $japicCompleted && ($fr->pswdoEnrollment?->isCompleted() ?? false);

            if (! $cdrCompleted) {
                $cdrPendingCount++;
                $cdrStatus = $fr->cdrProcessing?->status?->value ?? Ib39CdrStatus::Pending->value;
                $date = $fr->surfaced_at ?? $fr->created_at;
                $attentionItems->push([
                    'type' => 'CDR',
                    'reference' => $fr->reference_number,
                    'concern' => $cdrStatus,
                    'date' => $date?->format('M d, Y') ?? '—',
                    'sort_at' => $date?->timestamp ?? PHP_INT_MAX,
                    'url' => $fr->cdrProcessing
                        ? route('ib39.cdr.show', $fr->cdrProcessing)
                        : route('ib39.fr-profiles.show', $fr),
                ]);
            } elseif (! $japicCompleted) {
                $japicStageCount++;
            } elseif (! $pswdoCompleted) {
                $pswdoStageCount++;
            } else {
                $pswdoCompletedCount++;
            }

            if ($fr->possessed_firearms && $fr->feaProcessing) {
                $fr->feaProcessing->setRelation('surfacedFormerRebel', $fr);
                $feaStatus = $fr->feaProcessing->overallStatus();

                if (! in_array($feaStatus, [Ib39FeaOverallStatus::Completed, Ib39FeaOverallStatus::NotApplicable], true)) {
                    $activeFeaCount++;

                    if ($feaStatus === Ib39FeaOverallStatus::ForCompliance) {
                        $feaDate = $fr->feaProcessing->updated_at ?? $fr->feaProcessing->created_at;
                        $attentionItems->push([
                            'type' => 'FEA',
                            'reference' => $fr->reference_number,
                            'concern' => $feaStatus->value,
                            'date' => $feaDate?->format('M d, Y') ?? '—',
                            'sort_at' => $feaDate?->timestamp ?? PHP_INT_MAX,
                            'url' => route('ib39.fea.show', $fr->feaProcessing),
                        ]);
                    }
                }
            }
        }

        $geoReviewAreas = MapBarangay::query()
            ->with('barangayRecord.municipality')
            ->whereNotNull('status')
            ->where(function ($query) {
                $query->whereNull('barangay_id')
                    ->orWhereNull('geometry');
            })
            ->orderBy('updated_at')
            ->orderBy('id')
            ->take(5)
            ->get();

        foreach ($geoReviewAreas as $area) {
            $municipality = $area->barangayRecord?->municipality?->name ?? $area->municipality;
            $barangay = $area->barangayRecord?->name ?? $area->barangay;
            $label = collect([$barangay, $municipality])->filter()->implode(', ');
            $attentionItems->push([
                'type' => 'Area',
                'reference' => $label ?: 'Unassigned Area',
                'concern' => $area->barangay_id === null ? 'Unresolved barangay' : 'Missing boundary',
                'date' => $area->updated_at?->format('M d, Y') ?? '—',
                'sort_at' => $area->updated_at?->timestamp ?? PHP_INT_MAX,
                'url' => route('ib39.areas.index', ['search' => $barangay]),
            ]);
        }

        $attentionItems = $attentionItems
            ->sortBy([
                ['sort_at', 'asc'],
                ['type', 'asc'],
                ['reference', 'asc'],
            ])
            ->take(5)
            ->values();

        $stageTotal = $cdrPendingCount + $japicStageCount + $pswdoStageCount;
        $stageChartData = [
            'labels' => ['CDR', 'JAPIC Certification', 'PSWDO Enrollment'],
            'counts' => [$cdrPendingCount, $japicStageCount, $pswdoStageCount],
            'percentages' => [
                $stageTotal > 0 ? round(($cdrPendingCount / $stageTotal) * 100, 1) : 0,
                $stageTotal > 0 ? round(($japicStageCount / $stageTotal) * 100, 1) : 0,
                $stageTotal > 0 ? round(($pswdoStageCount / $stageTotal) * 100, 1) : 0,
            ],
            'total' => $stageTotal,
            'pswdo_completed' => $pswdoCompletedCount,
        ];

        $classificationSummary = collect($classifications)->map(function (array $classification) use ($statusCounts) {
            $name = $classification['status'];

            return [
                'status' => $name,
                'color' => $classification['color'],
                'label' => $classification['label'] ?? '',
                'count' => (int) ($statusCounts[$name] ?? 0),
            ];
        })->values();

        $stats = [
            'mapped' => $areas->count(),
            'total_frs' => (int) $areas->sum(fn (MapBarangay $area) => $area->latestColorHistory?->frs ?? 0),
            'registered_frs' => $activeFrs->count(),
            'cdr_pending' => $cdrPendingCount,
            'active_fea' => $activeFeaCount,
            'highest_threat_status' => $highestClassification,
            'highest_threat_count' => (int) ($statusCounts[$highestClassification] ?? 0),
        ];

        return view('ib39.dashboard', [
            'stats' => $stats,
            'statusCounts' => $statusCounts,
            'classifications' => $classifications,
            'classificationSummary' => $classificationSummary,
            'stageChartData' => $stageChartData,
            'attentionItems' => $attentionItems,
        ]);
    }
}
