<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LiveAudit;
use App\Models\User;
use App\Models\District;
use App\Models\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminLiveAuditController extends Controller
{
    public function index(Request $request): View
    {
        /* ── Filter options ── */
        $dmos      = User::where('role', 'dmo')->orderBy('name')->select('id', 'name')->get();
        $districts = District::orderBy('name')->select('id', 'name')->get();
        $hospitals = Hospital::orderBy('name')->select('id', 'name')->get();

        /* ── Filters ── */
        $dmoId        = $request->integer('dmo_id') ?: null;
        $districtId   = $request->integer('district_id') ?: null;
        $hospitalId   = $request->integer('hospital_id') ?: null;
        $moneyCharged = $request->input('money_charged') ?: null;   // Yes | No | NA
        $finding      = $request->input('finding') ?: null;         // MIS critical finding (see MisService)
        $regNumber    = trim((string) $request->input('registration_number')) ?: null;

        $from = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : null;
        $to   = $request->filled('to')   ? Carbon::parse($request->input('to'))->endOfDay()     : null;

        $base = LiveAudit::query()
            ->when($dmoId,        fn ($q) => $q->where('submitted_by', $dmoId))
            ->when($districtId,   fn ($q) => $q->where('district_id', $districtId))
            ->when($hospitalId,   fn ($q) => $q->where('hospital_id', $hospitalId))
            ->when($moneyCharged, fn ($q) => $q->where('money_charged', $moneyCharged))
            ->when($finding,      fn ($q) => \App\Services\MisService::applyFinding($q, 'live', $finding))
            ->when($regNumber,    fn ($q) => $q->where('registration_number', 'like', "%{$regNumber}%"))
            ->when($from,         fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to,           fn ($q) => $q->where('created_at', '<=', $to));

        /* ── Summary (respects filters) ── */
        $summary = [
            'total'      => (clone $base)->count(),
            'oop'        => (clone $base)->where('money_charged', 'Yes')->count(),
            'ai_passed'  => (clone $base)->where('ai_bed_detected', true)
                                         ->where('ai_patient_detected', true)->count(),
            'discharged' => (clone $base)->whereNotNull('discharge_datetime')->count(),
        ];

        /* ── Listing ── */
        $audits = (clone $base)
            ->with(['submittedBy', 'hospital', 'district'])
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.audits.live.index', compact(
            'audits', 'dmos', 'districts', 'hospitals', 'summary', 'from', 'to'
        ));
    }

    public function show(int $id): View
    {
        $liveAudit = LiveAudit::with(['attachments', 'submittedBy', 'hospital', 'district'])
            ->findOrFail($id);

        return view('admin.audits.live.show', compact('liveAudit'));
    }
}