{{-- resources/views/dmo/audits/medical/show.blade.php --}}
@extends('dmo.layout.layout')

@section('main_title')

<div class="flex flex-wrap items-center gap-2 text-sm text-slate-400 mb-5">
    <div class="no-print flex items-center gap-2">
    <a href="{{ route('dmo.audits.medical.all') }}" class="hover:text-emerald-600">
        <i class="fas fa-arrow-left mr-1 text-xs"></i> Back to Medical Audits
    </a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-600">Audit Details</span>
    </div>
    <div class="ml-auto">@include('admin._print-button', ['filename' => 'Medical-Audit-' . $audit->id])</div>
</div>

<div class="flex flex-wrap items-center justify-between gap-4 mb-7">
    <div>
        <h2 class="text-2xl md:text-3xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <i class="fa-solid fa-file-medical text-emerald-600 text-2xl"></i>
            Medical Audit Details
        </h2>
        <p class="text-sm text-slate-500 mt-1">
            Submitted on {{ $audit->created_at->format('d M Y, h:i A') }}
        </p>
    </div>

    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium
        {{ $audit->treatment_type === 'Surgical' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
        <i class="fa-solid {{ $audit->treatment_type === 'Surgical' ? 'fa-scissors' : 'fa-pills' }}"></i>
        {{ $audit->treatment_type }} Treatment
    </span>
</div>
@endsection

@section('main_content')

@php
    // Reusable badge classes for Yes / No / NA answers
    $badge = fn ($v) => match ($v) {
        'Yes'   => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        'No'    => 'bg-rose-50 text-rose-700 border border-rose-200',
        'NA'    => 'bg-slate-100 text-slate-500 border border-slate-200',
        default => 'bg-slate-100 text-slate-400 border border-slate-200',
    };

    $generalChecks = [
        'outdoor_register'         => 'Outdoor Register maintained',
        'indoor_register'          => 'Indoor Register maintained',
        'lab_register'             => 'Lab Register maintained',
        'ipd_complete'             => 'IPD file complete',
        'ipd_aligns'               => 'IPD file aligns with claim',
        'nursing_notes_available'  => 'Nursing notes available',
        'nursing_notes_complete'   => 'Nursing notes complete',
        'doctor_notes_available'   => 'Doctor notes available',
        'doctor_notes_complete'    => 'Doctor notes complete',
        'progress_chart_available' => 'Progress chart available',
        'progress_chart_complete'  => 'Progress chart complete',
        'treatment_chart_available'=> 'Treatment chart available',
        'treatment_chart_complete' => 'Treatment chart complete',
        'monitoring_available'     => 'Monitoring records available',
        'discharge_summary'        => 'Discharge summary available',
    ];

    $surgicalChecks = [
        'ot_register'        => 'OT Register maintained',
        'ot_notes_available' => 'OT notes available',
        'ot_notes_complete'  => 'OT notes complete',
        'ot_notes_align'     => 'OT notes align with claim',
        'pre_anaesthesia'    => 'Pre-anaesthesia checkup done',
    ];
@endphp

<div class="space-y-6">

    <!-- ══════════ Case / Beneficiary Information ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-hospital-user text-emerald-600"></i> Case Information
            </h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-5 text-sm">
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Beneficiary Name</p>
                <p class="font-medium text-slate-800">{{ $audit->pmjay_treatment->patient_name }}</p>
                <p class="text-xs italic text-slate-500">{{ $audit->pmjay_treatment->member_id }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Case ID</p>
                <p class="font-medium text-slate-800">{{ $audit->pmjay_treatment->case_id }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Mobile No</p>
                <p class="font-medium text-slate-800">{{ $audit->pmjay_treatment->ben_mobile_no }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Hospital</p>
                <p class="font-medium text-slate-800">{{ $audit->pmjay_treatment->hospital->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Procedure</p>
                <p class="font-medium text-slate-800">{{ $audit->pmjay_treatment->procedure_details }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Case Status</p>
                <p class="font-medium text-slate-800">{{ $audit->pmjay_treatment->case_status }}</p>
            </div>
        </div>
    </div>

    <!-- ══════════ Audit Findings — Basic Details ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-stethoscope text-emerald-600"></i> Treatment Details (as verified)
            </h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-5 text-sm">
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Patient Name</p>
                <p class="font-medium text-slate-800">{{ $audit->patient_name }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Package Booked</p>
                <p class="font-medium text-slate-800">{{ $audit->package_booked }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Treating Doctor</p>
                <p class="font-medium text-slate-800">{{ $audit->treating_doctor }}</p>
                <p class="text-xs italic text-slate-500">{{ $audit->doctor_specialization }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Admission</p>
                <p class="font-medium text-slate-800">{{ $audit->admission_datetime?->format('d M Y, h:i A') }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Discharge</p>
                <p class="font-medium text-slate-800">{{ $audit->discharge_datetime?->format('d M Y, h:i A') }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Diagnosis</p>
                <p class="font-medium text-slate-800">{{ $audit->diagnosis }}</p>
            </div>
        </div>

        <!-- LAMA -->
        <div class="px-6 pb-6">
            <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-sm font-medium text-slate-700">LAMA (Left Against Medical Advice)</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($audit->lama) }}">
                        {{ $audit->lama ?? '—' }}
                    </span>
                </div>
                @if($audit->lama === 'Yes' && $audit->lama_reason)
                    <p class="text-xs text-slate-600 mt-2"><span class="text-slate-400">Reason:</span> {{ $audit->lama_reason }}</p>
                @endif
                @if($audit->lama_remarks)
                    <p class="text-xs text-slate-600 mt-1"><span class="text-slate-400">Remarks:</span> {{ $audit->lama_remarks }}</p>
                @endif
            </div>
        </div>
    </div>

    <!-- ══════════ Record Checklist ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-emerald-600"></i> Record Checklist
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs font-medium border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3 text-left w-1/2">Check</th>
                        <th class="px-6 py-3 text-left">Finding</th>
                        <th class="px-6 py-3 text-left">Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($generalChecks as $field => $label)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-6 py-3 text-slate-700">{{ $label }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($audit->$field) }}">
                                    {{ $audit->$field ?? '—' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-slate-500 text-xs">{{ $audit->{$field.'_remarks'} ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- ══════════ Surgical Checklist (only for Surgical cases) ══════════ -->
    @if($audit->treatment_type === 'Surgical')
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-scissors text-indigo-600"></i> Surgical / OT Checklist
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs font-medium border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3 text-left w-1/2">Check</th>
                        <th class="px-6 py-3 text-left">Finding</th>
                        <th class="px-6 py-3 text-left">Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($surgicalChecks as $field => $label)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-6 py-3 text-slate-700">{{ $label }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($audit->$field) }}">
                                    {{ $audit->$field ?? '—' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-slate-500 text-xs">{{ $audit->{$field.'_remarks'} ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- ══════════ Overall Remarks ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-comment-medical text-emerald-600"></i> Overall Remarks
            </h3>
        </div>
        <div class="p-6 text-sm text-slate-700 leading-relaxed whitespace-pre-line">
            {{ $audit->overall_remarks }}
        </div>
    </div>

    <!-- ══════════ Attachments ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-paperclip text-emerald-600"></i>
                Attachments
                <span class="text-xs font-normal text-slate-400">({{ $audit->attachments->count() }})</span>
            </h3>
        </div>
        <div class="p-6">
            @forelse($audit->attachments as $attachment)
                @php
                    $ext   = strtolower(pathinfo($attachment->file_path, PATHINFO_EXTENSION));
                    $isPdf = $ext === 'pdf';
                @endphp
                <a href="{{ \Illuminate\Support\Facades\Storage::url($attachment->file_path) }}"
                   target="_blank" rel="noopener"
                   class="flex items-center gap-3 px-4 py-3 rounded-2xl border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/40 transition mb-2 last:mb-0">

                   <!-- <img src="{{ \Illuminate\Support\Facades\Storage::url($attachment->file_path) }}" /> -->
                    <span class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isPdf ? 'bg-rose-50 text-rose-500' : 'bg-sky-50 text-sky-500' }}">
                        <i class="fa-solid {{ $isPdf ? 'fa-file-pdf' : 'fa-file-image' }}"></i>
                    </span>
                    <span class="flex-1 min-w-0">
                        <span class="block text-sm font-medium text-slate-700 truncate">{{ $attachment->name }}</span>
                        <span class="block text-xs text-slate-400 uppercase">{{ $ext }}</span>
                    </span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs text-slate-300"></i>
                </a>
            @empty
                <p class="text-sm text-slate-400">No attachments uploaded.</p>
            @endforelse
        </div>
    </div>

</div>

{{-- Location at submission --}}
@include('partials.audit-extras', ['a' => $audit])
@endsection
