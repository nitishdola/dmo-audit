<?php

namespace App\Services;

use App\Models\Audits\BeneficiaryAudit;
use App\Models\Audits\FieldVisit;
use App\Models\Audits\InfrastructureAudit;
use App\Models\Audits\MedicalAudit;
use App\Models\Audits\TelephonicAudit;
use App\Models\AuditConclusion;
use App\Models\Hospital;
use App\Models\LiveAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * DMO-wise and Hospital-wise MIS.
 *
 * Every number links to an audit list. To guarantee "the count you click = the rows you see",
 * the critical findings are defined ONCE here (applyFinding) and used both for counting and
 * by the audit list controllers (?finding=…).
 *
 * Period = audit submission date (created_at), same as the dashboard cards.
 */
class MisService
{
    /** Audit types: label, list route, colour dot. */
    public const TYPES = [
        'telephonic' => ['label' => 'Telephonic',     'route' => 'admin.audits.telephonic.index',  'dot' => 'bg-tele-500'],
        'live'       => ['label' => 'Live',           'route' => 'admin.audits.live.index',        'dot' => 'bg-live-500'],
        'medical'    => ['label' => 'Medical',        'route' => 'admin.audits.medical.index',     'dot' => 'bg-med-500'],
        'home'       => ['label' => 'Home Visit',     'route' => 'admin.audits.beneficiary.index', 'dot' => 'bg-home-500'],
        'infra'      => ['label' => 'Infrastructure', 'route' => 'admin.audits.infra_audit.index', 'dot' => 'bg-amber-600'],
        'field'      => ['label' => 'Field',          'route' => 'admin.audits.field.index',       'dot' => 'bg-slate-500'],
    ];

    /**
     * Critical findings. 'finding' = key understood by the audit list (?finding=…);
     * 'params' = extra list filters that already existed (money_charged, ecard_charged, conclusion).
     */
    public const FINDINGS = [
        'tele_oop'          => ['type' => 'telephonic', 'label' => 'Out-of-pocket expenditure (phone call)', 'conclusion' => 'Out of pocket expenditure'],
        'live_money'        => ['type' => 'live',  'label' => 'Money charged to patient (bedside)', 'params'  => ['money_charged' => 'Yes']],
        'live_not_admitted' => ['type' => 'live',  'label' => 'Patient not found admitted',         'finding' => 'not_admitted'],
        'live_no_scar'      => ['type' => 'live',  'label' => 'Surgery claimed but no scar',        'finding' => 'no_scar'],
        'home_ecard'        => ['type' => 'home',  'label' => 'Charged for e-Card creation',        'params'  => ['ecard_charged' => 'Yes']],
        'home_denied'       => ['type' => 'home',  'label' => 'Beneficiary denies availing services', 'finding' => 'services_denied'],
        'home_photo'        => ['type' => 'home',  'label' => 'Beneficiary photo does not match',   'finding' => 'photo_mismatch'],
        'medical_gaps'      => ['type' => 'medical', 'label' => 'Medical records missing / incomplete', 'finding' => 'record_gaps'],
        'field_gaps'        => ['type' => 'field', 'label' => 'Field visit: records missing / incomplete', 'finding' => 'record_gaps'],
        'infra_not_found'   => ['type' => 'infra', 'label' => 'Hospital not found at address',      'finding' => 'not_found'],
        'infra_deficient'   => ['type' => 'infra', 'label' => 'Infrastructure / HR deficiencies',   'finding' => 'deficient'],
    ];

    /** Telephonic conclusions shown as their own columns. */
    public const CONCLUSION_COLUMNS = ['Genuine', 'Not Genuine', 'Suspicious'];

    /* ═════════════════════════ Shared finding filter ═════════════════════════ */

    /** Labels for ?finding= keys, per list (shown as a filter note on the list). */
    public static function findingLabel(string $type, ?string $finding): ?string
    {
        foreach (self::FINDINGS as $f) {
            if ($f['type'] === $type && ($f['finding'] ?? null) === $finding) return $f['label'];
        }
        return null;
    }

