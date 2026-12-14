<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Audits\TelephonicAudit;
use App\Models\User;
use App\Models\District;
use App\Models\Hospital;
use App\Models\AuditConclusion;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminTelephonicAuditController extends Controller
{
    public function index(Request $request): View
    {
        /* ── Filter options ── */
        $dmos        = User::role('dmo')->orderBy('name')->select('id', 'name')->get();
        $districts   = District::orderBy('name')->select('id', 'name')->get();
        $hospitals   = Hospital::orderBy('name')->select('id', 'name')->get();
        $conclusions = AuditConclusion::orderBy('id')->get();

        /* ── Filters ── */
        $dmoId        = $request->integer('dmo_id') ?: null;
        $districtId   = $request->integer('district_id') ?: null;
        $hospitalId   = $request->integer('hospital_id') ?: null;
        $conclusionId = $request->integer('conclusion_id') ?: null;
        $search       = trim((string) $request->input('search')) ?: null;

        $from = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : null;
        $to   = $request->filled('to')   ? Carbon::parse($request->input('to'))->endOfDay()     : null;

        $base = TelephonicAudit::query()
            ->when($dmoId,        fn ($q) => $q->where('submitted_by', $dmoId))
            ->when($conclusionId, fn ($q) => $q->where('audit_conclusion_id', $conclusionId))
            ->when($districtId,   fn ($q) => $q->whereHas('pmjay_treatment',
                fn ($t) => $t->where('patient_district_id', $districtId)))
            ->when($hospitalId,   fn ($q) => $q->whereHas('pmjay_treatment',
                fn ($t) => $t->where('hospital_id', $hospitalId)))
            ->when($search,       fn ($q) => $q->whereHas('pmjay_treatment',
                fn ($t) => $t->where(fn ($w) => $w
                    ->where('patient_name', 'like', "%{$search}%")
                    ->orWhere('member_id',  'like', "%{$search}%"))))
            ->when($from,         fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to,           fn ($q) => $q->where('created_at', '<=', $to));

        /* ── Summary (respects filters) ── */
        $summary = [
            'total'         => (clone $base)->count(),
            'by_conclusion' => (clone $base)
                ->selectRaw('audit_conclusion_id, COUNT(*) as cnt')
                ->groupBy('audit_conclusion_id')
                ->pluck('cnt', 'audit_conclusion_id'),
        ];

        /* ── Listing ── */
        $audits = (clone $base)
            ->with([
                'submittedBy',
                'audit_conclusion',
                'pmjay_treatment.hospital',
                'pmjay_treatment.patientDistrict',
            ])
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.audits.telephonic.index', compact(
            'audits', 'dmos', 'districts', 'hospitals', 'conclusions', 'summary', 'from', 'to'
        ));
    }

    public function show(int $id): View
    {
        $audit = TelephonicAudit::with([
            'submittedBy',
            'audit_conclusion',
            'pmjay_treatment.hospital.district',
            'pmjay_treatment.patientDistrict',
        ])->findOrFail($id);

        return view('admin.audits.telephonic.show', compact('audit'));
    }
}