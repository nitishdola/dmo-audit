<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fraud / alert triggers shown under Admin → Alerts.
 *
 * Every alert is worked out live from the audit and claim tables (nothing is stored),
 * so a list is always current and needs no migration.
 *
 *   oop          Telephonic conclusion "Out of pocket expenditure"            (period = audit date)
 *   bed_money    Live audit: money charged to the patient at the bedside      (period = audit date)
 *   not_found    Infrastructure audit: hospital not found at the address      (period = audit date)
 *   infra_due    No infrastructure audit of the hospital in the last 12 months (as of today)
 *   no_ot        Latest infrastructure audit says no OT, but the hospital has
 *                surgical claims in the last 12 months                         (as of today)
 *   no_home      Telephonic conclusion "Suspicious" with no Home Visit yet     (period = telephonic date)
 */
class AlertService
{
    public const TYPES = [
        'oop'       => ['label' => 'Out-of-pocket expenditure',     'short' => 'Out of pocket',  'tone' => 'red',
                        'help'  => 'Telephonic audits concluded "Out of pocket expenditure".', 'period' => true],
        'bed_money' => ['label' => 'Money charged at bedside',       'short' => 'Money at bed',   'tone' => 'red',
                        'help'  => 'Live audits where the patient said money was charged.', 'period' => true],
        'not_found' => ['label' => 'Hospital not found at address',  'short' => 'Hospital not found', 'tone' => 'red',
                        'help'  => 'Infrastructure audits where the hospital did not exist at the address.', 'period' => true],
        'infra_due' => ['label' => 'Infrastructure audit due',       'short' => 'Infra audit due', 'tone' => 'amber',
                        'help'  => 'Hospitals with no infrastructure audit in the last 12 months.', 'period' => false],
        'no_ot'     => ['label' => 'Surgical claims but no OT',      'short' => 'Surgery, no OT', 'tone' => 'red',
                        'help'  => 'Latest infrastructure audit found no operation theatre, yet the hospital has surgical claims in the last 12 months.', 'period' => false],
        'no_home'   => ['label' => 'Suspicious, no home visit',      'short' => 'Suspicious, no home visit', 'tone' => 'amber',
                        'help'  => 'Telephonic audits concluded "Suspicious" where no Home Visit (beneficiary audit) has been done for the case.', 'period' => true],
    ];

    /** PMJAY package codes of surgical specialties start with "S" (e.g. SG039A); medical ones with "M". */
    public const SURGICAL_CODE_PREFIX = 'S';

    /** Months after which a hospital needs a new infrastructure audit. */
    public const INFRA_DUE_MONTHS = 12;

    private ?array $hospitalIndex = null;

    /** Number of alerts per type, for the tab badges. */
    public function counts(Carbon $from, Carbon $to, array $f): array
    {
        return collect(array_keys(self::TYPES))
            ->mapWithKeys(fn ($t) => [$t => $this->rows($t, $from, $to, $f)->count()])->all();
    }

    /** Rows for one alert type. Each row is an object with the columns the view shows. */
    public function rows(string $type, Carbon $from, Carbon $to, array $f): Collection
    {
        return match ($type) {
            'oop'       => $this->telephonic('out of pocket expenditure', $from, $to, $f),
            'no_home'   => $this->telephonic('suspicious', $from, $to, $f, withoutHomeVisit: true),
            'bed_money' => $this->bedMoney($from, $to, $f),
            'not_found' => $this->notFound($from, $to, $f),
            'infra_due' => $this->infraDue($f),
            'no_ot'     => $this->noOt($f),
            default     => collect(),
        };
    }

    /* ───────────────────────── Telephonic based (1, 6) ───────────────────────── */

    private function telephonic(string $conclusion, Carbon $from, Carbon $to, array $f, bool $withoutHomeVisit = false): Collection
    {
        $q = DB::table('telephonic_audits as t')
            ->join('audit_conclusions as c', 'c.id', '=', 't.audit_conclusion_id')
            ->leftJoin('pmjay_treatments as tr', 'tr.id', '=', 't.pmjay_treatment_id')
            ->leftJoin('hospitals as h', 'h.id', '=', 'tr.hospital_id')
            ->leftJoin('districts as d', 'd.id', '=', 'h.district_id')
            ->leftJoin('users as u', 'u.id', '=', 't.submitted_by')
            ->whereRaw('LOWER(TRIM(c.name)) = ?', [$conclusion])
            ->whereBetween('t.created_at', [$from, $to])
            ->when($f['dmo_id'] ?? null, fn ($q, $v) => $q->where('t.submitted_by', $v))
            ->when($f['district_id'] ?? null, fn ($q, $v) => $q->where('h.district_id', $v))
            ->when($f['hospital_id'] ?? null, fn ($q, $v) => $q->where('h.id', $v));

        if ($withoutHomeVisit) {
            $q->whereNotExists(fn ($s) => $s->select(DB::raw(1))->from('beneficiary_audits as b')
                ->whereColumn('b.audit_id', 't.pmjay_treatment_id'));
        }

        return $q->orderByDesc('t.created_at')
            ->get(['t.id', 't.created_at', 't.observation', 'tr.case_id', 'tr.amount_claim_paid',
                   'h.name as hospital', 'h.hospital_code', 'd.name as district', 'u.name as dmo'])
            ->map(function ($r) {
                $r->date      = Carbon::parse($r->created_at);
                $r->days_open = (int) $r->date->copy()->startOfDay()->diffInDays(now()->startOfDay());
                $r->url       = route('admin.audits.telephonic.show', $r->id);
                return $r;
            });
    }

