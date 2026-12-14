<?php

namespace App\Http\Controllers\DMO;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\PmjayTreatment;
use App\Models\AuditConclusion;
use App\Models\Audits\TelephonicAudit;
use App\Models\Audits\FieldVisit;
use App\Models\Audits\FieldVisitAttachment;
use Illuminate\Support\Facades\DB;
use App\Models\PmjayAudit;

class AuditController extends Controller
{

    public function viewAllAudits(Request $request)
    {
        $query = PmjayTreatment::with('hospital.district')
            ->select('pmjay_treatments.*')
            // Which audits are already done for each case (shown in blue in the Actions column)
            ->addSelect([
                'telephonic_done' => \App\Models\Audits\TelephonicAudit::selectRaw('1')
                    ->whereColumn('pmjay_treatment_id', 'pmjay_treatments.id')->limit(1),
                'medical_done'    => \App\Models\Audits\MedicalAudit::selectRaw('1')
                    ->whereColumn('audit_id', 'pmjay_treatments.id')->limit(1),
                'home_done'       => \App\Models\Audits\BeneficiaryAudit::selectRaw('1')
                    ->whereColumn('audit_id', 'pmjay_treatments.id')->limit(1),
            ]);

        if ($request->filled('registration_id')) {
            $query->where('registration_id', 'like', '%' . $request->registration_id . '%');
        }

        if ($request->filled('member_id')) {
            $query->where('ben_mobile_no', 'like', '%' . $request->member_id . '%');
        }

        if ($request->filled('hospital_id')) {
            $query->where('hospital_id', $request->hospital_id);
        }

        if ($request->filled('patient_district_id')) {
            $query->where('patient_district_id', $request->patient_district_id);
        }

        // Filter by hospital's district via relationship
        if ($request->filled('district_id')) {
            $query->whereHas('hospital', function ($q) use ($request) {
                $q->where('district_id', $request->district_id);
            });
        }

        if ($request->filled('preauth_date_from')) {
            $query->whereDate('preauth_init_date', '>=', $request->preauth_date_from);
        }

        if ($request->filled('preauth_date_to')) {
            $query->whereDate('preauth_init_date', '<=', $request->preauth_date_to);
        }

        // Sorting by Approved Amount (or defaulting to latest)
        $sortAmount = $request->get('sort_amount');
        if (in_array($sortAmount, ['asc', 'desc'])) {
            $query->orderBy('amount_preauth_approved', $sortAmount);
        } else {
            $query->latest();
        }

        $audits = $query->paginate(300)->withQueryString();

        $hospitals = \App\Models\Hospital::orderBy('name')->get();
        $districts = \App\Models\District::orderBy('name')->get();

        return view('dmo.audits.view_all_audits', compact('audits', 'hospitals', 'districts'));
    }

    public function viewAudit($id) { 
        $audit = PmjayTreatment::with('hospital', 'patientDistrict')->where('id', $id)->firstOrFail(); 
        return view('dmo.audits.view_audit', compact('audit'));
    }

    public function telephonicAudits(Request $request)
    {
        $query = PmjayTreatment::with('hospital');
        $audits = $query->latest()->paginate(1000);
        return view('dmo.audits.telephonic.telephonic', compact('audits'));
    }

    public function telephonicAuditForm(Request $request, $id)
    {
        $conclusions = AuditConclusion::where('active',1)->get();
        $audit = PmjayAudit::with('treatment', 'district', 'treatment.hospital', 'telephonicAudit', 'telephonicAudit.audit_conclusion')
                ->where('assigned_to', auth()->id())
                ->where('audit_type', 'telephonic')->where('id', $id)->firstOrFail(); 
        return view('dmo.audits.telephonic.view', compact('audit', 'conclusions'));
    }

    public function storeTelephonicObservation(Request $request, $auditId)
    {
        

        $request->validate([
            'observation' => 'required|string',
            'audit_conclusion_id' => 'required|exists:audit_conclusions,id'
        ]);

        $audit = PmjayAudit::findOrFail($auditId);

        if ($audit->assigned_to != auth()->id()) {
            abort(403);
        }

        if (TelephonicAudit::where('pmjay_audit_id', $auditId)->exists()) {
            return back()->with('error','Observation already submitted.');
        }

        TelephonicAudit::create([
            'pmjay_audit_id' => $audit->id,
            'observation' => $request->observation,
            'audit_conclusion_id' => $request->audit_conclusion_id,
            'submitted_by' => auth()->user()->id
        ]);

        $audit->status = 'completed';
        $audit->save();
        

        return redirect()->route('dmo.audits.telephonic.all')
                ->with('success','Observation saved successfully');
    }

    public function fieldAudits(Request $request)
    {
        $status = $request->status;
        $query = PmjayAudit::with('treatment', 'treatment.hospital')
                ->where('assigned_to', auth()->id())
                ->where('audit_type', 'field');

        if ($status) {
            $query->where('status', $status);
        }

        $audits = $query->latest()->paginate(1000); 

        return view('dmo.audits.field.field', compact('audits', 'status'));
    }

    public function fieldAuditForm(Request $request, $id)
    {
        $audit = PmjayAudit::with('treatment', 'district', 'treatment.hospital', 'fieldVisit', 'fieldVisit.attachments')
                ->where('assigned_to', auth()->id())
                ->where('audit_type', 'field')->where('id', $id)->firstOrFail(); 
        return view('dmo.audits.field.view', compact('audit'));
    }

