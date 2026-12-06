<?php

namespace App\Http\Controllers\Japic;

use App\Enums\JapicCertificationStatus;
use App\Http\Controllers\Controller;
use App\Models\JapicCertificationProcessing;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', JapicCertificationProcessing::class);
        $user = $request->user();
        $statuses = JapicCertificationStatus::cases();
        $statusSql = collect($statuses)->map(fn ($status) => "SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS status_{$status->name}")->implode(', ');
        $bindings = collect($statuses)->pluck('value')->all();

        $today = today()->toDateString();
        $monthStart = now()->startOfMonth()->toDateTimeString();
        $monthEnd = now()->endOfMonth()->toDateTimeString();

        $baseQuery = JapicCertificationProcessing::query()
            ->where(fn ($query) => $query->whereNull('assigned_to')->orWhere('assigned_to', $user->id));

        $stats = (clone $baseQuery)
            ->selectRaw("COUNT(*) AS total,
                SUM(CASE WHEN status NOT IN (?, ?) THEN 1 ELSE 0 END) AS requiring_action,
                SUM(CASE WHEN status NOT IN (?, ?) AND DATE(due_at) < ? THEN 1 ELSE 0 END) AS overdue,
                SUM(CASE WHEN status = ? AND completed_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS completed_this_month,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS cancelled,
                {$statusSql}", [
                JapicCertificationStatus::Completed->value,
                JapicCertificationStatus::Cancelled->value,
                JapicCertificationStatus::Completed->value,
                JapicCertificationStatus::Cancelled->value,
                $today,
                JapicCertificationStatus::Completed->value,
                $monthStart,
                $monthEnd,
                JapicCertificationStatus::Completed->value,
                JapicCertificationStatus::Cancelled->value,
                ...$bindings,
            ])->first();

        $statusCounts = collect($statuses)->mapWithKeys(fn ($status) => [
            $status->value => (int) ($stats->{'status_'.$status->name} ?? 0),
        ]);

        $stageOrder = [
            JapicCertificationStatus::Pending->value,
            JapicCertificationStatus::Drafting->value,
            JapicCertificationStatus::ForSigning->value,
            JapicCertificationStatus::AwaitingFinalUpload->value,
            JapicCertificationStatus::Completed->value,
        ];
        $stageCounts = array_map(fn (string $label) => (int) ($statusCounts[$label] ?? 0), $stageOrder);
        $stageTotal = array_sum($stageCounts);
        $stageChartData = [
            'labels' => $stageOrder,
            'counts' => $stageCounts,
            'percentages' => array_map(
                fn (int $count) => $stageTotal > 0 ? round(($count / $stageTotal) * 100, 1) : 0,
                $stageCounts
            ),
            'total' => $stageTotal,
        ];

        $windowStart = now()->startOfMonth()->subMonths(11);
        $months = collect(range(0, 11))->map(fn (int $offset) => $windowStart->copy()->addMonths($offset));
        $receivedByMonth = $months->mapWithKeys(fn (Carbon $month) => [$month->format('Y-m') => 0])->all();
        $completedByMonth = $receivedByMonth;

        $trendRows = (clone $baseQuery)
            ->where(function ($query) use ($windowStart) {
                $query->where('received_at', '>=', $windowStart)
                    ->orWhere('completed_at', '>=', $windowStart);
            })
            ->get(['received_at', 'completed_at', 'status']);

        foreach ($trendRows as $row) {
            if ($row->received_at) {
                $key = $row->received_at->format('Y-m');
                if (array_key_exists($key, $receivedByMonth)) {
                    $receivedByMonth[$key]++;
                }
            }
            if ($row->status === JapicCertificationStatus::Completed && $row->completed_at) {
                $key = $row->completed_at->format('Y-m');
                if (array_key_exists($key, $completedByMonth)) {
                    $completedByMonth[$key]++;
                }
            }
        }

        $monthlyTrendData = [
            'labels' => $months->map(fn (Carbon $month) => $month->format('M Y'))->all(),
            'received' => array_values($receivedByMonth),
            'completed' => array_values($completedByMonth),
        ];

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

        $notifications = $user->notifications()->latest()->limit(10)->get();
        $processingIds = $notifications->map(fn ($notification) => $notification->data['processing_id'] ?? null)
            ->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($id) => (int) $id)
            ->unique();
        $viewableProcessingIds = JapicCertificationProcessing::query()
            ->whereIn('id', $processingIds)
            ->where(fn ($query) => $query->whereNull('assigned_to')->orWhere('assigned_to', $user->id))
            ->pluck('id')
            ->flip();
        $notifications = $notifications->filter(fn ($notification) => $viewableProcessingIds->has(
            (int) ($notification->data['processing_id'] ?? 0)
        ))->values();

        return view('japic.dashboard', [
            'stats' => $stats,
            'statusCounts' => $statusCounts->filter(),
            'stageChartData' => $stageChartData,
            'monthlyTrendData' => $monthlyTrendData,
            'attentionCases' => $attentionCases,
            'notifications' => $notifications,
        ]);
    }
}
