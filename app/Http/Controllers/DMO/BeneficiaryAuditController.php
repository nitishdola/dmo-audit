<?php

namespace App\Http\Controllers\DMO;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use App\Models\PmjayTreatment;

use App\Models\Audits\BeneficiaryAudit;
use App\Models\Audits\BeneficiaryAuditMember;
class BeneficiaryAuditController extends Controller
{

    public function beneficiaryyAuditForm(Request $request, $id)
    {
        $hospitals   = \App\Models\Hospital::orderBy('name')->get();
        $districts   = \App\Models\District::orderBy('name')->get();
        $audit = PmjayTreatment::with([
                'hospital',
                'audit',
                'telephonicAudit.audit_conclusion'
            ])->findOrFail($id);  
        return view('dmo.audits.beneficiary_audit.form', compact('audit', 'hospitals', 'districts'));
    }

    public function storeBeneficiaryAudit(Request $request, $auditId)
    {
        $audit = PmjayTreatment::findOrFail($auditId);

        // Device location at submission (required)
        $request->validate(\App\Support\AuditExtras::rules(), \App\Support\AuditExtras::messages());

        $validated = $request->validate([

            'pmjay_family_id' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'guardian_name' => 'required|string|max:255',
            'address' => 'required|string|max:1000',
            'district_id' => 'required|exists:districts,id',
            'state' => 'required|string|max:255',
            'pin_code' => 'required|digits:6',
            'contact_no' => 'required|digits:10',

            'members' => 'nullable|array',
            'members.*.name' => 'nullable|string|max:255',
            'members.*.pmjay_id_number' => 'nullable|string|max:255',
            'members.*.gender' => 'nullable|in:Male,Female,Other',
            'members.*.age' => 'nullable|integer|min:0|max:120',
            'members.*.relationship' => 'nullable|string|max:255',

            'ecard_made_at' => 'required|string|max:255',
            'ecard_charged' => 'required|in:Yes,No',
            'ecard_charge_amount' => 'required_if:ecard_charged,Yes|nullable|numeric|min:0',

            'availed_services' => 'required|in:Yes,No',
            'hospital_id' => 'required_if:availed_services,Yes|nullable|exists:hospitals,id',
            'symptoms' => 'required_if:availed_services,Yes|nullable|string|max:1000',
            'admission_date' => 'required_if:availed_services,Yes|nullable|date',
            'discharge_date' => 'required_if:availed_services,Yes|nullable|date|after_or_equal:admission_date',
            'days_hospitalized' => 'required_if:availed_services,Yes|nullable|integer|min:1',
            'free_food' => 'required_if:availed_services,Yes|nullable|in:Yes,No',
            'treatment_given' => 'required_if:availed_services,Yes|nullable|string|max:1000',
            'surgery_scar' => 'required_if:availed_services,Yes|nullable|in:Yes,No,NA',
            'surgery_scar_remarks' => 'nullable|string|max:500',

            'photo_match' => 'required|in:Yes,No,NA',

            // Optional supporting documents
            'gps_photo' => 'nullable|image|max:10240',
            'gps_photo_latitude' => 'nullable|numeric|between:-90,90',
            'gps_photo_longitude' => 'nullable|numeric|between:-180,180',
            'signed_audit_form' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:10240',

            'other_remarks' => 'nullable|string|max:1000',
            'recommendation' => 'required|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $validated, $auditId) {

            $attributes = Arr::except($validated, ['members', 'gps_photo', 'signed_audit_form']);

            if ($request->hasFile('gps_photo')) {
                $attributes['gps_photo_path'] = $request->file('gps_photo')
                    ->store('beneficiary_audits/'.$auditId.'/gps_photo', 'public');
            }

            if ($request->hasFile('signed_audit_form')) {
                $attributes['signed_audit_form_path'] = $request->file('signed_audit_form')
                    ->store('beneficiary_audits/'.$auditId.'/signed_form', 'public');
            }

            $beneficiaryAudit = BeneficiaryAudit::create(array_merge(
                $attributes,
                [
                    'audit_id' => $auditId,
                    'submitted_by' => auth()->id(),
                ]
            ));
            $beneficiaryAudit->forceFill(\App\Support\AuditExtras::attributes($request))->save();

            foreach ($validated['members'] ?? [] as $index => $member) {
                // Skip fully-empty rows (JS shouldn't send them, but guard anyway)
                if (empty(array_filter($member))) continue;

                BeneficiaryAuditMember::create(array_merge($member, [
                    'beneficiary_audit_id' => $beneficiaryAudit->id,
                    'sort_order' => $index + 1,
                ]));
            }
        });

        \App\Models\AuditDraft::forget('home', $auditId);

        return redirect()
            ->route('dmo.audits.beneficiary_audit.all')
            ->with('success', 'Beneficiary Audit submitted successfully.');
    }

    public function viewAudits(Request $request) {
        $query = BeneficiaryAudit::with('pmjay_treatment', 'pmjay_treatment.hospital')->where('submitted_by', auth()->user()->id);
        \App\Services\DmoAuditFilter::apply($query, 'home', $request);
        $audits = $query->latest()->paginate(600)->withQueryString();
        return view('dmo.audits.beneficiary_audit.view_all', compact('audits'));
    }

    /**
     * Show details of a submitted Beneficiary Audit (Home Visit).
     * Note: $id is the BeneficiaryAudit id (not the PmjayTreatment id used by the form).
     */
    public function showBeneficiaryAudit($id)
    {
        $audit = BeneficiaryAudit::with([
                'pmjay_treatment',
                'pmjay_treatment.hospital',
                'district',
                'hospital',
                'members' => fn ($q) => $q->orderBy('sort_order'),
            ])
            ->where('submitted_by', auth()->id()) // DMO can only view their own submissions
            ->findOrFail($id);

        return view('dmo.audits.beneficiary_audit.show', compact('audit'));
    }
}
