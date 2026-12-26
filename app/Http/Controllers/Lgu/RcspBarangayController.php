<?php

namespace App\Http\Controllers\Lgu;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rcsp\StoreRcspBarangayRequest;
use App\Models\Barangay;
use App\Models\RcspBarangay;
use App\Services\RcspWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RcspBarangayController extends Controller
{
    /** RCSP barangay evaluation list for the LGU's municipality. */
    public function index(): View
    {
        Gate::authorize('viewAny', RcspBarangay::class);
        $muniId = auth()->user()->municipality_id;

        $rcspBarangays = RcspBarangay::query()
            ->with(['barangay', 'municipality', 'phaseStatus'])
            ->when($muniId, fn ($q) => $q->where('municipality_id', $muniId))
            ->when(request('search'), fn ($q, $s) => $q->whereHas('barangay', fn ($b) => $b->where('name', 'like', "%{$s}%")))
            ->orderByDesc('id')
            ->paginate(15)->withQueryString();

        // barangays in this municipality not yet added to RCSP
        $usedIds = RcspBarangay::when($muniId, fn ($q) => $q->where('municipality_id', $muniId))
            ->pluck('barangay_id');
        $available = Barangay::when($muniId, fn ($q) => $q->where('municipality_id', $muniId))
            ->whereNotIn('id', $usedIds)
            ->orderBy('name')->get();

        $totals = RcspBarangay::query()
            ->when($muniId, fn ($q) => $q->where('municipality_id', $muniId))
            ->selectRaw('COUNT(*) as enrolled')
            ->selectRaw('SUM(CASE WHEN current_phase = 0 THEN 1 ELSE 0 END) as not_started')
            ->selectRaw('SUM(CASE WHEN current_phase BETWEEN 1 AND 4 THEN 1 ELSE 0 END) as ongoing')
            ->selectRaw('SUM(CASE WHEN current_phase >= 5 THEN 1 ELSE 0 END) as completed')
            ->first();

        $summary = [
            'enrolled' => (int) ($totals->enrolled ?? 0),
            'not_started' => (int) ($totals->not_started ?? 0),
            'ongoing' => (int) ($totals->ongoing ?? 0),
            'completed' => (int) ($totals->completed ?? 0),
            'available' => $available->count(),
        ];

        return view('lgu.rcsp.index', compact('rcspBarangays', 'available', 'summary'));
    }

    public function store(StoreRcspBarangayRequest $request, RcspWorkflowService $workflow): RedirectResponse
    {
        $workflow->createBarangay($request->integer('barangay_id'), $request->user());

        return back()->with('success', 'Retooled Community Support Program barangay registered.');
    }

    public function destroy(RcspBarangay $rcspBarangay): RedirectResponse
    {
        Gate::authorize('delete', $rcspBarangay);
        $rcspBarangay->delete();

        return back()->with('success', 'Retooled Community Support Program barangay removed.');
    }
}
