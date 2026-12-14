<?php

namespace App\Http\Controllers\DMO;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Models\PmjayAudit;
use App\Models\LiveAudit;
use App\Models\Audits\TelephonicAudit;
use App\Models\Audits\MedicalAudit;
use App\Models\Audits\InfrastructureAudit;
use App\Models\Audits\BeneficiaryAudit;
use Illuminate\View\View;
use Carbon\Carbon;
use App\Models\PmjayTreatment;
class DmoDashboardController extends Controller
{
    public function index(): View
    {

        $startOfLastMonth = Carbon::now()->subMonth()->startOfMonth();
        $endOfLastMonth = Carbon::now()->subMonth()->endOfMonth();

        $total_beneficiaries = PmjayTreatment::whereBetween('preauth_init_date', [$startOfLastMonth, $endOfLastMonth])->count();
        

        $userId = auth()->id();

        $infrastructureAudits = InfrastructureAudit::where('submitted_by', $userId)->count();
        $telephonic_audits   = TelephonicAudit::where('submitted_by', $userId)->count();
        $medical_audits      = MedicalAudit::where('submitted_by', $userId)->count();
        $beneficiary_audits      = BeneficiaryAudit::where('submitted_by', $userId)->count();
        $live_audits      = LiveAudit::where('submitted_by', $userId)->count();

        return view('dmo.dashboard', [
            'total_beneficiaries'  => (int) ($total_beneficiaries ?? 0),

            'infrastructureAudits' => (int) ($infrastructureAudits ?? 0),

            'telephonic_audits'     => (int) ($telephonic_audits ?? 0),
            'medical_audits'        => (int) ($medical_audits ?? 0),
            'beneficiary_audits'        => (int) ($beneficiary_audits ?? 0),
            'live_audits'        => (int) ($live_audits ?? 0),
        ]);
    }
}