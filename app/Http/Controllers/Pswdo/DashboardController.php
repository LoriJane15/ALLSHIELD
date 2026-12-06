<?php

namespace App\Http\Controllers\Pswdo;

use App\Enums\PswdoEnrollmentDocumentType;
use App\Http\Controllers\Controller;
use App\Models\PswdoEnrollment;
use App\Services\PswdoEligibilityService;
use Carbon\CarbonInterface;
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

        $requiredDocuments = count(PswdoEnrollmentDocumentType::cases());
        $total = $enrollments->count();
        $completedEnrollments = $enrollments->filter->isCompleted();
        $completed = $completedEnrollments->count();
        $requiringCompletion = $total - $completed;

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $completedAtFor = static function (PswdoEnrollment $enrollment): ?CarbonInterface {
            $timestamps = $enrollment->documents
                ->filter->isConfirmedFinal()
                ->pluck('uploaded_at')
                ->filter();

            if ($timestamps->isEmpty()) {
                return $enrollment->updated_at;
            }

            /** @var CarbonInterface $latest */
            $latest = $timestamps->sort()->last();

            return $latest;
        };

        $completedThisMonth = $completedEnrollments->filter(function (PswdoEnrollment $enrollment) use ($completedAtFor, $monthStart, $monthEnd): bool {
            $completedAt = $completedAtFor($enrollment);

            return $completedAt !== null && $completedAt->between($monthStart, $monthEnd);
        })->count();

        $confirmedDocuments = $enrollments->flatMap(
            fn (PswdoEnrollment $enrollment) => $enrollment->documents->filter->isConfirmedFinal()
        );

        $documentCompletion = collect(PswdoEnrollmentDocumentType::cases())
            ->map(function (PswdoEnrollmentDocumentType $type) use ($confirmedDocuments, $total): array {
                $done = $confirmedDocuments->where('document_type', $type)->count();
                $pct = $total > 0 ? (int) round(($done / $total) * 100) : 0;

                return [
                    'key' => $type->value,
                    'label' => $type->label(),
                    'completed' => $done,
                    'expected' => $total,
                    'percentage' => $pct,
                ];
            })
            ->values();

        // Last 12 calendar months trend: Eligible cases received vs PSWDO enrollments completed
        $months = collect();
        $cursor = now()->startOfMonth()->subMonths(11);
        for ($i = 0; $i < 12; $i++) {
            $months->push([
                'key' => $cursor->format('Y-m'),
                'label' => $cursor->format('M Y'),
                'received' => 0,
                'completed' => 0,
            ]);
            $cursor = $cursor->copy()->addMonth();
        }
        $trendMap = $months->keyBy('key')->all();

        foreach ($enrollments as $enrollment) {
            if ($enrollment->created_at) {
                $rKey = $enrollment->created_at->format('Y-m');
                if (isset($trendMap[$rKey])) {
                    $trendMap[$rKey]['received']++;
                }
            }
            if ($enrollment->isCompleted()) {
                $cAt = $completedAtFor($enrollment);
                if ($cAt) {
                    $cKey = $cAt->format('Y-m');
                    if (isset($trendMap[$cKey])) {
                        $trendMap[$cKey]['completed']++;
                    }
                }
            }
        }

        $monthlyTrend = [
            'labels' => array_column(array_values($trendMap), 'label'),
            'received' => array_column(array_values($trendMap), 'received'),
            'completed' => array_column(array_values($trendMap), 'completed'),
        ];

        $attentionCases = $enrollments
            ->reject->isCompleted()
            ->sortBy([
                fn (PswdoEnrollment $a, PswdoEnrollment $b) => $a->completedDocumentCount() <=> $b->completedDocumentCount(),
                fn (PswdoEnrollment $a, PswdoEnrollment $b) => ($a->created_at?->timestamp ?? 0) <=> ($b->created_at?->timestamp ?? 0),
            ])
            ->take(8)
            ->values();

        $accountNotifications = collect();
        try {
            $accountNotifications = $request->user()->notifications()->latest()->limit(6)->get()->map(function ($item): array {
                $title = data_get($item->data, 'title')
                    ?? data_get($item->data, 'subject')
                    ?? 'PSWDO Notification';
                $message = data_get($item->data, 'message')
                    ?? data_get($item->data, 'body')
                    ?? '';

                return [
                    'id' => $item->id,
                    'title' => $title,
                    'message' => $message,
                    'is_unread' => is_null($item->read_at),
                    'created_human' => $item->created_at?->diffForHumans() ?? '',
                    'open_url' => route('notifications.open', $item->id),
                ];
            });
        } catch (\Throwable) {
            $accountNotifications = collect();
        }

        return view('pswdo.dashboard', [
            'total' => $total,
            'requiringCompletion' => $requiringCompletion,
            'completedThisMonth' => $completedThisMonth,
            'completed' => $completed,
            'requiredDocuments' => $requiredDocuments,
            'documentCompletion' => $documentCompletion,
            'monthlyTrend' => $monthlyTrend,
            'attentionCases' => $attentionCases,
            'accountNotifications' => $accountNotifications,
        ]);
    }
}
