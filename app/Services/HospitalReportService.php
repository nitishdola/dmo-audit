<?php

namespace App\Services;

use App\Models\Audits\BeneficiaryAudit;
use App\Models\Audits\FieldVisit;
use App\Models\Audits\InfrastructureAudit;
use App\Models\Audits\MedicalAudit;
use App\Models\Audits\TelephonicAudit;
use App\Models\Hospital;
use App\Models\LiveAudit;
use App\Models\PmjayTreatment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the hospital-wise audit summary & findings shown on the admin dashboard.
 *
 * How each audit type is tied to a hospital:
 *   Live, Home Visit     → hospital_id column
 *   Telephonic           → pmjay_treatment_id → pmjay_treatments.hospital_id
 *   Medical              → audit_id           → pmjay_treatments.hospital_id
 *   Field                → audit_id → pmjay_audits.pmjay_treatment_id → pmjay_treatments.hospital_id
 *   Infrastructure       → free text: hospital_id (= hospitals.hospital_code) OR hospital_name (= hospitals.name)
 */
class HospitalReportService
{
    /** Medical / Field record-keeping checklist (same labels as the audit detail pages). */
    public const CHECKLIST = [
        'outdoor_register'          => 'Outdoor Register',
        'indoor_register'           => 'Indoor Register',
        'ot_register'               => 'OT Register',
        'lab_register'              => 'Lab Register',
        'ipd_complete'              => 'IPD File Complete',
        'ipd_aligns'                => 'IPD Aligns with Treatment',
        'ot_notes_available'        => 'OT Notes Available',
        'ot_notes_complete'         => 'OT Notes Complete',
        'ot_notes_align'            => 'OT Notes Align',
        'pre_anaesthesia'           => 'Pre-Anaesthesia Checkup',
        'nursing_notes_available'   => 'Nursing Notes Available',
        'nursing_notes_complete'    => 'Nursing Notes Complete',
        'doctor_notes_available'    => 'Doctor Notes Available',
        'doctor_notes_complete'     => 'Doctor Notes Complete',
        'progress_chart_available'  => 'Progress Chart Available',
        'progress_chart_complete'   => 'Progress Chart Complete',
        'treatment_chart_available' => 'Treatment Chart Available',
        'treatment_chart_complete'  => 'Treatment Chart Complete',
        'monitoring_available'      => 'Monitoring Chart Available',
        'discharge_summary'         => 'Discharge Summary',
    ];

    /** Infrastructure items where "No" (or the listed value) is a deficiency. */
    public const INFRA_CHECKS = [
        'hospital_existence'     => ['No', 'Hospital not found at the address'],
        'dghs_registered'        => ['No', 'Not registered with DGHS'],
        'pmam_kiosk_available'   => ['No', 'No PMAM kiosk'],
        'promo_boards_displayed' => ['No', 'PMJAY promotional boards not displayed'],
        'bed_distance_adequate'  => ['No', 'Inadequate distance between beds'],
        'hdu_available'          => ['No', 'HDU not available'],
        'icu_available'          => ['No', 'ICU not available'],
        'icu_well_equipped'      => ['No', 'ICU not well equipped'],
        'ot_available'           => ['No', 'OT not available'],
        'ot_sterilization'       => ['No', 'OT sterilisation inadequate'],
        'ot_lighting'            => ['No', 'OT lighting inadequate'],
        'ot_ac'                  => ['No', 'OT not air-conditioned'],
        'ot_well_equipped'       => ['No', 'OT not well equipped'],
        'biomedical_waste'       => ['No', 'Biomedical waste not managed'],
        'pmam_available'         => ['No', 'PMAM not available'],
        'onduty_doctors'         => ['No', 'No on-duty doctors'],
        'adequate_nurses'        => ['No', 'Inadequate nursing staff'],
        'nurses_qualified'       => ['No', 'Nurses not qualified'],
        'technicians_available'  => ['No', 'Technicians not available'],
        'pharmacists_available'  => ['No', 'Pharmacists not available'],
        'specialists_available'  => ['No', 'Specialists not available'],
        'overall_hygiene'        => ['Poor', 'Poor overall hygiene'],
        'hospital_response'      => ['Non Co-operative', 'Hospital was non co-operative'],
        'pathology_diagnostics'  => ['Not Available', 'No pathology / diagnostics'],
    ];

