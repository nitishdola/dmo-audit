<?php

namespace App\Services;

use App\Models\AuditConclusion;
use App\Models\Hospital;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Filters for the DMO's own audit lists (Telephonic, Medical, Home Visit, Live, Infrastructure):
 *   ?from=&to=        date range (submission date; investigation date for Infrastructure)
 *   ?hospital_id=     hospital
 *   ?search=          patient name / registration ID / case ID (hospital name for Infrastructure)
 *   ?finding=         conclusion (Telephonic) or critical finding — same definitions as the admin MIS
 */
class DmoAuditFilter
{
    public const PARAMS = ['from', 'to', 'hospital_id', 'search', 'finding'];

    /** Finding dropdown options per list. */
    public static function findingOptions(string $type): array
    {
        return match ($type) {
            'telephonic' => AuditConclusion::orderBy('id')->pluck('name', 'id')->all(),
            'medical'    => ['record_gaps' => 'Records missing / incomplete', 'lama' => 'LAMA (left against medical advice)'],
            'home'       => ['ecard_charged' => 'Charged for e-Card creation', 'services_denied' => 'Beneficiary denies availing services', 'photo_mismatch' => 'Photo does not match'],
            'live'       => ['money_charged' => 'Money charged to patient', 'not_admitted' => 'Patient not found admitted', 'no_scar' => 'Surgery claimed but no scar'],
            'infra'      => ['not_found' => 'Hospital not found at address', 'deficient' => 'Infrastructure / HR deficiencies'],
            default      => [],
        };
    }

    public static function findingLabel(string $type): string
    {
        return $type === 'telephonic' ? 'Conclusion' : 'Finding';
    }

    /** Hospitals for the dropdown: those in the DMO's assigned districts (all hospitals if none assigned). */
    public static function hospitals(): Collection
    {
        $districtIds = auth()->user()?->districts()->pluck('districts.id') ?? collect();

        return Hospital::query()
            ->when($districtIds->isNotEmpty(), fn ($q) => $q->whereIn('district_id', $districtIds))
            ->orderBy('name')
            ->get(['id', 'name', 'hospital_code']);
    }

    public static function active(Request $r): bool
    {
        return collect(self::PARAMS)->contains(fn ($p) => $r->filled($p));
    }

    /** Apply all filters to a list query of the given type. */
    public static function apply(Builder $q, string $type, Request $r): Builder
    {
        $t    = $q->getModel()->getTable();
        $from = $r->filled('from') ? Carbon::parse($r->input('from'))->startOfDay() : null;
        $to   = $r->filled('to')   ? Carbon::parse($r->input('to'))->endOfDay()     : null;
        $dateCol = $type === 'infra' ? "$t.investigation_date" : "$t.created_at";
        $hospitalId = $r->integer('hospital_id') ?: null;
        $search  = trim((string) $r->input('search')) ?: null;
        $finding = $r->input('finding') ?: null;

        $q->when($from, fn ($q) => $q->where($dateCol, '>=', $type === 'infra' ? $from->toDateString() : $from))
          ->when($to,   fn ($q) => $q->where($dateCol, '<=', $type === 'infra' ? $to->toDateString()   : $to));

        // Hospital
        if ($hospitalId) {
            match ($type) {
                'telephonic', 'medical' => $q->whereHas('pmjay_treatment', fn ($x) => $x->where('hospital_id', $hospitalId)),
                'home', 'live'          => $q->where("$t.hospital_id", $hospitalId),
                'infra'                 => ($h = Hospital::find($hospitalId)) ? MisService::infraForHospital($q, $h) : $q->whereRaw('1 = 0'),
            };
        }

        // Search
        if ($search) {
            $like = "%{$search}%";
            $treatment = fn ($x) => $x->where(fn ($w) => $w->where('patient_name', 'like', $like)
                ->orWhere('registration_id', 'like', $like)->orWhere('case_id', 'like', $like));
            match ($type) {
                'telephonic' => $q->whereHas('pmjay_treatment', $treatment),
                'medical'    => $q->where(fn ($w) => $w->where("$t.patient_name", 'like', $like)->orWhereHas('pmjay_treatment', $treatment)),
                'home'       => $q->where(fn ($w) => $w->where("$t.name", 'like', $like)->orWhere("$t.pmjay_family_id", 'like', $like)
                                                       ->orWhereHas('pmjay_treatment', $treatment)),
                'live'       => $q->where(fn ($w) => $w->where("$t.patient_name", 'like', $like)
                                                       ->orWhere("$t.registration_number", 'like', $like)->orWhere("$t.pmjay_id", 'like', $like)),
                'infra'      => $q->where(fn ($w) => $w->where("$t.hospital_name", 'like', $like)->orWhere("$t.hospital_id", 'like', $like)),
            };
        }

        // Finding / conclusion
        if ($finding) {
            match ("{$type}:{$finding}") {
                'medical:lama'       => $q->where("$t.lama", 'Yes'),
                'home:ecard_charged' => $q->where("$t.ecard_charged", 'Yes'),
                'live:money_charged' => $q->where("$t.money_charged", 'Yes'),
                default => $type === 'telephonic'
                    ? $q->where("$t.audit_conclusion_id", (int) $finding)
                    : MisService::applyFinding($q, $type, $finding),
            };
        }

        return $q;
    }
}
