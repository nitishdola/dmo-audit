<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\User;
use App\Services\AlertService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin → Alerts: one tab per fraud / alert trigger. */
class AlertController extends Controller
{
    public function index(Request $request, AlertService $alerts, string $type = 'oop')
    {
        abort_unless(isset(AlertService::TYPES[$type]), 404);

        $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'],
            'dmo_id' => ['nullable', 'integer'], 'district_id' => ['nullable', 'integer'],
            'hospital_id' => ['nullable', 'integer'], 'with_cases' => ['nullable', 'in:0,1'],
        ]);

        // Default period: the last 3 months
        $from = Carbon::parse($request->input('from', now()->subMonths(3)->startOfMonth()))->startOfDay();
        $to   = Carbon::parse($request->input('to', now()))->endOfDay();

        $filters = [
            'dmo_id'      => $request->integer('dmo_id') ?: null,
            'district_id' => $request->integer('district_id') ?: null,
            'hospital_id' => $request->integer('hospital_id') ?: null,
            'with_cases'  => $request->input('with_cases', '1') === '1',
        ];

        $rows = $alerts->rows($type, $from, $to, $filters);

        if ($request->input('export') === 'csv') {
            return $this->csv($type, $rows);
        }

        $counts    = $alerts->counts($from, $to, $filters);
        $dmos      = User::where('role', 'dmo')->orderBy('name')->get(['id', 'name']);
        $districts = District::orderBy('name')->get(['id', 'name']);
        $hospitals = DB::table('hospitals')->orderBy('name')->get(['id', 'name', 'hospital_code']);
        $meta      = AlertService::TYPES[$type];

        return view('admin.alerts.index', compact('type', 'meta', 'rows', 'counts', 'from', 'to', 'filters', 'dmos', 'districts', 'hospitals'));
    }

    private function csv(string $type, $rows): StreamedResponse
    {
        $d = fn ($v) => $v ? $v->format('d-m-Y') : '';
        [$head, $line] = match ($type) {
            'oop', 'no_home' => [
                ['Audit date', 'Case ID', 'Hospital', 'Hospital code', 'District', 'DMO', 'Days since audit', 'Observation'],
                fn ($r) => [$d($r->date), $r->case_id, $r->hospital, $r->hospital_code, $r->district, $r->dmo, $r->days_open, $r->observation],
            ],
            'bed_money' => [
                ['Audit date', 'Registration no.', 'PMJAY ID', 'Hospital', 'Hospital code', 'District', 'DMO', 'Amount charged', 'Receipt available', 'Remarks'],
                fn ($r) => [$d($r->date), $r->registration_number, $r->pmjay_id, $r->hospital, $r->hospital_code, $r->district, $r->dmo, $r->money_charged_amount, $r->receipt_available, $r->other_remarks],
            ],
            'not_found' => [
                ['Investigation date', 'Hospital', 'Hospital code', 'District', 'Address', 'DMO', 'Remarks'],
                fn ($r) => [$d($r->date), $r->hospital, $r->hospital_code, $r->district, $r->hospital_address, $r->dmo, $r->hospital_existence_remarks],
            ],
            'infra_due' => [
                ['Hospital', 'Hospital code', 'District', 'Last infrastructure audit', 'Months since', 'PMJAY cases (12 months)'],
                fn ($r) => [$r->hospital, $r->hospital_code, $r->district, $r->last_date ? $d($r->last_date) : 'Never', $r->months_since ?? '', $r->cases],
            ],
            'no_ot' => [
                ['Hospital', 'Hospital code', 'District', 'Infra audit date (OT not available)', 'DMO', 'Surgical claims (12 months)', 'Remarks'],
                fn ($r) => [$r->hospital, $r->hospital_code, $r->district, $d($r->date), $r->dmo, $r->surgical_cases, $r->remarks],
            ],
        };

        return response()->streamDownload(function () use ($rows, $head, $line) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $head);
            foreach ($rows as $r) fputcsv($out, $line($r));
            fclose($out);
        }, 'alerts-' . $type . '-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
