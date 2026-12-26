<?php

namespace App\Http\Controllers\Pswdo;

use App\Enums\PswdoEnrollmentDocumentType;
use App\Http\Controllers\Controller;
use App\Models\PswdoEnrollment;
use App\Services\PswdoEligibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, PswdoEligibilityService $eligibility): View
    {
        Gate::authorize('viewAny', PswdoEnrollment::class);

        $enrollments = PswdoEnrollment::query()
            ->whereHas('surfacedFormerRebel', fn ($query) => $eligibility->apply($query))
            ->with([
                'documents',
                'surfacedFormerRebel.municipality',
                'surfacedFormerRebel.barangay',
            ])
            ->latest('updated_at')
            ->get();

        $now = now()->toImmutable();
        $documentTypes = PswdoEnrollmentDocumentType::cases();
        $requiredDocuments = count($documentTypes);
        $records = $enrollments->map(fn (PswdoEnrollment $enrollment) => [
            'received' => $enrollment->created_at,
            'uploads' => $enrollment->documents->filter->isConfirmedFinal()
                ->mapWithKeys(fn ($document) => [$document->document_type->value => $document->uploaded_at]),
        ]);
        $reportingYears = $records->flatMap(fn (array $record) => [$record['received'], ...$record['uploads']->values()])
            ->filter(fn ($date) => $date !== null && $date <= $now)
            ->map(fn ($date) => $date->year)
            ->push($now->year)->unique()->sortDesc()->values()->all();
        $requestedYear = $request->query('chart_year');
        $reportingYear = is_string($requestedYear) && preg_match('/^[0-9]{4}$/D', $requestedYear)
            && in_array((int) $requestedYear, $reportingYears, true)
            ? (int) $requestedYear
            : $now->year;
        $start = $now->setDate($reportingYear, 1, 1)->startOfDay();
        $cutoff = $reportingYear === $now->year ? $now : $start->endOfYear();
        $monthlyCounts = array_merge(array_fill(0, $cutoff->month, 0), array_fill(0, 12 - $cutoff->month, null));
        $received = $completed = $monthlyCounts;
        $eligibleAtCutoff = $requiringCompletion = 0;
        $confirmedByType = array_fill_keys(array_column($documentTypes, 'value'), 0);

        foreach ($records as $record) {
            $intake = $record['received'];
            if ($intake === null || $intake > $cutoff) {
                continue;
            }
            $eligibleAtCutoff++;
            if ($intake >= $start) {
                $received[$intake->month - 1]++;
            }

            $uploads = $record['uploads']->filter(fn ($date) => $date <= $cutoff);
            foreach ($uploads as $type => $date) {
                $confirmedByType[$type]++;
            }
            if ($uploads->count() < $requiredDocuments) {
                $requiringCompletion++;

                continue;
            }
            $completedAt = $uploads->max();
            if ($completedAt >= $start) {
                $completed[$completedAt->month - 1]++;
            }
        }

        $documentCompletion = collect($documentTypes)
            ->map(function (PswdoEnrollmentDocumentType $type) use ($confirmedByType, $eligibleAtCutoff): array {
                $done = $confirmedByType[$type->value];

                return [
                    'key' => $type->value,
                    'label' => $type->label(),
                    'completed' => $done,
                    'expected' => $eligibleAtCutoff,
                    'percentage' => $eligibleAtCutoff > 0 ? (int) round($done / $eligibleAtCutoff * 100) : 0,
                ];
            })
            ->values();

        $months = collect(range(0, 11))->map(fn (int $offset) => $start->addMonths($offset));
        $monthlyTrend = [
            'labels' => $months->map->format('M')->all(),
            'monthLabels' => $months->map->format('F Y')->all(),
            'received' => $received,
            'completed' => $completed,
        ];

        $attentionCases = $enrollments
            ->reject->isCompleted()
            ->sortBy([
                fn (PswdoEnrollment $a, PswdoEnrollment $b) => $a->completedDocumentCount() <=> $b->completedDocumentCount(),
                fn (PswdoEnrollment $a, PswdoEnrollment $b) => ($a->created_at?->timestamp ?? 0) <=> ($b->created_at?->timestamp ?? 0),
            ])
            ->take(8)
            ->values();

        return view('pswdo.dashboard', [
            'reportingYears' => $reportingYears,
            'reportingYear' => $reportingYear,
            'reportingPeriod' => 'As of '.$reportingYear,
            'received' => array_sum($received),
            'requiringCompletion' => $requiringCompletion,
            'completed' => array_sum($completed),
            'hasEligibleEnrollments' => $enrollments->isNotEmpty(),
            'requiredDocuments' => $requiredDocuments,
            'documentCompletion' => $documentCompletion,
            'monthlyTrend' => $monthlyTrend,
            'attentionCases' => $attentionCases,
        ]);
    }
}
