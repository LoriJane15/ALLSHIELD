<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Ib39CdrStatus;
use App\Enums\Ib39FeaOverallStatus;
use App\Enums\JapicCertificationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FormerRebel;
use App\Models\GovAgency;
use App\Models\Ib39CdrProcessing;
use App\Models\Ib39FeaProcessing;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\Implementation;
use App\Models\ImplementationPlan;
use App\Models\JapicCertificationProcessing;
use App\Models\PswdoEnrollment;
use App\Models\RcspBarangay;
use App\Models\RcspForm;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $barangays = RcspBarangay::with('municipality')->get();

        $rcsp = [
            'total' => $barangays->count(),
            'not_started' => $barangays->whereIn('status', ['Pending', 'Not Started'])->count(),
            'ongoing' => $barangays->where('status', 'Ongoing')->count(),
            'completed' => $barangays->where('status', 'Completed')->count(),
        ];

        // Per-municipality RCSP progress breakdown for the stacked report chart.
        $rcspMunicipalReport = $barangays
            ->groupBy(fn ($b) => $b->municipality?->name ?? '—')
            ->sortKeys()
            ->map(fn ($group) => [
                'total' => $group->count(),
                'completed' => $group->where('status', 'Completed')->count(),
                'ongoing' => $group->where('status', 'Ongoing')->count(),
                'not_started' => $group->whereIn('status', ['Pending', 'Not Started'])->count(),
            ]);

        $rcspByMunicipality = $rcspMunicipalReport->map->total;

        // Form verification summary across all RCSP submissions.
        $formCounts = RcspForm::selectRaw('LOWER(status) as status_key, COUNT(*) as total')
            ->groupBy('status_key')
            ->pluck('total', 'status_key');

        $formApproved = (int) ($formCounts['approved'] ?? 0);
        $formDisapproved = (int) ($formCounts['disapproved'] ?? 0);
        $formPending = (int) (($formCounts['submitted'] ?? 0) + ($formCounts['updated'] ?? 0));
        $formTotal = (int) $formCounts->sum();

        $formStats = [
            'total' => $formTotal,
            'approved' => $formApproved,
            'pending' => $formPending,
            'disapproved' => $formDisapproved,
        ];

        $formerRebelsCount = FormerRebel::count();
        $surfacedFrsCount = Ib39SurfacedFormerRebel::whereDoesntHave('cancellation')->count();

        $implanTotalCount = Implementation::count();
        $implanForVerification = Implementation::where('status', 'for verification')->count();
        $implanStats = [
            'plans' => ImplementationPlan::count(),
            'total' => $implanTotalCount,
            'for_verification' => $implanForVerification,
        ];

        // Cross-workflow pending queue across all operational pipelines.
        $cdrPendingCount = Ib39CdrProcessing::whereHas('surfacedFormerRebel', fn ($q) => $q->whereDoesntHave('cancellation'))
            ->whereIn('status', [Ib39CdrStatus::Pending->value, Ib39CdrStatus::Ongoing->value])
            ->count();

        $feaPendingCount = Ib39FeaProcessing::with('documents')
            ->whereHas('surfacedFormerRebel', fn ($q) => $q->where('possessed_firearms', true)->whereDoesntHave('cancellation'))
            ->get()
            ->filter(fn (Ib39FeaProcessing $fea) => $fea->statusFromDocuments() !== Ib39FeaOverallStatus::Completed)
            ->count();

        $japicPendingCount = JapicCertificationProcessing::whereHas('surfacedFormerRebel', fn ($q) => $q->whereDoesntHave('cancellation'))
            ->whereNotIn('status', [JapicCertificationStatus::Completed->value, JapicCertificationStatus::Cancelled->value])
            ->count();

        $pswdoPendingCount = PswdoEnrollment::with('documents')
            ->whereHas('surfacedFormerRebel', fn ($q) => $q->whereDoesntHave('cancellation'))
            ->get()
            ->filter(fn (PswdoEnrollment $enrollment) => ! $enrollment->isCompleted())
            ->count();

        $workflowQueue = [
            [
                'module' => 'Retooled Community Support Program Forms',
                'detail' => 'Submitted & revised Local Government Unit forms awaiting review',
                'pending' => $formPending,
                'icon' => 'mdi-file-check-outline',
                'tone' => 'amber',
            ],
            [
                'module' => 'Implementation Plan Activities',
                'detail' => 'Implementation entries tagged for verification',
                'pending' => $implanForVerification,
                'icon' => 'mdi-clipboard-check-outline',
                'tone' => 'primary',
            ],
            [
                'module' => '39th Infantry Battalion — Custodial Debriefing Report',
                'detail' => 'Pending or ongoing case disposition reports',
                'pending' => $cdrPendingCount,
                'icon' => 'mdi-shield-outline',
                'tone' => 'royal',
            ],
            [
                'module' => '39th Infantry Battalion — Firearms, Explosives, and Ammunition',
                'detail' => 'Firearms eligibility cases in progress or compliance',
                'pending' => $feaPendingCount,
                'icon' => 'mdi-file-document-edit-outline',
                'tone' => 'sky',
            ],
            [
                'module' => 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification',
                'detail' => 'Active drafting, signing, and final upload queue',
                'pending' => $japicPendingCount,
                'icon' => 'mdi-certificate',
                'tone' => 'violet',
            ],
            [
                'module' => 'Provincial Social Welfare and Development Office Enrollment',
                'detail' => 'Enrollments awaiting confirmed final documents',
                'pending' => $pswdoPendingCount,
                'icon' => 'mdi-account-check-outline',
                'tone' => 'rose',
            ],
        ];

        // User role distribution & governance coverage gaps (single cross-DB query).
        $users = User::with('municipality:id,name')->get(['id', 'role', 'is_active', 'municipality_id']);
        $usersByRole = $users->groupBy('role');

        $roleBreakdown = collect(config('shield.roles', []))
            ->map(function (array $meta, string $roleKey) use ($usersByRole): array {
                $group = $usersByRole->get($roleKey, collect());

                return [
                    'key' => $roleKey,
                    'label' => $meta['label'] ?? $roleKey,
                    'total' => $group->count(),
                    'active' => $group->where('is_active', true)->count(),
                ];
            })
            ->values();

        $coveredMunicipalities = $users
            ->where('role', 'lgu')
            ->where('is_active', true)
            ->pluck('municipality.name')
            ->filter()
            ->map(fn (string $name) => strtolower(trim($name)))
            ->unique();

        $missingLguMunicipalities = collect(config('shield.jurisdiction.municipalities', []))
            ->filter(fn (string $name) => ! $coveredMunicipalities->contains(strtolower(trim($name))))
            ->values();

        // Agency coverage gaps (single cross-DB query).
        $allAgencies = GovAgency::withCount([
            'users as active_users_count' => fn ($q) => $q->where('is_active', true),
        ])
            ->orderBy('acronym')
            ->get(['id', 'acronym', 'name']);

        $agenciesWithoutActiveUsers = $allAgencies
            ->where('active_users_count', 0)
            ->values();

        // Recent system audit trail.
        $recentAuditLogs = Schema::hasTable('audit_logs')
            ? AuditLog::with(['user.municipality', 'user.govAgency'])->latest()->take(6)->get()
            : collect();

        $systemUsersCount = $users->count();
        $activeUsersCount = $users->where('is_active', true)->count();
        $govAgenciesCount = $allAgencies->count();
        $totalMunicipalitiesCount = $rcspMunicipalReport->count();

        $userFullname = auth()->user()->name;

        return view('super_admin.dashboard', compact(
            'rcsp',
            'rcspByMunicipality',
            'rcspMunicipalReport',
            'formStats',
            'formerRebelsCount',
            'surfacedFrsCount',
            'implanStats',
            'workflowQueue',
            'roleBreakdown',
            'missingLguMunicipalities',
            'agenciesWithoutActiveUsers',
            'recentAuditLogs',
            'userFullname',
            'systemUsersCount',
            'activeUsersCount',
            'govAgenciesCount',
            'totalMunicipalitiesCount'
        ));
    }
}