    public function build(Hospital $hospital, Carbon $from, Carbon $to, ?int $dmoId = null): array
    {
        $hospital->loadMissing('district');

        $scope = fn (Builder $q, string $table) => $q
            ->whereBetween("$table.created_at", [$from, $to])
            ->when($dmoId, fn ($q) => $q->where("$table.submitted_by", $dmoId));

        $viaTreatment = fn (Builder $q) => $q->where('hospital_id', $hospital->id);

        /* ── Fetch ───────────────────────────────────────────────── */

        $telephonic = $scope(TelephonicAudit::query(), 'telephonic_audits')
            ->whereHas('pmjay_treatment', $viaTreatment)
            ->with(['submittedBy:id,name', 'audit_conclusion:id,name', 'pmjay_treatment:id,registration_id,patient_name'])
            ->latest()->get();

        $live = $scope(LiveAudit::query(), 'live_audits')
            ->where('hospital_id', $hospital->id)
            ->with('submittedBy:id,name')
            ->latest()->get();

        $medical = $scope(MedicalAudit::query(), 'medical_audits')
            ->whereHas('pmjay_treatment', $viaTreatment)
            ->with(['submittedBy:id,name', 'pmjay_treatment:id,registration_id,patient_name'])
            ->latest()->get();

        $field = $scope(FieldVisit::query(), 'field_visits')
            ->whereIn('audit_id', fn ($q) => $q->select('pmjay_audits.id')->from('pmjay_audits')
                ->join('pmjay_treatments', 'pmjay_treatments.id', '=', 'pmjay_audits.pmjay_treatment_id')
                ->where('pmjay_treatments.hospital_id', $hospital->id))
            ->with('submittedBy:id,name')
            ->latest()->get();

        $home = $scope(BeneficiaryAudit::query(), 'beneficiary_audits')
            ->where('hospital_id', $hospital->id)
            ->with('submittedBy:id,name')
            ->latest()->get();

        $infra = $scope(InfrastructureAudit::query(), 'infrastructure_audits')
            ->where(function ($q) use ($hospital) {
                $q->whereRaw('LOWER(TRIM(hospital_name)) = ?', [mb_strtolower(trim($hospital->name))]);
                if (filled($hospital->hospital_code)) {
                    $q->orWhereRaw('LOWER(TRIM(hospital_id)) = ?', [mb_strtolower(trim($hospital->hospital_code))]);
                }
            })
            ->with('submittedBy:id,name')
            ->latest()->get();

        $pmjay = PmjayTreatment::where('hospital_id', $hospital->id)
            ->whereBetween('admission_dt', [$from, $to])
            ->selectRaw('COUNT(*) as cases, COALESCE(SUM(amount_claim_paid),0) as claim_paid, COALESCE(SUM(amount_preauth_approved),0) as preauth')
            ->first();

        /* ── Shape ───────────────────────────────────────────────── */

        $teleRows = $telephonic->map(fn ($a) => [
            'id'         => $a->id,
            'at'         => $a->created_at,
            'dmo'        => $a->submittedBy?->name ?? '—',
            'patient'    => $a->pmjay_treatment?->patient_name ?? '—',
            'reg'        => $a->pmjay_treatment?->registration_id,
            'conclusion' => $a->audit_conclusion?->name ?? '—',
            'remarks'    => $a->observation,
            'url'        => route('admin.audits.telephonic.show', $a->id),
        ]);

        $liveRows = $live->map(function ($a) {
            $flags = [];
            if ($this->is($a->money_charged, 'Yes')) {
                $flags[] = 'Money charged' . ($a->money_charged_amount ? ' ₹' . number_format((float) $a->money_charged_amount) : '')
                    . ($this->is($a->receipt_available, 'Yes') ? ' (receipt available)' : '');
            }
            if ($this->is($a->patient_id_collected, 'No'))   $flags[] = 'Patient ID not collected';
            if ($this->is($a->patient_still_admitted, 'No')) $flags[] = 'Patient not found admitted';
            if ($this->is($a->surgery_conducted, 'Yes') && $this->is($a->surgery_scar_present, 'No')) $flags[] = 'Surgery claimed, no scar';
            if (! $a->ai_bed_detected || ! $a->ai_patient_detected) $flags[] = 'Bed photo: AI did not detect ' . (! $a->ai_bed_detected ? 'bed' : 'patient');
            if ($this->is($a->previous_hospitalisation, 'Yes')) $flags[] = 'Previous hospitalisation';

            return [
                'id'      => $a->id,
                'at'      => $a->created_at,
                'dmo'     => $a->submittedBy?->name ?? '—',
                'patient' => $a->patient_name ?? '—',
                'reg'     => $a->registration_number,
                'flags'   => $flags,
                'remarks' => $a->other_remarks,
                'oop'     => $this->is($a->money_charged, 'Yes') ? (float) $a->money_charged_amount : null,
                'url'     => route('admin.audits.live.show', $a->id),
            ];
        });

        $homeRows = $home->map(function ($a) {
            $flags = [];
            if ($this->is($a->ecard_charged, 'Yes'))   $flags[] = 'Charged for e-Card' . ($a->ecard_charge_amount ? ' ₹' . number_format((float) $a->ecard_charge_amount) : '');
            if ($this->is($a->availed_services, 'No')) $flags[] = 'Beneficiary denies availing services';
            if ($this->is($a->photo_match, 'No'))      $flags[] = 'Photo does not match';
            if ($this->is($a->surgery_scar, 'No'))     $flags[] = 'No surgery scar';
            if ($this->is($a->free_food, 'No'))        $flags[] = 'Free food not provided';

            return [
                'id'      => $a->id,
                'at'      => $a->created_at,
                'dmo'     => $a->submittedBy?->name ?? '—',
                'patient' => $a->name ?? '—',
                'reg'     => $a->pmjay_family_id,
                'flags'   => $flags,
                'remarks' => trim(collect([$a->recommendation, $a->other_remarks])->filter()->implode(' · ')) ?: null,
                'ecard'   => $this->is($a->ecard_charged, 'Yes') ? (float) $a->ecard_charge_amount : null,
                'url'     => route('admin.audits.beneficiary.show', $a->id),
            ];
        });

        $medicalRows = $medical->map(fn ($a) => $this->checklistRow($a, [
            'patient' => $a->patient_name ?: $a->pmjay_treatment?->patient_name,
            'reg'     => $a->pmjay_treatment?->registration_id,
            'url'     => route('admin.audits.medical.show', $a->id),
        ]));

        $fieldRows = $field->map(fn ($a) => $this->checklistRow($a, [
            'patient' => $a->patient_name,
            'reg'     => null,
            'url'     => route('admin.audits.field.show', $a->audit_id),
        ]));

        $infraRows = $infra->map(function ($a) {
            $flags = [];
            foreach (self::INFRA_CHECKS as $field => [$bad, $label]) {
                if ($this->is($a->{$field}, $bad)) $flags[] = $label;
            }
            if ($a->ai_banner_pass === false || $a->ai_banner_pass === 0) $flags[] = 'PMJAY banner failed AI check';
            if ($a->pmjay_beneficiaries_tms !== null && $a->pmjay_beneficiaries_actual !== null
                && (int) $a->pmjay_beneficiaries_tms !== (int) $a->pmjay_beneficiaries_actual) {
                $flags[] = "Beneficiaries: TMS {$a->pmjay_beneficiaries_tms} vs actual {$a->pmjay_beneficiaries_actual}";
            }

            return [
                'id'      => $a->id,
                'at'      => $a->created_at,
                'date'    => $a->investigation_date,
                'dmo'     => $a->submittedBy?->name ?? '—',
                'beds'    => $a->total_beds,
                'flags'   => $flags,
                'remarks' => trim(collect([$a->infra_other_remarks, $a->hr_other_remarks])->filter()->implode(' · ')) ?: null,
                'url'     => route('admin.audits.infra_audit.show', $a->id),
            ];
        });

        $counts = [
            'telephonic' => $teleRows->count(),
            'live'       => $liveRows->count(),
            'medical'    => $medicalRows->count(),
            'field'      => $fieldRows->count(),
            'home'       => $homeRows->count(),
            'infra'      => $infraRows->count(),
        ];
        $counts['total'] = array_sum($counts);

        $byConclusion = $teleRows->countBy('conclusion')->sortDesc();

        return [
            'hospital'     => $hospital,
            'from'         => $from,
            'to'           => $to,
            'counts'       => $counts,
            'pmjay'        => [
                'cases'      => (int) ($pmjay->cases ?? 0),
                'claim_paid' => (float) ($pmjay->claim_paid ?? 0),
                'preauth'    => (float) ($pmjay->preauth ?? 0),
            ],
            'keyFindings'  => $this->keyFindings($byConclusion, $teleRows, $liveRows, $homeRows, $medicalRows, $fieldRows, $infraRows),
            'telephonic'   => ['rows' => $teleRows, 'byConclusion' => $byConclusion],
            'live'         => ['rows' => $liveRows],
            'medical'      => ['rows' => $medicalRows, 'gaps' => $this->checklistGaps($medical)],
            'field'        => ['rows' => $fieldRows,   'gaps' => $this->checklistGaps($field)],
            'home'         => ['rows' => $homeRows],
            'infra'        => ['rows' => $infraRows],
        ];
    }

