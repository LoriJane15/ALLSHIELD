<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormerRebel;
use App\Models\GovAgency;
use App\Models\Implementation;
use App\Models\MapBarangay;
use App\Models\Municipality;
use App\Models\RcspBarangay;
use App\Models\RcspForm;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Municipality name => LGU seal image in public/assets/LGUS. */
    private array $seals = [
        'Digos City' => 'digos.png', 'Digos' => 'digos.png',
        'Kiblawan' => 'kiblawan.png', 'Magsaysay' => 'magsaysay.png',
        'Malalag' => 'malalag.png', 'Hagonoy' => 'hagonoy.png',
        'Bansalan' => 'bansalan.png', 'Matanao' => 'matanao.png',
        'Padada' => 'padada.jpg', 'Sulop' => 'sulop.png',
        'Santa Cruz' => 'sta cruz.png', 'Sta. Cruz' => 'sta cruz.png', 'Sta Cruz' => 'sta cruz.png',
    ];

    public function index(): View
    {
        $stats = [
            'former_rebels' => FormerRebel::count(),
            'rcsp_barangays' => RcspBarangay::count(),
            'pending_forms' => RcspForm::where('status', 'submitted')->distinct('rcsp_barangay_id')->count('rcsp_barangay_id'),
            'for_verification' => Implementation::where('status', 'for verification')->count(),
            'agencies' => GovAgency::count(),
            'municipalities' => Municipality::count(),
        ];

        // Per-municipality RCSP breakdown for the cards and the progress chart.
        // The legacy dashboard hardcoded these numbers; here they are real.
        $municipalities = Municipality::orderBy('name')->get()->map(function ($m) {
            $name = trim($m->name);
            $total = RcspBarangay::where('municipality_id', $m->id)->count();
            $completed = RcspBarangay::where('municipality_id', $m->id)->where('status', 'Completed')->count();

            return [
                'name' => $name,
                // Digos is the province's only component city; the rest are municipalities.
                'kind' => str_contains(strtolower($name), 'digos') ? 'Component City' : 'Municipality',
                'total' => $total,
                'recognized' => $completed,
                'in_progress' => $total - $completed,
                'seal' => $this->seals[$name] ?? null,
            ];
        });

        // Form verification & IMPLAN summary for the executive KPI cards.
        $formCounts = RcspForm::selectRaw('LOWER(status) as status_key, COUNT(*) as total')
            ->groupBy('status_key')
            ->pluck('total', 'status_key');

        $formStats = [
            'total' => (int) $formCounts->sum(),
            'approved' => (int) ($formCounts['approved'] ?? 0),
            'pending' => (int) (($formCounts['submitted'] ?? 0) + ($formCounts['updated'] ?? 0)),
            'disapproved' => (int) ($formCounts['disapproved'] ?? 0),
        ];

        $implanStats = [
            'total' => Implementation::count(),
            'verified' => Implementation::where('status', 'verified')->count(),
            'for_verification' => $stats['for_verification'],
        ];

        $rcspSummary = [
            'total' => $stats['rcsp_barangays'],
            'completed' => (int) $municipalities->sum('recognized'),
            'in_progress' => (int) $municipalities->sum('in_progress'),
        ];

        // Former-rebel points for the operational map.
        $frPoints = FormerRebel::whereNotNull('latitude')->whereNotNull('longitude')
            ->get(['firstname', 'lastname', 'latitude', 'longitude', 'status', 'placement_address'])
            ->map(fn ($fr) => [
                'name' => trim("{$fr->firstname} {$fr->lastname}"),
                'lat' => (float) $fr->latitude,
                'lng' => (float) $fr->longitude,
                'status' => $fr->status,
                'address' => $fr->placement_address,
            ]);

        return view('admin.dashboard', compact('stats', 'municipalities', 'frPoints', 'formStats', 'implanStats', 'rcspSummary'));
    }

    /**
     * Barangay status for the dashboard hero map, keyed "Municipality|Barangay"
     * to match public/assets/mapping/barangays.geojson. Same shape as the
     * 39th-IB endpoint, exposed here so the Katuparan role need not be granted
     * access to that area.
     */
    public function areaData(): JsonResponse
    {
        $rows = MapBarangay::get(['id', 'municipality', 'barangay', 'frs', 'status', 'infestation_color'])
            ->mapWithKeys(fn ($a) => [
                "{$a->municipality}|{$a->barangay}" => [
                    'frs' => (int) $a->frs,
                    'status' => $a->status,
                    'color' => $a->infestation_color,
                ],
            ]);

        return response()->json($rows);
    }

    public function boundaries(): JsonResponse
    {
        $features = MapBarangay::query()
            ->with('barangayRecord.municipality')
            ->whereNotNull('geometry')
            ->get(['id', 'barangay_id', 'municipality', 'barangay', 'geometry'])
            ->map(function (MapBarangay $area): array {
                $barangay = $area->barangayRecord;

                return [
                    'type' => 'Feature',
                    'geometry' => $area->geometry,
                    'properties' => [
                        'id' => $area->id,
                        'barangay_id' => $area->barangay_id,
                        'municipality' => $barangay?->municipality?->name ?? $area->municipality,
                        'barangay' => $barangay?->name ?? $area->barangay,
                    ],
                ];
            })->values();

        return response()->json(['type' => 'FeatureCollection', 'features' => $features]);
    }
}