    /* ───────────────────────── Live: money at bed (2) ───────────────────────── */

    private function bedMoney(Carbon $from, Carbon $to, array $f): Collection
    {
        return DB::table('live_audits as l')
            ->leftJoin('hospitals as h', 'h.id', '=', 'l.hospital_id')
            ->leftJoin('districts as d', 'd.id', '=', 'h.district_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.submitted_by')
            ->where('l.money_charged', 'Yes')
            ->whereBetween('l.created_at', [$from, $to])
            ->when($f['dmo_id'] ?? null, fn ($q, $v) => $q->where('l.submitted_by', $v))
            ->when($f['district_id'] ?? null, fn ($q, $v) => $q->where('h.district_id', $v))
            ->when($f['hospital_id'] ?? null, fn ($q, $v) => $q->where('h.id', $v))
            ->orderByDesc('l.created_at')
            ->get(['l.id', 'l.created_at', 'l.registration_number', 'l.pmjay_id', 'l.money_charged_amount',
                   'l.receipt_available', 'l.other_remarks', 'l.hospital_name as typed_hospital',
                   'h.name as hospital', 'h.hospital_code', 'd.name as district', 'u.name as dmo'])
            ->map(function ($r) {
                $r->date     = Carbon::parse($r->created_at);
                $r->hospital = $r->hospital ?: $r->typed_hospital;
                $r->url      = route('admin.audits.live.show', $r->id);
                return $r;
            });
    }

    /* ───────────────────────── Infrastructure (3, 4, 5) ───────────────────────── */

    /** Infrastructure audits typed the hospital in: match it to hospitals by name, else by code (same as MIS). */
    private function hospitalIndex(): array
    {
        if ($this->hospitalIndex !== null) return $this->hospitalIndex;

        $byName = []; $byCode = []; $all = [];
        foreach (DB::table('hospitals as h')->leftJoin('districts as d', 'd.id', '=', 'h.district_id')
                     ->get(['h.id', 'h.name', 'h.hospital_code', 'h.district_id', 'd.name as district']) as $h) {
            $all[$h->id] = $h;
            $byName[mb_strtolower(trim((string) $h->name))] ??= $h->id;
            if (filled($h->hospital_code)) $byCode[mb_strtolower(trim((string) $h->hospital_code))] ??= $h->id;
        }
        return $this->hospitalIndex = compact('byName', 'byCode', 'all');
    }

    private function matchHospital(?string $name, ?string $code): ?object
    {
        $ix = $this->hospitalIndex();
        $id = $ix['byName'][mb_strtolower(trim((string) $name))]
           ?? $ix['byCode'][mb_strtolower(trim((string) $code))] ?? null;
        return $id ? $ix['all'][$id] : null;
    }

    /** All infrastructure audits, with their matched hospital and audit date. */
    private function infraAudits(array $extraCols = []): Collection
    {
        return DB::table('infrastructure_audits as i')
            ->leftJoin('users as u', 'u.id', '=', 'i.submitted_by')
            ->get(array_merge(['i.id', 'i.created_at', 'i.investigation_date', 'i.hospital_name', 'i.hospital_id as code',
                               'i.submitted_by', 'u.name as dmo'], $extraCols))
            ->map(function ($r) {
                $r->date = Carbon::parse($r->investigation_date ?: $r->created_at);
                $r->h    = $this->matchHospital($r->hospital_name, $r->code);
                $r->url  = route('admin.audits.infra_audit.show', $r->id);
                return $r;
            });
    }

    private function hospitalAllowed(?object $h, array $f): bool
    {
        if (($f['district_id'] ?? null) && (! $h || (int) $h->district_id !== (int) $f['district_id'])) return false;
        if (($f['hospital_id'] ?? null) && (! $h || (int) $h->id !== (int) $f['hospital_id'])) return false;
        return true;
    }

