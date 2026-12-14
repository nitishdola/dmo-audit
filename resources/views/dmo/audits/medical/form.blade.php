@extends('dmo.layout.layout')

@section('main_title')

<div class="flex items-center gap-2 text-sm text-slate-400 mb-5">
    <a href="{{ route('dmo.audits.all') }}" class="hover:text-emerald-600 transition-colors">
        <i class="fas fa-arrow-left mr-1 text-xs"></i> Back to audits
    </a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-600 font-medium">Medical Audit</span>
</div>

<div class="mb-7">
    <h2 class="text-xl md:text-3xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
        <i class="fas fa-hospital-user text-emerald-600"></i>
        Medical Audit
    </h2>
    <p class="text-sm text-slate-500 mt-1">
        Medical Audit · PMJAY Assam audit
    </p>
</div>

@endsection

@section('pageCss')
<style>
    /* ── Toast notifications ── */
    #toast-container {
        position: fixed;
        top: 1.25rem;
        right: 1.25rem;
        z-index: 9999;
        display: flex;
        flex-direction: column;
        gap: .625rem;
        pointer-events: none;
        max-width: min(420px, calc(100vw - 2.5rem));
    }
    .toast {
        pointer-events: auto;
        display: flex;
        align-items: flex-start;
        gap: .75rem;
        padding: .875rem 1rem;
        border-radius: .875rem;
        border: 1.5px solid transparent;
        box-shadow: 0 8px 24px rgba(0,0,0,.14), 0 2px 6px rgba(0,0,0,.08);
        font-size: .8125rem;
        font-weight: 500;
        line-height: 1.45;
        backdrop-filter: blur(6px);
        transform: translateX(120%);
        opacity: 0;
        transition: transform .32s cubic-bezier(.22,1,.36,1), opacity .28s ease;
        cursor: default;
        position: relative;
        overflow: hidden;
    }
    .toast.toast-in  { transform: translateX(0); opacity: 1; }
    .toast.toast-out { transform: translateX(120%); opacity: 0; transition: transform .25s ease-in, opacity .22s ease-in; }

    .toast-error   { background: rgba(255,241,242,.97); border-color: #fda4af; color: #9f1239; }
    .toast-success { background: rgba(240,253,244,.97); border-color: #86efac; color: #14532d; }
    .toast-warning { background: rgba(255,251,235,.97); border-color: #fde68a; color: #78350f; }
    .toast-info    { background: rgba(239,246,255,.97); border-color: #93c5fd; color: #1e3a8a; }

    .toast-icon { width: 1.75rem; height: 1.75rem; border-radius: 9999px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: .8rem; margin-top: .05rem; }
    .toast-error   .toast-icon { background: #fee2e2; color: #dc2626; }
    .toast-success .toast-icon { background: #dcfce7; color: #16a34a; }
    .toast-warning .toast-icon { background: #fef3c7; color: #d97706; }
    .toast-info    .toast-icon { background: #dbeafe; color: #2563eb; }

    .toast-body  { flex: 1; min-width: 0; }
    .toast-title { font-weight: 700; font-size: .8125rem; margin-bottom: .15rem; }
    .toast-msg ul { margin: .25rem 0 0 .1rem; padding-left: 1rem; list-style: disc; display: flex; flex-direction: column; gap: .2rem; }

    .toast-close { flex-shrink: 0; background: none; border: none; cursor: pointer; opacity: .45; font-size: .75rem; padding: .1rem .2rem; margin-top: .05rem; transition: opacity .15s; line-height: 1; color: inherit; }
    .toast-close:hover { opacity: .9; }

    .toast-progress { position: absolute; bottom: 0; left: 0; height: 3px; border-radius: 0 0 .875rem .875rem; animation: toast-drain linear forwards; }
    .toast-error   .toast-progress { background: #f43f5e; }
    .toast-success .toast-progress { background: #22c55e; }
    .toast-warning .toast-progress { background: #f59e0b; }
    .toast-info    .toast-progress { background: #3b82f6; }
    @keyframes toast-drain { from { width: 100%; } to { width: 0%; } }

    /* ── Radio pill ── */
    .radio-group { display:inline-flex; border-radius:9999px; overflow:hidden; border:2px solid #e2e8f0; background:#f8fafc; }
    .radio-group input[type="radio"] { display:none; }
    .radio-group label { padding:.5rem 1.1rem; font-size:.8rem; font-weight:500; color:#64748b; cursor:pointer; transition:background .18s,color .18s; user-select:none; white-space:nowrap; }
    .radio-group label:first-of-type { border-right:1px solid #e2e8f0; }
    .radio-group input[value="Yes"]:checked + label { background:#059669; color:#fff; }
    .radio-group input[value="No"]:checked  + label { background:#e11d48; color:#fff; }
    .radio-group input[value="NA"]:checked  + label { background:#64748b; color:#fff; }

    /* ── Surgical rows hidden by default until Surgical is selected ── */
    .surgical-row { display:none; }

    /* ── Treatment type segmented toggle (label wraps input) ── */
    .tt-group { display:inline-flex; border-radius:9999px; overflow:hidden; border:2px solid #e2e8f0; background:#f8fafc; }
    .tt-group label { display:inline-flex; align-items:center; gap:.4rem; padding:.55rem 1.3rem; font-size:.8rem; font-weight:500; color:#64748b; cursor:pointer; transition:background .18s,color .18s; user-select:none; white-space:nowrap; border-right:1px solid #e2e8f0; }
    .tt-group label:last-child { border-right:none; }
    .tt-group input[type="radio"] { position:absolute; opacity:0; pointer-events:none; width:0; height:0; }
    .tt-group label.tt-active-surgical { background:#7c3aed; color:#fff; border-color:#7c3aed; }
    .tt-group label.tt-active-medical  { background:#0369a1; color:#fff; border-color:#0369a1; }

    /* ── Obs cards ── */
    .obs-card { background:#fff; border:1px solid #e2e8f0; border-radius:1rem; padding:1rem 1.125rem; display:flex; flex-direction:column; gap:.75rem; }
    .obs-card + .obs-card { margin-top:.625rem; }
    .obs-label { font-size:.875rem; font-weight:600; color:#334155; line-height:1.4; }
    .obs-sub   { font-size:.75rem; color:#64748b; margin-top:.125rem; line-height:1.5; }
    .obs-row   { display:flex; align-items:flex-start; gap:.75rem; flex-wrap:wrap; }

    /* ── Inputs ── */
    .field-input { width:100%; padding:.65rem .875rem; border:2px solid #e2e8f0; border-radius:.75rem; background:#f8fafc; font-size:.9rem; color:#1e293b; transition:border-color .15s,background .15s; outline:none; }
    .field-input:focus { border-color:#34d399; background:#fff; }
    textarea.field-input { resize:vertical; min-height:80px; }

    /* ── Section badge ── */
    .section-badge { display:flex; align-items:center; gap:.5rem; font-size:.7rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:#94a3b8; margin:1.5rem 0 .625rem; }
    .section-badge::before,.section-badge::after { content:''; flex:1; height:1px; background:#e2e8f0; }

    /* ── Attachment rows ── */
    .attach-row { display:grid; grid-template-columns:1fr auto; gap:.625rem; align-items:start; background:#f8fafc; border:1px solid #e2e8f0; border-radius:.875rem; padding:.75rem .875rem; transition:border-color .15s; }
    .attach-row:focus-within { border-color:#34d399; background:#fff; }
    .attach-row + .attach-row { margin-top:.5rem; }
    .attach-inner { display:flex; flex-direction:column; gap:.5rem; }
    .drop-zone { border:2px dashed #cbd5e1; border-radius:.75rem; padding:1rem; text-align:center; cursor:pointer; transition:border-color .18s,background .18s; position:relative; overflow:hidden; }
    .drop-zone.drag-over { border-color:#34d399; background:#f0fdf4; }
    .drop-zone input[type="file"] { position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%; }
    .file-chip { display:inline-flex; align-items:center; gap:.4rem; background:#e0f2fe; color:#0369a1; font-size:.75rem; font-weight:600; padding:.3rem .7rem; border-radius:9999px; max-width:100%; overflow:hidden; }
    .file-chip.is-pdf { background:#fef3c7; color:#92400e; }
    .file-chip.is-img { background:#d1fae5; color:#065f46; }
    .file-chip span   { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:160px; }
    .btn-remove-attach { width:2rem; height:2rem; border-radius:9999px; display:flex; align-items:center; justify-content:center; background:#fee2e2; color:#991b1b; border:none; cursor:pointer; flex-shrink:0; margin-top:.25rem; transition:background .15s; }
    .btn-remove-attach:hover { background:#fecaca; }
    #btn-add-attach { display:inline-flex; align-items:center; gap:.5rem; padding:.6rem 1.2rem; border-radius:9999px; font-size:.8rem; font-weight:600; cursor:pointer; border:2px dashed #94a3b8; background:transparent; color:#64748b; transition:all .18s; margin-top:.5rem; }
    #btn-add-attach:hover { border-color:#059669; color:#059669; background:#f0fdf4; }

    /* ── Surgical-only notice ── */
    .surgical-notice { display:none; font-size:.7rem; color:#7c3aed; background:#ede9fe; border:1px solid #c4b5fd; border-radius:.5rem; padding:.3rem .65rem; margin-top:.25rem; }

    /* ══ READ-ONLY STYLES ══ */
    .completed-banner { display:flex; align-items:center; gap:.75rem; background:linear-gradient(135deg,#ecfdf5,#d1fae5); border:1.5px solid #6ee7b7; border-radius:1rem; padding:1rem 1.25rem; margin-bottom:1.5rem; }
    .completed-banner .icon-wrap { width:2.5rem; height:2.5rem; border-radius:9999px; background:#059669; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
    .ro-cell { background:#f8fafc; border:1px solid #e2e8f0; border-radius:.75rem; padding:.625rem .875rem; }
    .ro-label { font-size:.7rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#94a3b8; display:block; margin-bottom:.25rem; }
    .ro-value { font-size:.875rem; font-weight:600; color:#1e293b; }
    .ro-value.empty { color:#cbd5e1; font-style:italic; font-weight:400; }
    .yn-badge { display:inline-flex; align-items:center; gap:.35rem; font-size:.78rem; font-weight:700; padding:.28rem .8rem; border-radius:9999px; white-space:nowrap; }
    .yn-yes { background:#d1fae5; color:#065f46; }
    .yn-no  { background:#fee2e2; color:#991b1b; }
    .yn-na  { background:#f1f5f9; color:#94a3b8; }
    .ro-obs-card { background:#fff; border:1px solid #e2e8f0; border-radius:1rem; padding:.875rem 1.125rem; display:flex; flex-direction:column; gap:.5rem; }
    .ro-obs-card + .ro-obs-card { margin-top:.5rem; }
    .ro-obs-row { display:flex; align-items:flex-start; justify-content:space-between; gap:.75rem; flex-wrap:wrap; }
    .ro-photo { border-radius:.875rem; overflow:hidden; border:2px solid #34d399; max-width:480px; position:relative; }
    .ro-photo img { width:100%; display:block; }
    .ro-map { width:100%; max-width:480px; height:160px; border-radius:.875rem; object-fit:cover; border:2px solid #e2e8f0; display:block; }
    .ro-attach-item { display:flex; align-items:center; gap:.75rem; background:#f8fafc; border:1px solid #e2e8f0; border-radius:.875rem; padding:.75rem 1rem; }
    .ro-attach-item + .ro-attach-item { margin-top:.5rem; }
    .ro-attach-icon { width:2.25rem; height:2.25rem; border-radius:.625rem; display:flex; align-items:center; justify-content:center; flex-shrink:0; font-size:.9rem; }
    .ro-attach-icon.pdf { background:#fef3c7; color:#92400e; }
    .ro-attach-icon.img { background:#d1fae5; color:#065f46; }
    .ro-attach-meta { flex:1; min-width:0; }
    .ro-attach-name { font-size:.875rem; font-weight:600; color:#334155; }
    .ro-attach-link { display:inline-flex; align-items:center; gap:.3rem; font-size:.75rem; font-weight:600; color:#0369a1; background:#e0f2fe; padding:.3rem .75rem; border-radius:9999px; text-decoration:none; transition:background .15s; flex-shrink:0; }
    .ro-attach-link:hover { background:#bae6fd; }
    .ro-attach-link.pdf-link { color:#92400e; background:#fef3c7; }
    .ro-attach-link.pdf-link:hover { background:#fde68a; }
    .gps-chip { display:inline-flex; align-items:center; gap:.4rem; background:#dcfce7; color:#166534; font-size:.75rem; font-weight:600; padding:.35rem .85rem; border-radius:9999px; }
    .submitted-strip { display:flex; align-items:center; gap:.5rem; font-size:.75rem; color:#64748b; background:#f8fafc; border:1px solid #e2e8f0; border-radius:.75rem; padding:.5rem .875rem; flex-wrap:wrap; }
</style>
@endsection

@section('main_content')

@php
    $isCompleted = $audit->status === 'completed_1';   // legacy field-visit branch (unused)
    $done = $done ?? null;                              // saved MedicalAudit for this case, if any
    // Value for a form field: what was just typed (after a validation error), else what is saved
    $v = function (string $name) use ($done) {
        $saved = $done?->{$name};
        if ($saved instanceof \DateTimeInterface) $saved = $saved->format('Y-m-d\TH:i');
        return old($name, $saved);
    };
@endphp

{{-- ════════════ CASE DETAILS (always visible) ════════════ --}}
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
    <div class="bg-gradient-to-r from-slate-50 to-white px-4 md:px-6 py-3.5 border-b border-slate-200 flex items-center gap-2">
        <div class="h-8 w-8 rounded-full bg-emerald-100 flex items-center justify-center shrink-0">
            <i class="fas fa-info-circle text-emerald-600 text-sm"></i>
        </div>
        <h3 class="font-medium text-slate-700 text-sm md:text-base">Case information · pre‑authorisation summary</h3>
        @if($isCompleted || $done)
        <span class="ml-auto inline-flex items-center gap-1.5 bg-emerald-100 text-emerald-700 text-xs px-3 py-1 rounded-full font-bold">
            <i class="fas fa-check-circle"></i> Completed
        </span>
        @else
        <span class="ml-auto inline-flex items-center gap-1.5 bg-amber-100 text-amber-700 text-xs px-3 py-1 rounded-full font-bold">
            <i class="fas fa-clock"></i> Pending
        </span>
        @endif
    </div>
    <div class="p-4 md:p-6 grid grid-cols-2 lg:grid-cols-3 gap-3 text-sm">
        <div class="bg-slate-50/70 p-3 rounded-xl border border-slate-100">
            <span class="text-slate-400 text-xs block mb-0.5">Registration ID</span>
            <span class="font-semibold text-slate-800 break-all">{{ $audit->registration_id }}</span>
        </div>
        <div class="bg-slate-50/70 p-3 rounded-xl border border-slate-100">
            <span class="text-slate-400 text-xs block mb-0.5">Case ID</span>
            <span class="font-semibold text-slate-800 break-all">{{ $audit->case_id }}</span>
        </div>
        <div class="bg-slate-50/70 p-3 rounded-xl border border-slate-100 col-span-2 md:col-span-1">
            <span class="text-slate-400 text-xs block mb-0.5">Patient name</span>
            <span class="font-semibold text-slate-800">{{ $audit->patient_name }}</span>
        </div>
        <div class="bg-slate-50/70 p-3 rounded-xl border border-slate-100">
            <span class="text-slate-400 text-xs block mb-0.5">Mobile number</span>
            <span class="font-semibold text-slate-800">{{ $audit->ben_mobile_no }}</span>
        </div>
        <div class="bg-slate-50/70 p-3 rounded-xl border border-slate-100">
            <span class="text-slate-400 text-xs block mb-0.5">Hospital</span>
            <span class="font-semibold text-slate-800">{{ $audit->hospital->name }}</span>
        </div>
        <div class="bg-slate-50/70 p-3 rounded-xl border border-slate-100">
            <span class="text-slate-400 text-xs block mb-0.5">District</span>
            <span class="font-semibold text-slate-800">{{ $audit->patientDistrict->name }}</span>
        </div>
        <div class="bg-slate-50/70 p-3 rounded-xl border border-slate-100 col-span-2 lg:col-span-2">
            <span class="text-slate-400 text-xs block mb-0.5">Procedure</span>
            <span class="font-semibold text-slate-800">{{ $audit->procedure_details }}</span>
        </div>
        <div class="bg-emerald-50 p-3 rounded-xl border border-emerald-100 col-span-2 md:col-span-1">
            <span class="text-emerald-500 text-xs block mb-0.5">Preauth amount</span>
            <span class="font-bold text-emerald-700 text-base">₹ {{ $audit->amount_preauth_approved }}</span>
        </div>
    </div>
</div>


{{-- ══════════════════════════════════════════
     BRANCH A — COMPLETED: read-only view
     ══════════════════════════════════════════ --}}
@if($isCompleted)
@php $fv = $audit->fieldVisit; @endphp

<div class="completed-banner">
    <div class="icon-wrap"><i class="fas fa-check text-white text-sm"></i></div>
    <div>
        <p class="font-semibold text-emerald-800 text-sm">Medical Audit completed</p>
        <p class="text-emerald-700 text-xs mt-0.5">
            Submitted {{ $fv?->created_at?->format('d M Y, h:i A') ?? '—' }}
            @if($fv?->submittedBy) &nbsp;·&nbsp; by {{ $fv->submittedBy->name }} @endif
        </p>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-4 md:p-8">
    <h3 class="text-base md:text-lg font-semibold text-slate-800 flex items-center gap-2 mb-5">
        <div class="h-8 w-8 rounded-full bg-emerald-100 flex items-center justify-center shrink-0">
            <i class="fas fa-clipboard-check text-emerald-600 text-sm"></i>
        </div>
        Medical Audit observations
    </h3>

    {{-- Patient & Case Details --}}
    <div class="section-badge"><span>Patient &amp; Case Details</span></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <div class="ro-cell"><span class="ro-label">Name of Patient</span><span class="ro-value {{ $fv?->patient_name ? '' : 'empty' }}">{{ $fv?->patient_name ?? 'Not recorded' }}</span></div>
        <div class="ro-cell"><span class="ro-label">Package Booked</span><span class="ro-value {{ $fv?->package_booked ? '' : 'empty' }}">{{ $fv?->package_booked ?? 'Not recorded' }}</span></div>
        <div class="ro-cell"><span class="ro-label">Treating Doctor</span><span class="ro-value {{ $fv?->treating_doctor ? '' : 'empty' }}">{{ $fv?->treating_doctor ?? 'Not recorded' }}</span></div>
        <div class="ro-cell"><span class="ro-label">Specialization</span><span class="ro-value {{ $fv?->doctor_specialization ? '' : 'empty' }}">{{ $fv?->doctor_specialization ?? 'Not recorded' }}</span></div>
        <div class="ro-cell"><span class="ro-label">Date &amp; Time of Admission</span><span class="ro-value {{ $fv?->admission_datetime ? '' : 'empty' }}">{{ $fv?->admission_datetime ? \Carbon\Carbon::parse($fv->admission_datetime)->format('d M Y, h:i A') : 'Not recorded' }}</span></div>
        <div class="ro-cell"><span class="ro-label">Date &amp; Time of Discharge</span><span class="ro-value {{ $fv?->discharge_datetime ? '' : 'empty' }}">{{ $fv?->discharge_datetime ? \Carbon\Carbon::parse($fv->discharge_datetime)->format('d M Y, h:i A') : 'Not recorded' }}</span></div>
        <div class="ro-cell"><span class="ro-label">Type of Treatment</span>
            @if($fv?->treatment_type)
                <span class="yn-badge {{ $fv->treatment_type === 'Surgical' ? 'bg-violet-100 text-violet-800' : 'bg-blue-100 text-blue-800' }}" style="font-size:.78rem;">
                    <i class="fas {{ $fv->treatment_type === 'Surgical' ? 'fa-scalpel' : 'fa-pills' }} text-xs"></i>
                    {{ $fv->treatment_type }}
                </span>
            @else
                <span class="ro-value empty">Not recorded</span>
            @endif
        </div>
        <div class="ro-cell sm:col-span-2"><span class="ro-label">Diagnosis</span><span class="ro-value {{ $fv?->diagnosis ? '' : 'empty' }}">{{ $fv?->diagnosis ?? 'Not recorded' }}</span></div>
    </div>

    {{-- Verification Checks --}}
    <div class="section-badge"><span>Verification Checks</span></div>
    @php
        $isSurgical = $fv?->treatment_type === 'Surgical';
        $checks = [
            ['Did the patient leave against medical advice?',                     null,                                                                                                                                           'lama',                         'lama_remarks',                        false],
            ['Entry in Outdoor Register found',                                   null,                                                                                                                                           'outdoor_register',             'outdoor_register_remarks',            false],
            ['Entry in Indoor Register found',                                    null,                                                                                                                                           'indoor_register',              'indoor_register_remarks',             false],
            ['Entry in OT Register found',                                        'Only applicable for surgical cases',                                                                                                           'ot_register',                  'ot_register_remarks',                 true],
            ['Entry in Hospital Lab Register found',                              null,                                                                                                                                           'lab_register',                 'lab_register_remarks',                false],
            ['Completeness of IPD papers',                                        'Should have patient details, presenting complaints, diagnosis, investigations, treatment etc.',                                               'ipd_complete',                 'ipd_complete_remarks',                false],
            ['IPD papers align with and justify the treatment given',             null,                                                                                                                                           'ipd_aligns',                   'ipd_aligns_remarks',                  false],
            ['Availability and completeness of OT notes',                         'Surgical cases only',                                                                                                                          'ot_notes_available',           'ot_notes_available_remarks',          true],
            ['OT notes completeness',                                             'Date & time of surgery, surgeon & anaesthetist name, type of anaesthesia, surgery done, post-op care, complications, surgeon signature',      'ot_notes_complete',            'ot_notes_complete_remarks',           true],
            ['OT notes align with and confirm the conduction of booked surgery',  null,                                                                                                                                           'ot_notes_align',               'ot_notes_align_remarks',              true],
            ['Availability of pre-anaesthesia documents',                         'Assessed by a qualified anaesthesiologist',                                                                                                    'pre_anaesthesia',              'pre_anaesthesia_remarks',             true],
            ['Availability of daily nursing notes',                               null,                                                                                                                                           'nursing_notes_available',      'nursing_notes_available_remarks',     false],
            ['Completeness of daily nursing notes',                               'Should have date, status/progress of patient as recorded by nurse',                                                                           'nursing_notes_complete',       'nursing_notes_complete_remarks',      false],
            ['Availability of daily doctor notes',                                null,                                                                                                                                           'doctor_notes_available',       'doctor_notes_available_remarks',      false],
            ['Completeness of daily doctor notes',                                'Should have date, status/progress of patient and further course of medication/treatment as recorded by doctor',                              'doctor_notes_complete',        'doctor_notes_complete_remarks',       false],
            ['Availability of daily progress chart',                              null,                                                                                                                                           'progress_chart_available',     'progress_chart_available_remarks',    false],
            ['Completeness of daily progress chart',                              'Should have record of vitals with date and time',                                                                                             'progress_chart_complete',      'progress_chart_complete_remarks',     false],
            ['Availability of daily treatment chart',                             null,                                                                                                                                           'treatment_chart_available',    'treatment_chart_available_remarks',   false],
            ['Completeness of daily treatment chart',                             'Should have record of medication with date and time',                                                                                          'treatment_chart_complete',     'treatment_chart_complete_remarks',    false],
            ['Availability of recorded monitoring details',                       'Heart rate, cardiac rhythm, respiratory rate, BP, O₂ saturation, airway security, anaesthesia level',                                        'monitoring_available',         'monitoring_available_remarks',        false],
            ['Completeness of Discharge Summary',                                 null,                                                                                                                                           'discharge_summary',            'discharge_summary_remarks',           false],
        ];
    @endphp

    @foreach($checks as $check)
    @if(!$check[4] || $isSurgical)
    <div class="ro-obs-card {{ $check[4] ? 'border-violet-100 bg-violet-50/30' : '' }}">
        <div class="ro-obs-row">
            <div style="flex:1;">
                <span class="obs-label">{{ $check[0] }}</span>
                @if($check[1])<p class="obs-sub">{{ $check[1] }}</p>@endif
                @if($check[4])<span class="surgical-notice" style="display:inline-flex;"><i class="fas fa-scalpel mr-1"></i> Surgical cases only</span>@endif
            </div>
            @php $val = $fv?->{$check[2]}; @endphp
            @if($val === 'Yes')
                <span class="yn-badge yn-yes"><i class="fas fa-check-circle text-xs"></i> Yes</span>
            @elseif($val === 'No')
                <span class="yn-badge yn-no"><i class="fas fa-times-circle text-xs"></i> No</span>
            @elseif($val === 'NA')
                <span class="yn-badge yn-na"><i class="fas fa-minus text-xs"></i> N/A</span>
            @else
                <span class="yn-badge yn-na"><i class="fas fa-minus text-xs"></i> —</span>
            @endif
        </div>
        @if($fv?->{$check[3]})
        <p class="text-xs text-slate-500 bg-white rounded-lg px-3 py-2 border border-slate-100">
            <i class="fas fa-comment-alt text-slate-300 mr-1"></i>{{ $fv->{$check[3]} }}
        </p>
        @endif
    </div>
    @endif
    @endforeach

    {{-- Overall Justification --}}
    @if($fv?->overall_remarks)
    <div class="section-badge"><span>Overall Justification</span></div>
    <div class="ro-obs-card">
        <span class="obs-label">Do all documents align and justify the need and treatment given?</span>
        <p class="text-sm text-slate-700 whitespace-pre-line bg-slate-50 rounded-lg px-3 py-2 border border-slate-100">{{ $fv->overall_remarks }}</p>
    </div>
    @endif

    {{-- Attachments --}}
    <div class="section-badge"><span>Supporting Attachments</span></div>
    @if($fv?->attachments && $fv->attachments->count())
    <div>
        @foreach($fv->attachments->sortBy('sort_order') as $att)
        @php $isPdf = str_ends_with(strtolower($att->file_path), '.pdf'); $attUrl = Storage::disk('public')->url($att->file_path); @endphp
        <div class="ro-attach-item">
            <div class="ro-attach-icon {{ $isPdf ? 'pdf' : 'img' }}"><i class="fas {{ $isPdf ? 'fa-file-pdf' : 'fa-file-image' }}"></i></div>
            <div class="ro-attach-meta"><div class="ro-attach-name">{{ $att->name }}</div></div>
            <a href="{{ $attUrl }}" target="_blank" class="ro-attach-link {{ $isPdf ? 'pdf-link' : '' }}">
                <i class="fas {{ $isPdf ? 'fa-file-pdf' : 'fa-eye' }}"></i> {{ $isPdf ? 'Open PDF' : 'View' }}
            </a>
        </div>
        @endforeach
    </div>
    @else
    <div class="ro-obs-card"><span class="ro-value empty">No attachments recorded</span></div>
    @endif

    <div class="submitted-strip mt-6">
        <i class="fas fa-shield-alt text-emerald-500"></i>
        <span>Submitted by <strong>{{ $fv?->submittedBy?->name ?? '—' }}</strong> on {{ $fv?->created_at?->format('d M Y, h:i A') ?? '—' }}</span>
        <span class="ml-auto text-slate-400">PMJAY Assam · DMO Field Audit</span>
    </div>
</div>


{{-- ══════════════════════════════════════════
     BRANCH B — PENDING: entry form
     ══════════════════════════════════════════ --}}
@else

<div class="bg-white rounded-2xl border border-slate-200 shadow-md p-4 md:p-8">
    <h3 class="text-base md:text-lg font-semibold text-slate-800 flex items-center gap-2 mb-5">
        <div class="h-8 w-8 rounded-full bg-emerald-100 flex items-center justify-center shrink-0">
            <i class="fas fa-clipboard-check text-emerald-600 text-sm"></i>
        </div>
        Medical Audit observations
    </h3>

    @if($done)
    <div class="mb-5 flex flex-wrap items-center gap-3 p-4 rounded-xl border border-emerald-200 bg-emerald-50">
        <div class="h-9 w-9 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0"><i class="fas fa-check"></i></div>
        <div class="text-sm">
            <p class="font-semibold text-emerald-800">Medical Audit completed</p>
            <p class="text-emerald-700 text-xs mt-0.5">
                Submitted by {{ $done->submittedBy?->name ?? '—' }} on {{ $done->created_at?->format('d M Y, h:i A') }}. The answers below are read-only.
            </p>
        </div>
        @if($done->submitted_by === auth()->id())
            <a href="{{ route('dmo.audits.medical.show', $done->id) }}" class="ml-auto text-xs font-semibold text-emerald-700 hover:underline">View full audit →</a>
        @endif
    </div>
    @endif

    @if(session('error'))
    <div class="mb-5 p-3 rounded-xl border border-rose-200 bg-rose-50 text-sm text-rose-700"><i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}</div>
    @endif

    <form id="medicalAuditForm" method="POST" action="{{ route('dmo.audits.medical.store', $audit->id) }}" enctype="multipart/form-data">
        @csrf
        <fieldset @disabled($done) class="contents">

        @if ($errors->any())
        <div class="obs-card" style="border:2px solid #fda4af; background:#fff1f2; margin-bottom:1.25rem;">
            <div class="flex items-start gap-3">
                <div class="h-8 w-8 rounded-full bg-rose-100 flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-rose-600 text-sm"></i>
                </div>
                <div>
                    <span class="obs-label" style="color:#9f1239;">Please fix the following before submitting</span>
                    <ul class="text-xs text-rose-700 mt-1.5" style="list-style:disc; padding-left:1.1rem; display:flex; flex-direction:column; gap:.2rem;">
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        {{-- ── Patient & Case Details ── --}}
        <div class="section-badge"><span>Patient &amp; Case Details</span></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="obs-card">
                <span class="obs-label">Name of Patient</span>
                <input type="text" readonly="true" name="patient_name" value="{{ $audit->patient_name }}" placeholder="Enter patient name" class="field-input">
            </div>
            <div class="obs-card">
                <span class="obs-label">Package Booked</span>
                <input type="text" name="package_booked" value="{{ $v('package_booked') }}" placeholder="Enter package name" class="field-input">
            </div>
            <div class="obs-card">
                <span class="obs-label">Name of Treating Doctor</span>
                <input type="text" name="treating_doctor" value="{{ $v('treating_doctor') }}" placeholder="Enter doctor's name" class="field-input">
            </div>
            <div class="obs-card">
                <span class="obs-label">Specialization of Treating Doctor</span>
                <input type="text" name="doctor_specialization" value="{{ $v('doctor_specialization') }}" placeholder="e.g. Orthopaedics, Cardiology" class="field-input">
            </div>
            <div class="obs-card">
                <span class="obs-label">Date &amp; Time of Hospital Admission <span class="text-slate-400 font-normal text-xs">(as per hospital file)</span></span>
                <input type="datetime-local" name="admission_datetime" value="{{ $v('admission_datetime') }}" class="field-input">
            </div>
            <div class="obs-card">
                <span class="obs-label">Date &amp; Time of Hospital Discharge <span class="text-slate-400 font-normal text-xs">(as per hospital file)</span></span>
                <input type="datetime-local" name="discharge_datetime" value="{{ $v('discharge_datetime') }}" class="field-input">
            </div>
        </div>

        {{-- Treatment type + diagnosis --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
            <div class="obs-card">
                <span class="obs-label">Type of Treatment <span class="text-rose-500">*</span></span>
                <div class="obs-row">
                    <div class="tt-group" id="treatment-type-group">
                        <label id="lbl-surgical" onclick="selectTT('Surgical')">
                            <input type="radio" name="treatment_type" value="Surgical" {{ $v('treatment_type') === 'Surgical' ? 'checked' : '' }}>
                            <i class="fas fa-scalpel text-xs"></i> Surgical
                        </label>
                        <label id="lbl-medical" onclick="selectTT('Medical')">
                            <input type="radio" name="treatment_type" value="Medical" {{ $v('treatment_type') === 'Medical' ? 'checked' : '' }}>
                            <i class="fas fa-pills text-xs"></i> Medical
                        </label>
                    </div>
                </div>
            </div>
            <div class="obs-card">
                <span class="obs-label">Diagnosis</span>
                <input type="text" name="diagnosis" value="{{ $v('diagnosis') }}" placeholder="Primary diagnosis" class="field-input">
            </div>
        </div>

        {{-- ── Verification Checks ── --}}
        <div class="section-badge"><span>Verification Checks</span></div>

        @php
        $rows = [
            ['Did the patient leave against medical advice?',                    null,                                                                                                                                           'lama',                         false],
            ['If yes, why?',                                                     'Provide reason if patient left against medical advice',                                                                                        '_lama_reason',                 false],
            ['Entry in Outdoor Register found',                                  null,                                                                                                                                           'outdoor_register',             false],
            ['Entry in Indoor Register found',                                   null,                                                                                                                                           'indoor_register',              false],
            ['Entry in OT Register found',                                       'Only applicable for surgical cases',                                                                                                           'ot_register',                  true],
            ['Entry in Hospital Lab Register found',                             null,                                                                                                                                           'lab_register',                 false],
            ['Completeness of IPD papers',                                       'Should have patient details, presenting complaints, diagnosis, investigations, treatment etc.',                                               'ipd_complete',                 false],
            ['IPD papers align with and justify the treatment given',            null,                                                                                                                                           'ipd_aligns',                   false],
            ['Availability and completeness of OT notes',                        'Surgical cases only',                                                                                                                          'ot_notes_available',           true],
            ['Completeness of OT notes',                                         'Date & time of surgery, surgeon & anaesthetist name, type of anaesthesia, surgery done, post-op care, complications, surgeon signature',      'ot_notes_complete',            true],
            ['OT notes align with and confirm the conduction of booked surgery', null,                                                                                                                                           'ot_notes_align',               true],
            ['Availability of pre-anaesthesia documents',                        'Assessed by a qualified anaesthesiologist',                                                                                                    'pre_anaesthesia',              true],
            ['Availability of daily nursing notes',                              null,                                                                                                                                           'nursing_notes_available',      false],
            ['Completeness of daily nursing notes',                              'Should have date, status/progress of patient as recorded by nurse',                                                                           'nursing_notes_complete',       false],
            ['Availability of daily doctor notes',                               null,                                                                                                                                           'doctor_notes_available',       false],
            ['Completeness of daily doctor notes',                               'Should have date, status/progress of patient and further course of medication/treatment as recorded by doctor',                              'doctor_notes_complete',        false],
            ['Availability of daily progress chart',                             null,                                                                                                                                           'progress_chart_available',     false],
            ['Completeness of daily progress chart',                             'Should have record of vitals with date and time',                                                                                             'progress_chart_complete',      false],
            ['Availability of daily treatment chart',                            null,                                                                                                                                           'treatment_chart_available',    false],
            ['Completeness of daily treatment chart',                            'Should have record of medication with date and time',                                                                                          'treatment_chart_complete',     false],
            ['Availability of recorded monitoring details',                      'Heart rate, cardiac rhythm, respiratory rate, BP, O₂ saturation, airway security, anaesthesia level',                                        'monitoring_available',         false],
            ['Completeness of Discharge Summary',                                null,                                                                                                                                           'discharge_summary',            false],
        ];
        @endphp

        @foreach($rows as $row)
        @php [$label, $sub, $name, $surgicalOnly] = $row; @endphp

        @if($name === '_lama_reason')
        <div class="obs-card" style="margin-top:.625rem;">
            <span class="obs-label">{{ $label }}</span>
            @if($sub)<p class="obs-sub">{{ $sub }}</p>@endif
            <textarea name="lama_reason" rows="2" placeholder="Reason patient left against medical advice (if applicable)…" class="field-input">{{ $v('lama_reason') }}</textarea>
        </div>
        @else
        <div class="obs-card {{ $surgicalOnly ? 'surgical-row' : '' }}" style="margin-top:.625rem; {{ $surgicalOnly ? 'border-color:#ede9fe;' : '' }}">
            <span class="obs-label">{{ $label }}
                @if($surgicalOnly)<span class="surgical-notice"><i class="fas fa-scalpel mr-1"></i> Surgical only</span>@endif
            </span>
            @if($sub)<p class="obs-sub">{{ $sub }}</p>@endif
            <div class="obs-row">
                <div class="radio-group">
                    <input type="radio" name="{{ $name }}" id="{{ $name }}_yes" value="Yes" {{ $v($name) === 'Yes' ? 'checked' : '' }}>
                    <label for="{{ $name }}_yes">Yes</label>
                    <input type="radio" name="{{ $name }}" id="{{ $name }}_no"  value="No"  {{ $v($name) === 'No'  ? 'checked' : '' }}>
                    <label for="{{ $name }}_no">No</label>
                    <input type="radio" name="{{ $name }}" id="{{ $name }}_na"  value="NA"  {{ $v($name) === 'NA'  ? 'checked' : '' }}>
                    <label for="{{ $name }}_na">N/A</label>
                </div>
                <input type="text" name="{{ $name }}_remarks" value="{{ $v($name.'_remarks') }}" placeholder="Remarks (optional)" class="field-input" style="flex:1;min-width:160px;">
            </div>
        </div>
        @endif

        @endforeach

        {{-- Overall justification --}}
        <div class="section-badge"><span>Overall Justification</span></div>
        <div class="obs-card">
            <span class="obs-label">Do all documents align and justify the need and treatment given?</span>
            <p class="obs-sub">Explain with remarks. This is the summary conclusion of the Medical Audit.</p>
            <textarea name="overall_remarks" rows="5" placeholder="Enter your overall remarks and justification…" class="field-input">{{ $v('overall_remarks') }}</textarea>
        </div>

        

        {{-- ── Attachments — MANDATORY ── --}}
        <div class="section-badge"><span>Supporting Attachments</span></div>
        @if($done)
        <div class="obs-card">
            @forelse($done->attachments as $att)
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="text-slate-700"><i class="fas {{ str_ends_with(strtolower($att->file_path), '.pdf') ? 'fa-file-pdf text-rose-500' : 'fa-image text-sky-500' }} mr-1.5"></i>{{ $att->name }}</span>
                    <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank" class="ro-attach-link"><i class="fas fa-external-link-alt"></i> Open</a>
                </div>
            @empty
                <span class="text-sm text-slate-400">No attachments were uploaded.</span>
            @endforelse
        </div>
        @else
        <div class="obs-card" style="border:2px solid #bfdbfe; background:#eff6ff;">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                    <span class="obs-label">Attachments <span class="text-rose-500">*</span></span>
                    <p class="text-xs text-slate-500 mt-0.5">Add at least one attachment. Each entry needs a name and a file (image or PDF, max 10 MB).</p>
                </div>
                <span class="mandatory-badge"><i class="fas fa-exclamation-circle"></i> Mandatory</span>
            </div>
            <div id="attachment-list"></div>
            <div><button type="button" id="btn-add-attach"><i class="fas fa-plus-circle"></i> Add attachment</button></div>
            <p id="attach-error" class="text-rose-600 text-xs font-medium" style="display:none;">
                <i class="fas fa-exclamation-triangle mr-1"></i> At least one attachment with a name and file is required.
            </p>
        </div>
        @endif
        </fieldset>

        @unless($done)
            @include('dmo.audits._gps', ['formId' => 'medicalAuditForm'])
            @include('dmo.audits._draft', ['form' => 'medical', 'key' => $audit->id, 'formId' => 'medicalAuditForm'])
        @endunless

        {{-- Submit row --}}
        @unless($done)
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-6 mt-6 border-t border-slate-200">
            <button type="submit" id="btn-submit"
                    class="flex-1 sm:flex-none px-6 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 disabled:bg-slate-300 disabled:cursor-not-allowed disabled:shadow-none text-white font-medium text-sm flex items-center justify-center gap-2 shadow-md hover:shadow-lg transition-all">
                <i class="fas fa-check-circle"></i> Submit Medical Audit report
            </button>
            <button type="reset"
                    class="flex-1 sm:flex-none px-5 py-3.5 rounded-xl border-2 border-slate-300 text-slate-600 hover:bg-slate-50 active:bg-slate-100 font-medium text-sm flex items-center justify-center gap-2 transition">
                <i class="fas fa-undo-alt"></i> Reset
            </button>
        </div>
        @endunless
    </form>
</div>

@endif {{-- end status branch --}}

<div class="text-xs text-slate-400 text-center mt-6 border-t border-slate-200 pt-5">
    <i class="fas fa-shield-alt text-emerald-500 mr-1"></i>
    All Medical Audit entries are logged with DMO credentials · PMJAY Assam
</div>

{{-- Toast container (always present so flash toasts work on read-only view too) --}}
<div id="toast-container"></div>

@if(!$isCompleted)
<script>
/* ═══════════════════════════════════════════
   Toast notification system
   ═══════════════════════════════════════════ */
function toast(type, title, message, duration) {
    duration = duration ?? (type === 'error' ? 7000 : 4500);
    const icons = { error: 'fa-times-circle', success: 'fa-check-circle', warning: 'fa-exclamation-circle', info: 'fa-info-circle' };

    const sentences = (message || '')
        .split(/(?<=\.)\s+/)
        .map(s => s.trim())
        .filter(Boolean);

    const msgHtml = sentences.length > 1
        ? '<ul>' + sentences.map(s => `<li>${s}</li>`).join('') + '</ul>'
        : `<span>${sentences[0] ?? ''}</span>`;

    const el = document.createElement('div');
    el.className = `toast toast-${type}`;
    el.innerHTML = `
        <div class="toast-icon"><i class="fas ${icons[type] ?? 'fa-info-circle'}"></i></div>
        <div class="toast-body">
            <div class="toast-title">${title}</div>
            <div class="toast-msg">${msgHtml}</div>
        </div>
        <button class="toast-close" title="Dismiss"><i class="fas fa-times"></i></button>
        <div class="toast-progress" style="animation-duration:${duration}ms;"></div>
    `;

    document.getElementById('toast-container').appendChild(el);
    requestAnimationFrame(() => requestAnimationFrame(() => el.classList.add('toast-in')));

    const dismiss = () => {
        el.classList.remove('toast-in');
        el.classList.add('toast-out');
        el.addEventListener('transitionend', () => el.remove(), { once: true });
    };
    const timer = setTimeout(dismiss, duration);
    el.querySelector('.toast-close').addEventListener('click', () => { clearTimeout(timer); dismiss(); });
}

/* ── Global: called from onclick on treatment type labels ── */
var _selectedTT = null;

function selectTT(val) {
    // read-only (completed) form: keep the saved choice
    var first = document.querySelector('input[name="treatment_type"]');
    if (_selectedTT && first && first.matches(':disabled')) return;
    _selectedTT = val;
    document.querySelectorAll('input[name="treatment_type"]').forEach(function(r) {
        r.checked = (r.value === val);
    });
    document.getElementById('lbl-surgical').className = (val === 'Surgical') ? 'tt-active-surgical' : '';
    document.getElementById('lbl-medical').className  = (val === 'Medical')  ? 'tt-active-medical'  : '';
    if (typeof applySurgicalVisibility === 'function') applySurgicalVisibility();
}

(function () {
    /* ═══ Attachments ═══ */
    const attachList = document.getElementById('attachment-list');
    const btnAdd     = document.getElementById('btn-add-attach');
    const attachErr  = document.getElementById('attach-error');
    const form       = document.getElementById('medicalAuditForm');

    let attachCount = 0;

    function attachmentValid() {
        const rows = attachList.querySelectorAll('.attach-row');
        if (!rows.length) return false;
        for (const row of rows) {
            if (!row.querySelector('input[type="text"]').value.trim() || !row.querySelector('input[type="file"]').files.length) return false;
        }
        return true;
    }

    function addAttachmentRow() {
        const idx = attachCount++;
        const row = document.createElement('div');
        row.className = 'attach-row';
        row.innerHTML = `
            <div class="attach-inner">
                <input type="text" name="attachments[${idx}][name]" placeholder="Attachment name (e.g. IPD sheet, Discharge summary)" class="field-input" style="padding:.55rem .8rem;font-size:.875rem;" autocomplete="off">
                <div class="drop-zone" id="dz-${idx}">
                    <input type="file" name="attachments[${idx}][file]" id="af-${idx}" accept="image/*,application/pdf">
                    <div id="dz-inner-${idx}" class="pointer-events-none">
                        <i class="fas fa-cloud-upload-alt text-slate-400 text-xl mb-1"></i>
                        <p class="text-xs text-slate-500 font-medium">Tap to upload or drag &amp; drop</p>
                        <p class="text-xs text-slate-400 mt-0.5">Image or PDF · max 10 MB</p>
                    </div>
                </div>
            </div>
            <button type="button" class="btn-remove-attach" title="Remove"><i class="fas fa-times text-xs"></i></button>
        `;
        const fi = row.querySelector('input[type="file"]');
        const di = row.querySelector(`#dz-inner-${idx}`);
        const dz = row.querySelector(`#dz-${idx}`);
        fi.addEventListener('change', function () {
            const file = this.files[0]; if (!file) return;
            const isPdf = file.type === 'application/pdf';
            di.innerHTML = `<span class="file-chip ${isPdf ? 'is-pdf' : 'is-img'}"><i class="fas ${isPdf ? 'fa-file-pdf' : 'fa-file-image'}"></i><span title="${file.name}">${file.name}</span></span><p class="text-xs text-slate-400 mt-1">${(file.size/1024).toFixed(0)} KB · tap to change</p>`;
            attachErr.style.display = 'none';
        });
        dz.addEventListener('dragover',  e => { e.preventDefault(); dz.classList.add('drag-over'); });
        dz.addEventListener('dragleave', ()  => dz.classList.remove('drag-over'));
        dz.addEventListener('drop',      e  => { e.preventDefault(); dz.classList.remove('drag-over'); fi.files = e.dataTransfer.files; fi.dispatchEvent(new Event('change')); });
        row.querySelector('.btn-remove-attach').addEventListener('click', () => row.remove());
        attachList.appendChild(row);
        attachErr.style.display = 'none';
    }
    if (btnAdd) {                       // not shown when the audit is already completed
        btnAdd.addEventListener('click', addAttachmentRow);
        addAttachmentRow();
    }

    /* ═══ Surgical-only field visibility ═══ */
    window.applySurgicalVisibility = function () {
        const isSurgical = _selectedTT === 'Surgical';
        document.querySelectorAll('.surgical-row').forEach(el => {
            el.style.display = isSurgical ? 'flex' : 'none';
        });
    };
    // run once on load: a saved (completed) or re-filled value pre-selects the treatment type
    const preTT = document.querySelector('input[name="treatment_type"]:checked');
    if (preTT) selectTT(preTT.value);
    if (_selectedTT) applySurgicalVisibility();

    /* ═══ Form validation ═══ */
    form.addEventListener('submit', function (e) {
        let blocked = false;

        if (!_selectedTT) {
            toast('error', 'Treatment Type Required', 'Please select whether this was a Surgical or Medical treatment.');
            document.getElementById('treatment-type-group').scrollIntoView({ behavior: 'smooth', block: 'center' });
            blocked = true;
        }

        if (!attachmentValid()) {
            attachErr.style.display = 'block';
            if (!blocked) attachList.scrollIntoView({ behavior: 'smooth', block: 'center' });
            toast('error', 'Attachment Required', 'At least one attachment with a name and file is required.');
            blocked = true;
        }

        if (blocked) e.preventDefault();
    });
})();
</script>
@endif

@endsection