    public function storeFieldVisit(Request $request, $auditId)
    {
        $audit = \App\Models\PmjayAudit::findOrFail($auditId);

        $validated = $request->validate([

            'patient_name' => 'nullable|string|max:255',
            'package_booked' => 'nullable|string|max:255',
            'treating_doctor' => 'nullable|string|max:255',
            'doctor_specialization' => 'nullable|string|max:255',

            'admission_datetime' => 'nullable|date',
            'discharge_datetime' => 'nullable|date',

            'treatment_type' => 'nullable|in:Surgical,Medical',
            'diagnosis' => 'nullable|string|max:500',

            'lama' => 'nullable|in:Yes,No,NA',
            'lama_remarks' => 'nullable|string|max:500',

            'outdoor_register' => 'nullable|in:Yes,No,NA',
            'outdoor_register_remarks' => 'nullable|string|max:500',

            'indoor_register' => 'nullable|in:Yes,No,NA',
            'indoor_register_remarks' => 'nullable|string|max:500',

            'ot_register' => 'nullable|in:Yes,No,NA',
            'ot_register_remarks' => 'nullable|string|max:500',

            'lab_register' => 'nullable|in:Yes,No,NA',
            'lab_register_remarks' => 'nullable|string|max:500',

            'ipd_complete' => 'nullable|in:Yes,No,NA',
            'ipd_complete_remarks' => 'nullable|string|max:500',

            'ipd_aligns' => 'nullable|in:Yes,No,NA',
            'ipd_aligns_remarks' => 'nullable|string|max:500',

            'ot_notes_available' => 'nullable|in:Yes,No,NA',
            'ot_notes_available_remarks' => 'nullable|string|max:500',

            'ot_notes_complete' => 'nullable|in:Yes,No,NA',
            'ot_notes_complete_remarks' => 'nullable|string|max:500',

            'ot_notes_align' => 'nullable|in:Yes,No,NA',
            'ot_notes_align_remarks' => 'nullable|string|max:500',

            'pre_anaesthesia' => 'nullable|in:Yes,No,NA',
            'pre_anaesthesia_remarks' => 'nullable|string|max:500',

            'nursing_notes_available' => 'nullable|in:Yes,No,NA',
            'nursing_notes_available_remarks' => 'nullable|string|max:500',

            'nursing_notes_complete' => 'nullable|in:Yes,No,NA',
            'nursing_notes_complete_remarks' => 'nullable|string|max:500',

            'doctor_notes_available' => 'nullable|in:Yes,No,NA',
            'doctor_notes_available_remarks' => 'nullable|string|max:500',

            'doctor_notes_complete' => 'nullable|in:Yes,No,NA',
            'doctor_notes_complete_remarks' => 'nullable|string|max:500',

            'progress_chart_available' => 'nullable|in:Yes,No,NA',
            'progress_chart_available_remarks' => 'nullable|string|max:500',

            'progress_chart_complete' => 'nullable|in:Yes,No,NA',
            'progress_chart_complete_remarks' => 'nullable|string|max:500',

            'treatment_chart_available' => 'nullable|in:Yes,No,NA',
            'treatment_chart_available_remarks' => 'nullable|string|max:500',

            'treatment_chart_complete' => 'nullable|in:Yes,No,NA',
            'treatment_chart_complete_remarks' => 'nullable|string|max:500',

            'monitoring_available' => 'nullable|in:Yes,No,NA',
            'monitoring_available_remarks' => 'nullable|string|max:500',

            'discharge_summary' => 'nullable|in:Yes,No,NA',
            'discharge_summary_remarks' => 'nullable|string|max:500',

            'overall_remarks' => 'nullable|string',

            'photo_latitude' => 'required|numeric',
            'photo_longitude' => 'required|numeric',
            'photo_address' => 'nullable|string|max:1000',

            'visit_photo' => 'required|image|max:10240',

            'attachments' => 'required|array|min:1',
            'attachments.*.name' => 'required|string|max:255',
            'attachments.*.file' => 'required|file|mimes:jpeg,jpg,png,pdf|max:10240',

        ]);

        DB::transaction(function () use ($request, $validated, $auditId) {

            $photoPath = $request->file('visit_photo')
                ->store('field_visits/'.$auditId.'/photos', 'public');

            $visit = FieldVisit::create(array_merge(
                $validated,
                [
                    'audit_id' => $auditId,
                    'photo_path' => $photoPath,
                    'photo_taken_at' => now(),
                    'submitted_by' => auth()->user()->id
                ]
            ));

            foreach ($request->file('attachments', []) as $idx => $item) {

                $filePath = $item['file']
                    ->store('field_visits/'.$auditId.'/attachments', 'public');

                FieldVisitAttachment::create([
                    'field_visit_id' => $visit->id,
                    'name' => $validated['attachments'][$idx]['name'],
                    'file_path' => $filePath,
                ]);
            }
        });

        $audit->status = 'completed';
        $audit->save();

        return redirect()
            ->route('dmo.audits.field.all')
            ->with('success','Field visit report submitted successfully.');
    }
}