<?php

namespace App\Services;

use App\Models\Audits\MedicalAudit;
use App\Models\Audits\TelephonicAudit;
use App\Models\LiveAudit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AI summaries (Anthropic Claude) of free-text audit findings:
 *   telephonic → conclusion + observation of every call
 *   medical    → overall_remarks of every medical audit
 *   live       → bedside findings (money charged, patient absent, scar, AI photo check) + complaints/remarks
 *
 * Uses the same filters as the dashboard (DMO, hospital, period).
 * No patient names or phone numbers are sent — only hospital, district, conclusion and the remark text.
 * Results are cached; the cache key changes automatically when audits are added or edited.
 */
class AuditInsightService
{
    private const MAX_ITEMS     = 500;  // most recent N entries sent to the model
    private const MAX_TEXT_CHARS = 600; // per-entry truncation

    public function summarise(string $type, Carbon $from, Carbon $to, ?int $dmoId, ?int $hospitalId, bool $fresh = false): array
    {
        $items = match ($type) {
            'telephonic' => $this->telephonicItems($from, $to, $dmoId, $hospitalId),
            'medical'    => $this->medicalItems($from, $to, $dmoId, $hospitalId),
            'live'       => $this->liveItems($from, $to, $dmoId, $hospitalId),
            default      => throw new \InvalidArgumentException("Unknown summary type: {$type}"),
        };

        $meta = [
            'count'     => $items['total'],
            'used'      => count($items['rows']),
            'breakdown' => $items['breakdown'] ?? null,
        ];

        if ($items['total'] === 0 || count($items['rows']) === 0) {
            return $meta + ['summary' => null, 'generated_at' => null, 'cached' => false];
        }

        $key = 'audit-insight:' . md5(json_encode([
            $type, $from->toDateString(), $to->toDateString(), $dmoId, $hospitalId,
            $items['total'], $items['fingerprint'], $this->model(),
        ]));

        if ($fresh) Cache::forget($key);

        $cached = Cache::get($key);
        if ($cached) return $meta + $cached + ['cached' => true];

        $summary = $this->askClaude($this->prompt($type, $items['rows'], $items['total'], $meta['breakdown']));
        $result  = ['summary' => $summary, 'generated_at' => now()->toIso8601String()];
        Cache::put($key, $result, now()->addDays(7));

        return $meta + $result + ['cached' => false];
    }

    /* ── Data ───────────────────────────────────────────────────────── */

    private function telephonicItems(Carbon $from, Carbon $to, ?int $dmoId, ?int $hospitalId): array
    {
        $q = TelephonicAudit::query()
            ->whereBetween('telephonic_audits.created_at', [$from, $to])
            ->when($dmoId, fn ($q) => $q->where('telephonic_audits.submitted_by', $dmoId))
            ->when($hospitalId, fn ($q) => $q->whereHas('pmjay_treatment', fn ($t) => $t->where('hospital_id', $hospitalId)));

        $total       = (clone $q)->count();
        $fingerprint = (clone $q)->max('telephonic_audits.updated_at');

        $breakdown = (clone $q)
            ->leftJoin('audit_conclusions as c', 'c.id', '=', 'telephonic_audits.audit_conclusion_id')
            ->selectRaw("COALESCE(c.name, 'Not set') as conclusion, COUNT(*) as n")
            ->groupBy('c.name')->orderByDesc('n')
            ->pluck('n', 'conclusion')->map(fn ($n) => (int) $n)->all();

        $rows = (clone $q)
            ->with(['audit_conclusion:id,name', 'pmjay_treatment:id,hospital_id,patient_district_id',
                    'pmjay_treatment.hospital:id,name', 'pmjay_treatment.patientDistrict:id,name', 'submittedBy:id,name'])
            ->latest('telephonic_audits.created_at')->limit(self::MAX_ITEMS)->get()
            ->map(fn ($a) => [
                'conclusion'  => $a->audit_conclusion?->name ?? 'Not set',
                'hospital'    => $a->pmjay_treatment?->hospital?->name ?? 'Unknown',
                'district'    => $a->pmjay_treatment?->patientDistrict?->name,
                'dmo'         => $a->submittedBy?->name,
                'observation' => $this->clean($a->observation),
            ])
            ->filter(fn ($r) => $r['observation'] !== '' || $r['conclusion'] !== 'Not set')
            ->values()->all();

        return compact('total', 'fingerprint', 'breakdown', 'rows');
    }