    private function notFound(Carbon $from, Carbon $to, array $f): Collection
    {
        return DB::table('infrastructure_audits as i')
            ->leftJoin('users as u', 'u.id', '=', 'i.submitted_by')
            ->where('i.hospital_existence', 'No')
            ->whereBetween('i.created_at', [$from, $to])
            ->when($f['dmo_id'] ?? null, fn ($q, $v) => $q->where('i.submitted_by', $v))
            ->orderByDesc('i.created_at')
            ->get(['i.id', 'i.created_at', 'i.investigation_date', 'i.hospital_name', 'i.hospital_id as code',
                   'i.hospital_address', 'i.hospital_existence_remarks', 'u.name as dmo'])
            ->map(function ($r) {
                $r->date     = Carbon::parse($r->investigation_date ?: $r->created_at);
                $r->h        = $this->matchHospital($r->hospital_name, $r->code);
                $r->hospital = $r->h->name ?? $r->hospital_name;
                $r->hospital_code = $r->h->hospital_code ?? $r->code;
                $r->district = $r->h->district ?? null;
                $r->url      = route('admin.audits.infra_audit.show', $r->id);
                return $r;
            })
            ->filter(fn ($r) => $this->hospitalAllowed($r->h, $f))
            ->values();
    }

    /** PMJAY cases per hospital in the last 12 months (by pre-auth date), optionally surgical only. */
    private function casesPerHospital(bool $surgicalOnly = false): Collection
    {
        $since = now()->subMonths(self::INFRA_DUE_MONTHS)->startOfDay();
        return DB::table('pmjay_treatments')
            ->where('preauth_init_date', '>=', $since)
            ->when($surgicalOnly, fn ($q) => $q->where('procedure_code', 'like', self::SURGICAL_CODE_PREFIX . '%'))
            ->groupBy('hospital_id')
            ->selectRaw('hospital_id, COUNT(*) as n')
            ->pluck('n', 'hospital_id');
    }

    private function infraDue(array $f): Collection
    {
        $cutoff = now()->subMonths(self::INFRA_DUE_MONTHS)->startOfDay();
        $last   = $this->infraAudits()->filter(fn ($a) => $a->h)
            ->groupBy(fn ($a) => $a->h->id)
            ->map(fn ($g) => $g->sortByDesc('date')->first());
        $cases  = $this->casesPerHospital();
        $onlyWithCases = $f['with_cases'] ?? true;

        return collect($this->hospitalIndex()['all'])
            ->filter(fn ($h) => $this->hospitalAllowed($h, $f))
            ->map(function ($h) use ($last, $cases) {
                $a = $last[$h->id] ?? null;
                return (object) [
                    'id' => $h->id, 'hospital' => $h->name, 'hospital_code' => $h->hospital_code, 'district' => $h->district,
                    'last_date' => $a?->date, 'last_url' => $a?->url, 'last_dmo' => $a?->dmo,
                    'cases' => (int) ($cases[$h->id] ?? 0),
                    'months_since' => $a ? (int) $a->date->diffInMonths(now()) : null,
                ];
            })
            ->filter(fn ($r) => ! $r->last_date || $r->last_date->lt($cutoff))
            ->filter(fn ($r) => ! $onlyWithCases || $r->cases > 0)
            ->sortBy([fn ($a, $b) => ($a->last_date ? 1 : 0) <=> ($b->last_date ? 1 : 0), ['cases', 'desc']])
            ->values();
    }

    private function noOt(array $f): Collection
    {
        $surgical = $this->casesPerHospital(surgicalOnly: true);

        return $this->infraAudits(['i.ot_available', 'i.ot_equipment_remarks', 'i.infra_other_remarks'])
            ->filter(fn ($a) => $a->h)
            ->groupBy(fn ($a) => $a->h->id)
            ->map(fn ($g) => $g->sortByDesc('date')->first())            // latest audit decides
            ->filter(fn ($a) => $a->ot_available === 'No')
            ->filter(fn ($a) => ($surgical[$a->h->id] ?? 0) > 0)
            ->filter(fn ($a) => $this->hospitalAllowed($a->h, $f))
            ->filter(fn ($a) => ! ($f['dmo_id'] ?? null) || (int) $a->submitted_by === (int) $f['dmo_id'])
            ->map(fn ($a) => (object) [
                'id' => $a->id, 'date' => $a->date, 'url' => $a->url, 'dmo' => $a->dmo,
                'hospital' => $a->h->name, 'hospital_code' => $a->h->hospital_code, 'district' => $a->h->district,
                'surgical_cases' => (int) $surgical[$a->h->id],
                'remarks' => $a->infra_other_remarks,
            ])
            ->sortByDesc('surgical_cases')
            ->values();
    }
}
