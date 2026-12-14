<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hospital;
use App\Models\LiveAudit;
use App\Services\HospitalReportService;
use App\Models\User;
use App\Models\Audits\TelephonicAudit;
use App\Models\Audits\MedicalAudit;
use App\Models\Audits\BeneficiaryAudit;
use App\Models\Audits\InfrastructureAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request, HospitalReportService $reports): View
    {
        $dmos = User::where('role', 'dmo')->active()->orderBy('name')->select('id', 'name')->get();
        $districts = \App\Models\District::orderBy('name')->select('id', 'name')->get();
        /* ── Filters ── */

        $dmoId       = $request->integer('dmo_id') ?: null;
        $selectedDmo = $dmoId ? $dmos->firstWhere('id', $dmoId) : null;

        $from = Carbon::parse($request->input('from', now()->startOfMonth()))->startOfDay();
        $to   = Carbon::parse($request->input('to',   now()->endOfMonth()))->endOfDay();

        /* ── Hospital filter: when chosen, the dashboard becomes a hospital report ── */
        $hospitals = Hospital::query()
            ->leftJoin('districts', 'districts.id', '=', 'hospitals.district_id')
            ->orderBy('districts.name')->orderBy('hospitals.name')
            ->get(['hospitals.id', 'hospitals.name', 'hospitals.hospital_code', 'districts.name as district_name'])
            ->groupBy(fn ($h) => $h->district_name ?? 'Other');

        $hospitalId = $request->integer('hospital_id') ?: null;
        if ($hospitalId) {
            $hospital = Hospital::findOrFail($hospitalId);
            $report   = $reports->build($hospital, $from, $to, $dmoId);

            return view('admin.dashboard', compact('report', 'hospitals', 'from', 'to', 'dmos', 'selectedDmo'));
        }
        $report = null;

        // Live audits have district_id directly
        $liveByDistrict = LiveAudit::whereBetween('created_at', [$from, $to])
            ->when($dmoId, fn ($q) => $q->where('submitted_by', $dmoId))
            ->whereNotNull('district_id')
            ->selectRaw('district_id, COUNT(*) as cnt')
            ->groupBy('district_id')
            ->pluck('cnt', 'district_id');

        // Telephonic audits reach the district via pmjay_treatments.patient_district_id
        $teleByDistrict = TelephonicAudit::whereBetween('telephonic_audits.created_at', [$from, $to])
            ->when($dmoId, fn ($q) => $q->where('telephonic_audits.submitted_by', $dmoId))
            ->join('pmjay_treatments', 'pmjay_treatments.id', '=', 'telephonic_audits.pmjay_treatment_id')
            ->whereNotNull('pmjay_treatments.patient_district_id')
            ->selectRaw('pmjay_treatments.patient_district_id as district_id, COUNT(*) as cnt')
            ->groupBy('pmjay_treatments.patient_district_id')
            ->pluck('cnt', 'district_id');

        // Medical audits: FK to pmjay_treatments is audit_id
        $medByDistrict = MedicalAudit::whereBetween('medical_audits.created_at', [$from, $to])
            ->when($dmoId, fn ($q) => $q->where('medical_audits.submitted_by', $dmoId))
            ->join('pmjay_treatments', 'pmjay_treatments.id', '=', 'medical_audits.audit_id')
            ->whereNotNull('pmjay_treatments.patient_district_id')
            ->selectRaw('pmjay_treatments.patient_district_id as district_id, COUNT(*) as cnt')
            ->groupBy('pmjay_treatments.patient_district_id')
            ->pluck('cnt', 'district_id');

        $lastMonth = now()->subMonthNoOverflow();

        $pmjay_treatment_from = Carbon::parse($request->input('from', $lastMonth->copy()->startOfMonth()))->startOfDay();
        $pmjay_treatment_to   = Carbon::parse($request->input('to',   $lastMonth->copy()->endOfMonth()))->endOfDay();
        $treatmentsByDistrict = \App\Models\PmjayTreatment::whereBetween('created_at', [$pmjay_treatment_from, $pmjay_treatment_to])
                        ->whereNotNull('patient_district_id')
                        ->selectRaw('patient_district_id as district_id, COUNT(*) as cnt')
                        ->groupBy('patient_district_id')
                        ->pluck('cnt', 'district_id');
        $coverage = $districts->map(function ($d) use ($liveByDistrict, $teleByDistrict, $medByDistrict, $treatmentsByDistrict) {
            $tele = $teleByDistrict[$d->id] ?? 0;
            $live = $liveByDistrict[$d->id] ?? 0;
            $med  = $medByDistrict[$d->id]  ?? 0;

            $missing = collect(['Telephonic' => $tele, 'Live' => $live, 'Medical' => $med])
                ->filter(fn ($c) => $c === 0)->keys();

            return (object) [
                'name'          => $d->name,
                'records'       => $treatmentsByDistrict[$d->id] ?? 0,   // ← new
                'telephonic'    => $tele,
                'live'          => $live,
                'medical'       => $med,
                'total'         => $tele + $live + $med,
                'missing'       => $missing,
                'missing_count' => $missing->count(),
            ];
        })->sortByDesc('missing_count')->values();
        $uncoveredDistricts = $coverage->where('missing_count', 3);
        

        $dmoProgress = $this->dmoProgress($from, $to, $dmoId);

        // Reusable scopes so every query gets the same filters
        $byDmo    = fn ($q) => $q->when($dmoId, fn ($q) => $q->where('submitted_by', $dmoId));
        $byPeriod = fn ($q) => $q->whereBetween('created_at', [$from, $to]);


        /* ── Key figures ── */
        $stats = [
            'live'       => $byDmo($byPeriod(LiveAudit::query()))->count(),
            'live_oop'   => $byDmo($byPeriod(LiveAudit::query()))
                                ->where('money_charged', 'yes')->count(),
            'telephonic' => $byDmo($byPeriod(TelephonicAudit::query()))->count(),
            'medical'    => $byDmo($byPeriod(MedicalAudit::query()))->count(),
            'home'       => $byDmo($byPeriod(BeneficiaryAudit::query()))->count(),
            'home_ecard' => $byDmo($byPeriod(BeneficiaryAudit::query()))
                                ->where('ecard_charged', 'yes')->count(),
            'infra'      => $byDmo($byPeriod(InfrastructureAudit::query()))->count(),
        ];
    
        /* ── Recent submissions (respects both filters) ── */

        $recent = collect()
            ->concat(
                $byDmo($byPeriod(LiveAudit::with(['submittedBy', 'hospital', 'district'])))
                    ->latest()->take(6)->get()
                    ->map(fn ($a) => [
                        'dmo'      => $a->submittedBy?->name ?? '—',
                        'type'     => 'Live',
                        'hospital' => $a->hospital?->name ?? '—',
                        'district' => $a->district?->name ?? '—',
                        'doctor'   => $a->treating_doctor ?? '—',
                        'at'       => $a->created_at,
                    ])
            )
            ->concat(
                $byDmo($byPeriod(TelephonicAudit::with(['submittedBy', 'pmjay_treatment'])))
                    ->latest()->take(6)->get()
                    ->map(fn ($a) => [
                        'dmo'      => $a->submittedBy?->name ?? '—',
                        'type'     => 'Telephonic',
                        // adjust to your PmjayTreatment columns / relations
                        'hospital' => $a->pmjay_treatment?->hospital_name ?? '—',
                        'district' => $a->pmjay_treatment?->district_name ?? '—',
                        'doctor'   => '—',
                        'at'       => $a->created_at,
                    ])
            )
            ->concat(
                $byDmo($byPeriod(MedicalAudit::with(['submittedBy', 'pmjay_treatment'])))
                    ->latest()->take(6)->get()
                    ->map(fn ($a) => [
                        'dmo'      => $a->submittedBy?->name ?? '—',
                        'type'     => 'Medical',
                        'hospital' => $a->pmjay_treatment?->hospital_name ?? '—',
                        'district' => $a->pmjay_treatment?->district_name ?? '—',
                        'doctor'   => $a->treating_doctor ?? '—',
                        'at'       => $a->created_at,
                    ])
            )
            ->concat(
                $byDmo($byPeriod(BeneficiaryAudit::with(['submittedBy', 'hospital', 'district'])))
                    ->latest()->take(6)->get()
                    ->map(fn ($a) => [
                        'dmo'      => $a->submittedBy?->name ?? '—',
                        'type'     => 'Home Visit',
                        'hospital' => $a->hospital?->name ?? '—',
                        'district' => $a->district?->name ?? '—',
                        'doctor'   => '—',
                        'at'       => $a->created_at,
                    ])
            )
            ->concat(
                $byDmo($byPeriod(InfrastructureAudit::with('submittedBy')))
                    ->latest()->take(6)->get()
                    ->map(fn ($a) => [
                        'dmo'      => $a->submittedBy?->name ?? '—',
                        'type'     => 'Infrastructure',
                        'hospital' => $a->hospital_name ?? '—',
                        'district' => '—',
                        'doctor'   => '—',
                        'at'       => $a->created_at,
                    ])
            )
            ->sortByDesc('at')
            ->take(6)
            ->values();
        
        return view('admin.dashboard', compact(
            'stats', 'recent', 'from', 'to', 'dmos', 'selectedDmo',
            'coverage', 'uncoveredDistricts', 'hospitals', 'report', 'dmoProgress'
        ));
    }

    /**
     * Per DMO: cases provided vs audits conducted in the period.
     *
     * Cases provided = pmjay_treatments uploaded (created_at) in the period whose
     *                  PATIENT district is one of the DMO's assigned districts.
     * Audits         = Telephonic / Medical / Home Visit audits SUBMITTED by the DMO
     *                  in the period — the same numbers as the key-figure cards.
     * %              = audits / cases provided.
     * Live audits are independent (not assigned), so they are not part of this.
     */
    private function dmoProgress(Carbon $from, Carbon $to, ?int $dmoId)
    {
        $dmos = User::where('role', 'dmo')
            ->when($dmoId, fn ($q) => $q->where('id', $dmoId))
            ->with(['districts' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get(['id', 'name']);

        // Cases uploaded in the period, per patient district
        $casesByDistrict = DB::table('pmjay_treatments')
            ->whereBetween('created_at', [$from, $to])
            ->whereNotNull('patient_district_id')
            ->groupBy('patient_district_id')
            ->selectRaw('patient_district_id, COUNT(*) as cnt')
            ->pluck('cnt', 'patient_district_id');

        // Audits submitted in the period, per DMO (same filters as the cards)
        $submitted = fn (string $table) => DB::table($table)
            ->whereBetween('created_at', [$from, $to])
            ->when($dmoId, fn ($q) => $q->where('submitted_by', $dmoId))
            ->groupBy('submitted_by')
            ->selectRaw('submitted_by, COUNT(*) as cnt')
            ->pluck('cnt', 'submitted_by');

        $tele = $submitted('telephonic_audits');
        $med  = $submitted('medical_audits');
        $home = $submitted('beneficiary_audits');

        return $dmos
            ->map(fn ($dmo) => (object) [
                'dmo'        => $dmo->name,
                'districts'  => $dmo->districts->pluck('name'),
                'cases'      => (int) $dmo->districts->sum(fn ($d) => $casesByDistrict[$d->id] ?? 0),
                'telephonic' => (int) ($tele[$dmo->id] ?? 0),
                'medical'    => (int) ($med[$dmo->id]  ?? 0),
                'home'       => (int) ($home[$dmo->id] ?? 0),
            ])
            // keep DMOs that have districts or did audits in the period
            ->filter(fn ($r) => $r->districts->isNotEmpty() || $r->telephonic + $r->medical + $r->home > 0)
            ->values();
    }
}
