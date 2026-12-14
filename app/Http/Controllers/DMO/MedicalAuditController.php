<?php

namespace App\Http\Controllers\DMO;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PmjayTreatment;
use App\Models\Audits\MedicalAudit;
use App\Models\Audits\MedicalAuditAttachment;
use Illuminate\Support\Facades\DB;
class MedicalAuditController extends Controller
{
    public function viewAudits(Request $request) {
        $query = MedicalAudit::with('pmjay_treatment', 'pmjay_treatment.hospital')->where('submitted_by', auth()->user()->id);
        \App\Services\DmoAuditFilter::apply($query, 'medical', $request);
        $audits = $query->latest()->paginate(600)->withQueryString(); 
        return view('dmo.audits.medical.view_all_audits', compact('audits'));
    }

    public function medicalAuditForm(Request $request, $id)
    {
        $audit = PmjayTreatment::with([
                'hospital',
                'audit',
                'telephonicAudit.audit_conclusion'
            ])->findOrFail($id); 

        // Already audited? Show it as Completed, with the saved answers (read-only).
        $done = MedicalAudit::with(['submittedBy:id,name', 'attachments' => fn ($q) => $q->orderBy('sort_order')])
            ->where('audit_id', $audit->id)
            ->latest()
            ->first();

        return view('dmo.audits.medical.form', compact('audit', 'done'));
    }

    public function storeMedicalAudit(Request $request, $auditId)
    {
        $audit = PmjayTreatment::findOrFail($auditId);

        if (MedicalAudit::where('audit_id', $audit->id)->exists()) {
            return redirect()->route('dmo.audits.medical.view', $audit->id)
                ->with('error', 'A Medical Audit has already been submitted for this case.');
        }

        // Device location at submission (required)
        $request->validate(\App\Support\AuditExtras::rules(), \App\Support\AuditExtras::messages());

        $validated = $request->validate([

            'patient_name' => 'required|string|max:255',
            'package_booked' => 'required|string|max:255',
            'treating_doctor' => 'required|string|max:255',
            'doctor_specialization' => 'required|string|max:255',

            'admission_datetime' => 'required|date',
            'discharge_datetime' => 'required|date|after_or_equal:admission_datetime',

            'treatment_type' => 'required|in:Surgical,Medical',
            'diagnosis' => 'required|string|max:500',

            'lama' => 'required|in:Yes,No,NA',
            'lama_remarks' => 'nullable|string|max:500',
            'lama_reason' => 'required_if:lama,Yes|nullable|string|max:500',

            'outdoor_register' => 'required|in:Yes,No,NA',
            'outdoor_register_remarks' => 'nullable|string|max:500',

            'indoor_register' => 'required|in:Yes,No,NA',
            'indoor_register_remarks' => 'nullable|string|max:500',

            // ── Surgical-only checks ──
            'ot_register' => 'required_if:treatment_type,Surgical|nullable|in:Yes,No,NA',
            'ot_register_remarks' => 'nullable|string|max:500',

            'ot_notes_available' => 'required_if:treatment_type,Surgical|nullable|in:Yes,No,NA',
            'ot_notes_available_remarks' => 'nullable|string|max:500',

            'ot_notes_complete' => 'required_if:treatment_type,Surgical|nullable|in:Yes,No,NA',
            'ot_notes_complete_remarks' => 'nullable|string|max:500',

            'ot_notes_align' => 'required_if:treatment_type,Surgical|nullable|in:Yes,No,NA',
            'ot_notes_align_remarks' => 'nullable|string|max:500',

            'pre_anaesthesia' => 'required_if:treatment_type,Surgical|nullable|in:Yes,No,NA',
            'pre_anaesthesia_remarks' => 'nullable|string|max:500',
            // ─────────────────────────

            'lab_register' => 'required|in:Yes,No,NA',
            'lab_register_remarks' => 'nullable|string|max:500',

            'ipd_complete' => 'required|in:Yes,No,NA',
            'ipd_complete_remarks' => 'nullable|string|max:500',

            'ipd_aligns' => 'required|in:Yes,No,NA',
            'ipd_aligns_remarks' => 'nullable|string|max:500',

            'nursing_notes_available' => 'required|in:Yes,No,NA',
            'nursing_notes_available_remarks' => 'nullable|string|max:500',

            'nursing_notes_complete' => 'required|in:Yes,No,NA',
            'nursing_notes_complete_remarks' => 'nullable|string|max:500',

            'doctor_notes_available' => 'required|in:Yes,No,NA',
            'doctor_notes_available_remarks' => 'nullable|string|max:500',

            'doctor_notes_complete' => 'required|in:Yes,No,NA',
            'doctor_notes_complete_remarks' => 'nullable|string|max:500',

            'progress_chart_available' => 'required|in:Yes,No,NA',
            'progress_chart_available_remarks' => 'nullable|string|max:500',

            'progress_chart_complete' => 'required|in:Yes,No,NA',
            'progress_chart_complete_remarks' => 'nullable|string|max:500',

            'treatment_chart_available' => 'required|in:Yes,No,NA',
            'treatment_chart_available_remarks' => 'nullable|string|max:500',

            'treatment_chart_complete' => 'required|in:Yes,No,NA',
            'treatment_chart_complete_remarks' => 'nullable|string|max:500',

            'monitoring_available' => 'required|in:Yes,No,NA',
            'monitoring_available_remarks' => 'nullable|string|max:500',

            'discharge_summary' => 'required|in:Yes,No,NA',
            'discharge_summary_remarks' => 'nullable|string|max:500',

            'overall_remarks' => 'required|string',

            'attachments' => 'required|array|min:1',
            'attachments.*.name' => 'required|string|max:255',
            'attachments.*.file' => 'required|file|mimes:jpeg,jpg,png,pdf|max:10240',
        ]);

        if ($validated['treatment_type'] === 'Medical') {
            foreach (['ot_register', 'ot_notes_available', 'ot_notes_complete', 'ot_notes_align', 'pre_anaesthesia'] as $f) {
                $validated[$f] = null;
                $validated["{$f}_remarks"] = null;
            }
        }

        DB::transaction(function () use ($validated, $request, $auditId) {

            $visit = MedicalAudit::create(array_merge(
                $validated,
                [
                    'audit_id' => $auditId,
                    'submitted_by' => auth()->id(),
                ]
            ));
            $visit->forceFill(\App\Support\AuditExtras::attributes($request))->save();

            foreach ($request->file('attachments', []) as $index => $attachment) {

                $path = $attachment['file']->store(
                    "medical_audits/{$auditId}/attachments",
                    'public'
                );

                MedicalAuditAttachment::create([
                    'medical_audit_id' => $visit->id,
                    'name' => $validated['attachments'][$index]['name'],
                    'file_path' => $path,
                    'sort_order' => $index + 1,
                ]);
            }
        });


        \App\Models\AuditDraft::forget('medical', $auditId);

        return redirect()
            ->route('dmo.audits.medical.all')
            ->with('success', 'Medical Audit submitted successfully.');
    }

    /**
     * Show details of a submitted Medical Audit.
     * Note: $id here is the MedicalAudit id (not the PmjayTreatment id used by the form).
     */
    public function showMedicalAudit($id)
    {
        $audit = MedicalAudit::with([
                'pmjay_treatment',
                'pmjay_treatment.hospital',
                'attachments' => fn ($q) => $q->orderBy('sort_order'),
            ])
            ->where('submitted_by', auth()->id()) // DMO can only view their own submissions
            ->findOrFail($id);

        return view('dmo.audits.medical.show', compact('audit'));
    }
}