    /* ── Helpers ─────────────────────────────────────────────────── */

    private function is($value, string $expected): bool
    {
        return $value !== null && strcasecmp(trim((string) $value), $expected) === 0;
    }

    private function checklistRow($a, array $extra): array
    {
        $flags = collect(self::CHECKLIST)
            ->filter(fn ($label, $field) => $this->is($a->{$field}, 'No'))
            ->map(fn ($label) => "$label: No")
            ->values()->all();

        if ($this->is($a->lama, 'Yes')) array_unshift($flags, 'LAMA case');

        return $extra + [
            'id'      => $a->id,
            'at'      => $a->created_at,
            'dmo'     => $a->submittedBy?->name ?? '—',
            'flags'   => $flags,
            'remarks' => $a->overall_remarks ?? $a->other_remarks ?? null,
        ];
    }

    /** Per checklist item: how many audits answered "No" out of those that answered Yes/No. */
    private function checklistGaps(Collection $audits): Collection
    {
        if ($audits->isEmpty()) return collect();

        return collect(self::CHECKLIST)->map(function ($label, $field) use ($audits) {
            $answered = $audits->filter(fn ($a) => $this->is($a->{$field}, 'Yes') || $this->is($a->{$field}, 'No'))->count();
            $no       = $audits->filter(fn ($a) => $this->is($a->{$field}, 'No'))->count();
            return (object) compact('label', 'answered', 'no');
        })->filter(fn ($g) => $g->no > 0)->sortByDesc('no')->values();
    }