    /** Apply a ?finding= filter to an audit query of the given type. Used by MIS and by the list pages. */
    public static function applyFinding(Builder $q, string $type, ?string $finding): Builder
    {
        if (! $finding) return $q;
        $t = $q->getModel()->getTable();

        return match ("{$type}:{$finding}") {
            'live:not_admitted'   => $q->where("$t.patient_still_admitted", 'No'),
            'live:no_scar'        => $q->where("$t.surgery_conducted", 'Yes')->where("$t.surgery_scar_present", 'No'),
            'home:services_denied'=> $q->where("$t.availed_services", 'No'),
            'home:photo_mismatch' => $q->where("$t.photo_match", 'No'),
            'medical:record_gaps',
            'field:record_gaps'   => $q->where(function ($w) use ($t) {
                foreach (array_keys(HospitalReportService::CHECKLIST) as $col) $w->orWhere("$t.$col", 'No');
            }),
            'infra:not_found'     => $q->where("$t.hospital_existence", 'No'),
            'infra:deficient'     => $q->where(function ($w) use ($t) {
                foreach (HospitalReportService::INFRA_CHECKS as $col => [$bad]) $w->orWhere("$t.$col", $bad);
                $w->orWhere("$t.ai_banner_pass", false)
                  ->orWhere(fn ($x) => $x->whereNotNull("$t.pmjay_beneficiaries_tms")->whereNotNull("$t.pmjay_beneficiaries_actual")
                                         ->whereColumn("$t.pmjay_beneficiaries_tms", '!=', "$t.pmjay_beneficiaries_actual"));
            }),
            default => $q,
        };
    }

    /** Limit an infrastructure-audit query to one hospital (typed code or name match). */
    public static function infraForHospital(Builder $q, Hospital $h): Builder
    {
        $t = $q->getModel()->getTable();
        return $q->where(function ($w) use ($h, $t) {
            $w->whereRaw("LOWER(TRIM($t.hospital_name)) = ?", [mb_strtolower(trim($h->name))]);
            if (filled($h->hospital_code)) {
                $w->orWhereRaw("LOWER(TRIM($t.hospital_id)) = ?", [mb_strtolower(trim($h->hospital_code))]);
            }
        });
    }

    /* ═════════════════════════ MIS builders ═════════════════════════ */

