<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Audits\MedicalAudit;
use App\Models\User;
use App\Models\District;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminMedicalAuditController extends Controller
{
    /** Only these treatment columns are needed (id + patient_district_id are required for relations). */
    private const TREATMENT_FIELDS = [
        'id',
        'registration_id',
        'case_id',
        'patient_district_id',
        'member_id',
        'address',
    ];

    public function index(Request $request): View
    {
        /* ── Filter options ── */
        $dmos      = User::role('dmo')->orderBy('name')->select('id', 'name')->get();
        $districts = District::orderBy('name')->select('id', 'name')->get();

        /* ── Filters ── */
        $dmoId      = $request->integer('dmo_id') ?: null;
        $districtId = $request->integer('district_id') ?: null;
        $hospitalId = $request->integer('hospital_id') ?: null;          // from MIS / hospital report
        $finding    = $request->input('finding') ?: null;                // MIS critical finding (see MisService)
        $search     = trim((string) $request->input('search')) ?: null;

        $from = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : null;
        $to   = $request->filled('to')   ? Carbon::parse($request->input('to'))->endOfDay()     : null;

        $base = MedicalAudit::query()
            ->when($dmoId,      fn ($q) => $q->where('submitted_by', $dmoId))
            ->when($districtId, fn ($q) => $q->whereHas('pmjay_treatment',
                fn ($t) => $t->where('patient_district_id', $districtId)))
            ->when($hospitalId, fn ($q) => $q->whereHas('pmjay_treatment',
                fn ($t) => $t->where('hospital_id', $hospitalId)))
            ->when($finding,    fn ($q) => \App\Services\MisService::applyFinding($q, 'medical', $finding))
            ->when($search,     fn ($q) => $q->where(fn ($w) => $w
                ->where('patient_name', 'like', "%{$search}%")
                ->orWhereHas('pmjay_treatment', fn ($t) => $t->where(fn ($x) => $x
                    ->where('member_id',       'like', "%{$search}%")
                    ->orWhere('registration_id', 'like', "%{$search}%")
                    ->orWhere('case_id',         'like', "%{$search}%")))))
            ->when($from,       fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to,         fn ($q) => $q->where('created_at', '<=', $to));

        /* ── Summary (respects filters) ── */
        $summary = [
            'total'        => (clone $base)->count(),
            'lama'         => (clone $base)->where('lama', 'Yes')->count(),
            'no_discharge' => (clone $base)->where('discharge_summary', 'No')->count(),
        ];

        /* ── Listing ── */
        $audits = (clone $base)
            ->with([
                'submittedBy:id,name',
                'pmjay_treatment' => fn ($q) => $q->select(self::TREATMENT_FIELDS)
                    ->with('patientDistrict:id,name'),
            ])
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.audits.medical.index', compact(
            'audits', 'dmos', 'districts', 'summary', 'from', 'to'
        ));
    }

    public function show(int $id): View
    {
        $audit = MedicalAudit::with([
            'submittedBy:id,name',
            'attachments',
            'pmjay_treatment' => fn ($q) => $q->select(self::TREATMENT_FIELDS)
                ->with('patientDistrict:id,name'),
        ])->findOrFail($id);

        return view('admin.audits.medical.show', compact('audit'));
    }
}