    private function medicalItems(Carbon $from, Carbon $to, ?int $dmoId, ?int $hospitalId): array
    {
        $q = MedicalAudit::query()
            ->whereBetween('medical_audits.created_at', [$from, $to])
            ->when($dmoId, fn ($q) => $q->where('medical_audits.submitted_by', $dmoId))
            ->when($hospitalId, fn ($q) => $q->whereHas('pmjay_treatment', fn ($t) => $t->where('hospital_id', $hospitalId)));

        $total       = (clone $q)->count();
        $fingerprint = (clone $q)->max('updated_at');

        $rows = (clone $q)
            ->with(['pmjay_treatment:id,hospital_id,patient_district_id', 'pmjay_treatment.hospital:id,name',
                    'pmjay_treatment.patientDistrict:id,name', 'submittedBy:id,name'])
            ->latest()->limit(self::MAX_ITEMS)->get()
            ->map(function ($a) {
                $gaps = collect(HospitalReportService::CHECKLIST)
                    ->filter(fn ($label, $field) => strcasecmp((string) $a->{$field}, 'No') === 0)
                    ->values()->all();

                return [
                    'hospital'        => $a->pmjay_treatment?->hospital?->name ?? 'Unknown',
                    'district'        => $a->pmjay_treatment?->patientDistrict?->name,
                    'dmo'             => $a->submittedBy?->name,
                    'treatment_type'  => $a->treatment_type,
                    'checklist_no'    => $gaps,
                    'overall_remarks' => $this->clean($a->overall_remarks),
                ];
            })
            ->filter(fn ($r) => $r['overall_remarks'] !== '' || $r['checklist_no'])
            ->values()->all();

        return compact('total', 'fingerprint', 'rows');
    }

    private function liveItems(Carbon $from, Carbon $to, ?int $dmoId, ?int $hospitalId): array
    {
        $q = LiveAudit::query()
            ->whereBetween('live_audits.created_at', [$from, $to])
            ->when($dmoId, fn ($q) => $q->where('live_audits.submitted_by', $dmoId))
            ->when($hospitalId, fn ($q) => $q->where('live_audits.hospital_id', $hospitalId));

        $total       = (clone $q)->count();
        $fingerprint = (clone $q)->max('live_audits.updated_at');

        $is = fn ($v, $want) => $v !== null && strcasecmp(trim((string) $v), $want) === 0;

        $audits = (clone $q)
            ->with(['hospital:id,name', 'district:id,name', 'submittedBy:id,name'])
            ->latest('live_audits.created_at')->limit(self::MAX_ITEMS)->get();

        $rows = $audits->map(function ($a) use ($is) {
            $flags = [];
            if ($is($a->money_charged, 'Yes')) {
                $flags[] = 'Money charged' . ($a->money_charged_amount ? ' Rs ' . number_format((float) $a->money_charged_amount) : '')
                    . ($is($a->receipt_available, 'Yes') ? ' (receipt available)' : '');
            }
            if ($is($a->patient_still_admitted, 'No'))  $flags[] = 'Patient not found admitted';
            if ($is($a->surgery_conducted, 'Yes') && $is($a->surgery_scar_present, 'No')) $flags[] = 'Surgery claimed but no scar';
            if ($is($a->patient_id_collected, 'No'))    $flags[] = 'Patient ID not collected';
            if (! $a->ai_bed_detected)                  $flags[] = 'AI: bed not detected in photo';
            if (! $a->ai_patient_detected)              $flags[] = 'AI: patient not detected in photo';
            if ($is($a->previous_hospitalisation, 'Yes')) $flags[] = 'Previous hospitalisation';
            if ($is($a->referred_from_other, 'Yes'))    $flags[] = 'Referred from ' . ($a->referred_from_name ?: 'another facility');

            return [
                'hospital'       => $a->hospital?->name ?? 'Unknown',
                'district'       => $a->district?->name,
                'dmo'            => $a->submittedBy?->name,
                'treatment_type' => $a->treatment_type,
                'package'        => $this->clean($a->package_booked),
                'flags'          => $flags,
                'complaints'     => $this->clean($a->presenting_complaints),
                'tests_done'     => $this->clean($a->diagnostic_tests_done),
                'remarks'        => $this->clean(collect([$a->other_remarks, $a->patient_still_admitted_remarks,
                                        $a->surgery_scar_remarks, $a->previous_hospitalisation_remarks])->filter()->implode(' | ')),
            ];
        })->values()->all();

        // Exact counts of the structured findings (shown as chips; given to the model as facts)
        $breakdown = array_filter([
            'Money charged'              => $audits->filter(fn ($a) => $is($a->money_charged, 'Yes'))->count(),
            'Patient not found admitted' => $audits->filter(fn ($a) => $is($a->patient_still_admitted, 'No'))->count(),
            'Surgery but no scar'        => $audits->filter(fn ($a) => $is($a->surgery_conducted, 'Yes') && $is($a->surgery_scar_present, 'No'))->count(),
            'ID not collected'           => $audits->filter(fn ($a) => $is($a->patient_id_collected, 'No'))->count(),
            'AI photo check failed'      => $audits->filter(fn ($a) => ! $a->ai_bed_detected || ! $a->ai_patient_detected)->count(),
        ]);
        $breakdown = ['Audits' => $audits->count()] + $breakdown;

        return compact('total', 'fingerprint', 'breakdown', 'rows');
    }