    /**
     * @return array{rows: Collection, totals: object, unmatched: object|null}
     */
    public function build(string $groupBy, Carbon $from, Carbon $to, array $filters = []): array
    {
        $dmoId      = $filters['dmo_id'] ?? null;
        $hospitalId = $filters['hospital_id'] ?? null;
        $districtId = $filters['district_id'] ?? null;   // hospital MIS: hospital's district
        $search     = $filters['search'] ?? null;        // hospital MIS: name / code

        $facts = $this->facts($from, $to, $dmoId);       // [type => Collection of {id, dmo, hospital, conclusion}]
        $hits  = $this->findingHits($from, $to, $dmoId); // [findingKey => set of audit ids]
        $conclusionIds = $this->conclusionIds();

        $key = $groupBy === 'dmo' ? 'dmo' : 'hospital';

        // aggregate
        $agg = [];
        foreach ($facts as $type => $rows) {
            foreach ($rows as $r) {
                $g = $r->{$key};
                $a = &$agg[$g ?? 'none'];
                $a['types'][$type] = ($a['types'][$type] ?? 0) + 1;
                if ($type === 'telephonic' && $r->conclusion) {
                    $a['conclusions'][$r->conclusion] = ($a['conclusions'][$r->conclusion] ?? 0) + 1;
                }
                foreach (self::FINDINGS as $fk => $f) {
                    if ($f['type'] === $type && isset($hits[$fk][$r->id])) {
                        $a['findings'][$fk] = ($a['findings'][$fk] ?? 0) + 1;
                    }
                }
                unset($a);
            }
        }

        // entities
        if ($groupBy === 'dmo') {
            $entities = User::where('role', 'dmo')
                ->when($dmoId, fn ($q) => $q->where('id', $dmoId))
                ->with(['districts' => fn ($q) => $q->orderBy('name')])
                ->orderBy('name')->get(['id', 'name', 'is_active'])
                ->filter(fn ($u) => $u->is_active || isset($agg[$u->id]))
                ->map(fn ($u) => (object) ['id' => $u->id, 'name' => $u->name,
                    'sub' => $u->districts->pluck('name')->implode(', ') ?: 'No districts assigned',
                    'scope' => ['dmo_id' => $u->id]]);
        } else {
            $ids = collect(array_keys($agg))->filter(fn ($k) => $k !== 'none')->values();
            $entities = Hospital::whereIn('hospitals.id', $ids)
                ->when($hospitalId, fn ($q) => $q->where('hospitals.id', $hospitalId))
                ->when($districtId, fn ($q) => $q->where('hospitals.district_id', $districtId))
                ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('hospitals.name', 'like', "%{$search}%")
                                                              ->orWhere('hospitals.hospital_code', 'like', "%{$search}%")))
                ->with('district:id,name')
                ->get(['id', 'name', 'hospital_code', 'hospital_type', 'district_id'])
                ->map(fn ($h) => (object) ['id' => $h->id, 'name' => $h->name,
                    'sub' => collect([$h->hospital_code, $h->hospital_type, $h->district?->name])->filter()->implode(' · '),
                    'scope' => ['hospital_id' => $h->id]]);
        }

        $period = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
        $extraScope = $groupBy === 'hospital' && $dmoId ? ['dmo_id' => $dmoId] : [];

        $rows = $entities->map(fn ($e) => $this->row($e, $agg[$e->id] ?? [], $period + $e->scope + $extraScope, $conclusionIds))
            ->values();

        if ($groupBy === 'hospital') {
            $rows = $rows->sortBy([['critical', 'desc'], ['total', 'desc'], ['name', 'asc']])->values();
        }

        // Totals row (links scoped to the whole filter)
        $all = ['types' => [], 'conclusions' => [], 'findings' => []];
        foreach ($rows as $r) {
            foreach (['types', 'conclusions', 'findings'] as $part) {
                foreach ($r->raw[$part] ?? [] as $k => $n) $all[$part][$k] = ($all[$part][$k] ?? 0) + $n;
            }
        }
        $totalScope = $period + ($dmoId ? ['dmo_id' => $dmoId] : []);
        $canLinkTotals = $groupBy === 'dmo' || (! $districtId && ! $search && ! $hospitalId);

        // Hospital MIS without a hospital filter: the Total also includes audits not tied to a hospital,
        // so it equals what the linked audit lists show.
        if ($groupBy === 'hospital' && $canLinkTotals && ! empty($agg['none'])) {
            foreach (['types', 'conclusions', 'findings'] as $part) {
                foreach ($agg['none'][$part] ?? [] as $k => $n) $all[$part][$k] = ($all[$part][$k] ?? 0) + $n;
            }
        }
        $totals = $this->row((object) ['id' => null, 'name' => 'Total', 'sub' => null, 'scope' => []], $all,
            $canLinkTotals ? $totalScope : null, $conclusionIds);

        // Audits that could not be tied to a hospital (e.g. infrastructure audits with a typed-in name)
        $unmatched = $groupBy === 'hospital' && ! empty($agg['none']) && ! $districtId && ! $search && ! $hospitalId
            ? (object) ['types' => $agg['none']['types'] ?? []] : null;

        return compact('rows', 'totals', 'unmatched');
    }

    /** One table row: totals, drill-down links. $scope null = no links. */
    private function row(object $e, array $a, ?array $scope, array $conclusionIds): object
    {
        $link = fn (string $type, array $extra = []) => $scope === null ? null : $this->listUrl($type, $scope + $extra);

        $types = collect(self::TYPES)->map(fn ($t, $k) => (object) [
            'key' => $k, 'label' => $t['label'], 'dot' => $t['dot'],
            'count' => $a['types'][$k] ?? 0, 'url' => $link($k),
        ])->filter(fn ($t) => $t->count > 0)->values();

        $conclusions = collect(self::CONCLUSION_COLUMNS)->mapWithKeys(fn ($name) => [$name => (object) [
            'count' => $this->conclusionCount($a['conclusions'] ?? [], $name),
            'url'   => isset($conclusionIds[mb_strtolower($name)]) ? $link('telephonic', ['conclusion_id' => $conclusionIds[mb_strtolower($name)]]) : null,
        ]]);

        $findings = collect(self::FINDINGS)->map(function ($f, $k) use ($a, $link, $conclusionIds) {
            $extra = $f['params'] ?? [];
            if (isset($f['finding'])) $extra['finding'] = $f['finding'];
            if (isset($f['conclusion'])) {
                $cid = $conclusionIds[mb_strtolower($f['conclusion'])] ?? null;
                $extra = $cid ? ['conclusion_id' => $cid] : null;
            }
            return (object) [
                'key' => $k, 'label' => $f['label'], 'type' => self::TYPES[$f['type']]['label'],
                'count' => $a['findings'][$k] ?? 0,
                'url' => $extra === null ? null : $link($f['type'], $extra),
            ];
        })->filter(fn ($f) => $f->count > 0)->values();

        return (object) [
            'id' => $e->id, 'name' => $e->name, 'sub' => $e->sub,
            'total' => $types->sum('count'), 'types' => $types,
            'conclusions' => $conclusions,
            'critical' => $findings->sum('count'), 'findings' => $findings,
            'raw' => $a,
        ];
    }

    private function conclusionCount(array $byName, string $name): int
    {
        foreach ($byName as $k => $n) if (strcasecmp(trim($k), $name) === 0) return $n;
        return 0;
    }

    /** Build an audit-list URL; translates params for lists that use different names. */
    public function listUrl(string $type, array $params): string
    {
        if ($type === 'field' && isset($params['dmo_id'])) {          // field list: dmo_id means "assigned to"
            $params['submitted_by'] = $params['dmo_id'];
            unset($params['dmo_id']);
        }
        return route(self::TYPES[$type]['route'], array_filter($params, fn ($v) => $v !== null && $v !== ''));
    }

    private function conclusionIds(): array
    {
        return AuditConclusion::pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim($name)) => $id])->all();
    }

    /* ═════════════════════════ Data ═════════════════════════ */

    /** Base query for a type: period + optional DMO. */
    public function base(string $type, Carbon $from, Carbon $to, ?int $dmoId): Builder
    {
        $model = match ($type) {
            'telephonic' => new TelephonicAudit, 'live' => new LiveAudit, 'medical' => new MedicalAudit,
            'home' => new BeneficiaryAudit, 'infra' => new InfrastructureAudit, 'field' => new FieldVisit,
        };
        $t = $model->getTable();

        return $model->newQuery()
            ->whereBetween("$t.created_at", [$from, $to])
            ->when($dmoId, fn ($q) => $q->where("$t.submitted_by", $dmoId));
    }

    /** Lightweight rows per audit: id, dmo, hospital id (null if unknown), telephonic conclusion. */
    private function facts(Carbon $from, Carbon $to, ?int $dmoId): array
    {
        $out = [];

        $out['telephonic'] = $this->base('telephonic', $from, $to, $dmoId)
            ->leftJoin('pmjay_treatments as tr', 'tr.id', '=', 'telephonic_audits.pmjay_treatment_id')
            ->leftJoin('audit_conclusions as c', 'c.id', '=', 'telephonic_audits.audit_conclusion_id')
            ->toBase()->get(['telephonic_audits.id', 'telephonic_audits.submitted_by as dmo', 'tr.hospital_id as hospital', 'c.name as conclusion']);

        $out['live'] = $this->base('live', $from, $to, $dmoId)->toBase()
            ->get(['id', 'submitted_by as dmo', 'hospital_id as hospital']);

        $out['medical'] = $this->base('medical', $from, $to, $dmoId)
            ->leftJoin('pmjay_treatments as tr', 'tr.id', '=', 'medical_audits.audit_id')
            ->toBase()->get(['medical_audits.id', 'medical_audits.submitted_by as dmo', 'tr.hospital_id as hospital']);

        $out['home'] = $this->base('home', $from, $to, $dmoId)->toBase()
            ->get(['id', 'submitted_by as dmo', 'hospital_id as hospital']);

        $out['field'] = $this->base('field', $from, $to, $dmoId)
            ->leftJoin('pmjay_audits as pa', 'pa.id', '=', 'field_visits.audit_id')
            ->leftJoin('pmjay_treatments as tr', 'tr.id', '=', 'pa.pmjay_treatment_id')
            ->toBase()->get(['field_visits.id', 'field_visits.submitted_by as dmo', 'tr.hospital_id as hospital']);

        // Infrastructure: hospital is typed in → match by code, else by name
        $byCode = Hospital::whereNotNull('hospital_code')->pluck('id', 'hospital_code')
            ->mapWithKeys(fn ($id, $c) => [mb_strtolower(trim($c)) => $id]);
        $byName = Hospital::pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [mb_strtolower(trim($n)) => $id]);
        $out['infra'] = $this->base('infra', $from, $to, $dmoId)->toBase()
            ->get(['id', 'submitted_by as dmo', 'hospital_id as code', 'hospital_name'])
            ->map(fn ($r) => (object) ['id' => $r->id, 'dmo' => $r->dmo, 'conclusion' => null,
                'hospital' => $byName[mb_strtolower(trim((string) $r->hospital_name))]
                           ?? $byCode[mb_strtolower(trim((string) $r->code))] ?? null]);

        foreach ($out as $type => $rows) {
            $out[$type] = $rows->map(function ($r) {
                $r->conclusion = $r->conclusion ?? null;
                return $r;
            });
        }
        return $out;
    }

    /** For every finding: the set of audit ids (in the period) that have it. */
    private function findingHits(Carbon $from, Carbon $to, ?int $dmoId): array
    {
        $hits = [];
        foreach (self::FINDINGS as $fk => $f) {
            $q = $this->base($f['type'], $from, $to, $dmoId);
            $t = $q->getModel()->getTable();

            if (isset($f['finding'])) {
                self::applyFinding($q, $f['type'], $f['finding']);
            } elseif (isset($f['conclusion'])) {
                $q->whereIn("$t.audit_conclusion_id", AuditConclusion::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($f['conclusion'])])->select('id'));
            } else {
                foreach ($f['params'] ?? [] as $col => $val) $q->where("$t.$col", $val);
            }
            $hits[$fk] = array_flip($q->pluck("$t.id")->all());
        }
        return $hits;
    }
}
