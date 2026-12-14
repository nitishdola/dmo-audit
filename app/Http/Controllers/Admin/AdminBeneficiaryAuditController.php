<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Audits\BeneficiaryAudit;
use App\Models\User;
use App\Models\District;
use App\Models\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminBeneficiaryAuditController extends Controller
{
    public function index(Request $request): View
    {
        /* ── Filter options ── */
        $dmos      = User::role('dmo')->orderBy('name')->select('id', 'name')->get();
        $districts = District::orderBy('name')->select('id', 'name')->get();
        $hospitals = Hospital::orderBy('name')->select('id', 'name')->get();

        /* ── Filters ── */
        $dmoId        = $request->integer('dmo_id') ?: null;
        $districtId   = $request->integer('district_id') ?: null;
        $hospitalId   = $request->integer('hospital_id') ?: null;
        $ecardCharged = $request->input('ecard_charged') ?: null;   // Yes | No | NA
        $finding      = $request->input('finding') ?: null;         // MIS critical finding (see MisService)
        $search       = trim((string) $request->input('search')) ?: null;

        $from = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : null;
        $to   = $request->filled('to')   ? Carbon::parse($request->input('to'))->endOfDay()     : null;

        $base = BeneficiaryAudit::query()
            ->when($dmoId,        fn ($q) => $q->where('submitted_by', $dmoId))
            ->when($districtId,   fn ($q) => $q->where('district_id', $districtId))
            ->when($hospitalId,   fn ($q) => $q->where('hospital_id', $hospitalId))
            ->when($ecardCharged, fn ($q) => $q->where('ecard_charged', $ecardCharged))
            ->when($finding,      fn ($q) => \App\Services\MisService::applyFinding($q, 'home', $finding))
            ->when($search,       fn ($q) => $q->where(fn ($w) => $w
                ->where('name',            'like', "%{$search}%")
                ->orWhere('pmjay_family_id', 'like', "%{$search}%")
                ->orWhere('contact_no',      'like', "%{$search}%")))
            ->when($from,         fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to,           fn ($q) => $q->where('created_at', '<=', $to));

        /* ── Summary (respects filters) ── */
        $summary = [
            'total'         => (clone $base)->count(),
            'ecard_charged' => (clone $base)->where('ecard_charged', 'Yes')->count(),
            'availed'       => (clone $base)->where('availed_services', 'Yes')->count(),
            'photo_match'   => (clone $base)->where('photo_match', 'Yes')->count(),
        ];

        /* ── Listing ── */
        $audits = (clone $base)
            ->with(['submittedBy:id,name', 'district:id,name', 'hospital:id,name'])
            ->withCount('members')
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.audits.beneficiary.index', compact(
            'audits', 'dmos', 'districts', 'hospitals', 'summary', 'from', 'to'
        ));
    }

    public function show(int $id): View
    {
        $audit = BeneficiaryAudit::with([
            'submittedBy:id,name',
            'district:id,name',
            'hospital:id,name',
            'members',
            'pmjay_treatment:id,registration_id,case_id,member_id',
        ])->findOrFail($id);

        return view('admin.audits.beneficiary.show', compact('audit'));
    }
}