    private function clean(?string $text): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
        return mb_strimwidth($text, 0, self::MAX_TEXT_CHARS, '…');
    }

    /* ── Prompt ─────────────────────────────────────────────────────── */

    private function prompt(string $type, array $rows, int $total, ?array $breakdown): string
    {
        $what = match ($type) {
            'telephonic' => "telephonic verification calls made by District Medical Officers (DMOs) to PMJAY beneficiaries. Each entry has the DMO's conclusion (e.g. Genuine, Not Genuine, Suspicious, Out of pocket expenditure, Unable to connect) and their free-text observation from the call.",
            'medical'    => "medical record audits done by DMOs at PMJAY empanelled hospitals. Each entry has the DMO's overall remarks and the list of record-keeping checklist items marked \"No\" (missing/incomplete).",
            'live'       => "live (bedside) audits where a DMO visits an admitted PMJAY patient in hospital. Each entry has red-flag findings (e.g. money charged to the patient, patient not found admitted, surgery claimed but no scar, ID not collected, AI could not detect the bed/patient in the bedside photo), the presenting complaints, tests done and the DMO's remarks.",
        };

        $sample = count($rows) < $total
            ? "You are given the most recent " . count($rows) . " of {$total} entries."
            : "You are given all {$total} entries.";

        $counts = $breakdown ? "\nExact counts computed from the database (use these numbers as-is): " . json_encode($breakdown) : '';

        return <<<PROMPT
You are assisting the audit cell of Ayushman Bharat PM-JAY (Assam). Below are {$what}
{$sample}{$counts}

Write a concise, factual summary for senior officials. Rules:
- Base every statement only on the entries. Do not invent facts, numbers or hospital names.
- Remarks may be informal, abbreviated or in Assamese/Hindi; interpret them and write in clear English.
- When you give a count, count it from the entries; say "about" if it is approximate.
- Name hospitals only when they appear in the entries; flag a hospital when it recurs across several problematic entries.
- Keep it short: this is read on a dashboard.

Return ONLY a JSON object, no markdown, with exactly these keys:
{
  "headline": "one sentence, max 30 words, the single most important takeaway",
  "key_findings": ["3 to 6 short bullet strings"],
  "themes": [{"theme": "short name", "count": integer, "detail": "one sentence", "examples": ["up to 2 short paraphrased examples"]}],
  "hospitals_of_concern": [{"hospital": "exact name from entries", "reason": "one sentence"}],
  "recommended_actions": ["2 to 4 short, concrete actions"]
}
Use empty arrays where nothing applies.

ENTRIES (JSON lines):
{$this->jsonLines($rows)}
PROMPT;
    }

    private function jsonLines(array $rows): string
    {
        return collect($rows)->map(fn ($r) => json_encode(array_filter($r, fn ($v) => $v !== null && $v !== '' && $v !== []), JSON_UNESCAPED_UNICODE))->implode("\n");
    }

    /* ── Anthropic call ─────────────────────────────────────────────── */

    private function model(): string
    {
        return config('services.anthropic.summary_model') ?: 'claude-haiku-4-5';
    }

    private function askClaude(string $prompt): array
    {
        $key = config('services.anthropic.api_key');
        if (blank($key)) {
            throw new \RuntimeException('ANTHROPIC_API_KEY is not set in .env');
        }

        $response = Http::timeout(120)
            ->withHeaders([
                'x-api-key'         => $key,
                'anthropic-version' => '2023-06-01',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model'      => $this->model(),
                'max_tokens' => 2000,
                'messages'   => [['role' => 'user', 'content' => $prompt]],
            ]);

        if (! $response->successful()) {
            Log::error('AuditInsightService: Anthropic API error', ['status' => $response->status(), 'body' => $response->body()]);
            $msg = $response->json('error.message') ?: 'HTTP ' . $response->status();
            throw new \RuntimeException('Anthropic API error: ' . $msg);
        }

        $text = trim((string) $response->json('content.0.text', ''));
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text);
        if (preg_match('/\{.*\}/s', $text, $m)) $text = $m[0];

        $data = json_decode($text, true);
        if (! is_array($data)) {
            Log::warning('AuditInsightService: non-JSON reply', ['text' => $text]);
            throw new \RuntimeException('The AI reply could not be read. Please try again.');
        }

        return [
            'headline'             => (string) ($data['headline'] ?? ''),
            'key_findings'         => array_values(array_filter((array) ($data['key_findings'] ?? []), 'is_string')),
            'themes'               => array_values(array_filter((array) ($data['themes'] ?? []), 'is_array')),
            'hospitals_of_concern' => array_values(array_filter((array) ($data['hospitals_of_concern'] ?? []), 'is_array')),
            'recommended_actions'  => array_values(array_filter((array) ($data['recommended_actions'] ?? []), 'is_string')),
        ];
    }
}