    private function keyFindings(Collection $byConclusion, Collection $tele, Collection $live, Collection $home,
                                 Collection $medical, Collection $field, Collection $infra): array
    {
        $f   = [];
        $add = function (string $tone, string $text) use (&$f) { $f[] = compact('tone', 'text'); };
        $rs  = fn ($n) => '₹' . number_format($n);

        foreach ([
            'Not Genuine'               => ['red',   'calls concluded "Not Genuine"'],
            'Suspicious'                => ['amber', 'calls concluded "Suspicious"'],
            'Out of pocket expenditure' => ['red',   'calls reported out-of-pocket expenditure'],
        ] as $name => [$tone, $text]) {
            $n = $byConclusion->first(fn ($c, $k) => strcasecmp((string) $k, $name) === 0);
            if ($n) $add($tone, "Telephonic: {$n} of {$tele->count()} {$text}");
        }

        $oop = $live->whereNotNull('oop');
        if ($oop->isNotEmpty()) $add('red', "Live: money charged in {$oop->count()} of {$live->count()} audits (total " . $rs($oop->sum('oop')) . ')');
        $this->countFlag($live, 'Patient not found admitted', 'red', 'Live: patient not found admitted in %d of %d audits', $add);
        $this->countFlag($live, 'Surgery claimed, no scar', 'red', 'Live: surgery claimed but no scar in %d of %d audits', $add);

        $ec = $home->whereNotNull('ecard');
        if ($ec->isNotEmpty()) $add('red', "Home visit: e-Card creation charged in {$ec->count()} of {$home->count()} visits (total " . $rs($ec->sum('ecard')) . ')');
        $this->countFlag($home, 'Beneficiary denies availing services', 'red', 'Home visit: beneficiary denies availing services in %d of %d visits', $add);
        $this->countFlag($home, 'Photo does not match', 'red', 'Home visit: photo mismatch in %d of %d visits', $add);
        $this->countFlag($home, 'No surgery scar', 'amber', 'Home visit: no surgery scar in %d of %d visits', $add);

        foreach (['Medical' => $medical, 'Field' => $field] as $label => $rows) {
            $withGaps = $rows->filter(fn ($r) => count($r['flags']) > 0)->count();
            if ($withGaps) $add('amber', "{$label} audit: record-keeping gaps in {$withGaps} of {$rows->count()} case files");
        }

        $latestInfra = $infra->first();
        if ($latestInfra && count($latestInfra['flags'])) {
            $add('amber', 'Infrastructure: ' . count($latestInfra['flags']) . ' deficiencies in latest audit — '
                . collect($latestInfra['flags'])->take(3)->implode('; ') . (count($latestInfra['flags']) > 3 ? '…' : ''));
        }

        return $f;
    }

    private function countFlag(Collection $rows, string $flag, string $tone, string $fmt, callable $add): void
    {
        $n = $rows->filter(fn ($r) => in_array($flag, $r['flags'], true))->count();
        if ($n) $add($tone, sprintf($fmt, $n, $rows->count()));
    }
}
