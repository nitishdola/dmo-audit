@extends('admin.layout.app')
@section('main_content')

    @php
        $t = $audit->pmjay_treatment;

        $ynBadge = fn ($v) => match ($v) {
            'Yes'   => 'bg-emerald-50 text-emerald-600',
            'No'    => 'bg-red-50 text-red-600',
            default => 'bg-slate-100 text-slate-500',
        };

        // field => label; each has a matching "{field}_remarks" column
        $checklist = [
            'Registers' => [
                'outdoor_register' => 'Outdoor Register',
                'indoor_register'  => 'Indoor Register',
                'ot_register'      => 'OT Register',
                'lab_register'     => 'Lab Register',
            ],
            'IPD File' => [
                'ipd_complete' => 'IPD File Complete',
                'ipd_aligns'   => 'IPD Aligns with Treatment',
            ],
            'OT Notes' => [
                'ot_notes_available' => 'OT Notes Available',
                'ot_notes_complete'  => 'OT Notes Complete',
                'ot_notes_align'     => 'OT Notes Align',
                'pre_anaesthesia'    => 'Pre-Anaesthesia Checkup',
            ],
            'Clinical Documentation' => [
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
            ],
        ];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h1 class="text-2xl font-semibold tracking-tight">Medical Audit <span class="num text-slate-400">#{{ $audit->id }}</span></h1>
                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-med-50 text-med-500">Medical</span>
            </div>
            <p class="text-sm text-slate-400">
                Submitted by <span class="text-slate-600 font-medium">{{ $audit->submittedBy?->name ?? '—' }}</span>
                · <span class="num">{{ $audit->created_at?->format('d M Y, H:i') }}</span>
            </p>
        </div>
        <div class="flex items-center gap-2">
            @include('admin._print-button', ['filename' => 'Medical-Audit-' . $audit->id])
            <a href="{{ route('admin.audits.medical.index') }}"
               class="no-print h-9 inline-flex items-center gap-2 px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                ← Back to all Medical Audits
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

        {{-- ══════════ LEFT: checklist ══════════ --}}
        <div class="xl:col-span-2 space-y-8">

            @foreach ($checklist as $sectionTitle => $fields)
                <section class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                        <h2 class="text-sm font-semibold">{{ $sectionTitle }}</h2>
                    </div>
                    <dl class="divide-y divide-slate-100 text-sm">
                        @foreach ($fields as $field => $label)
                            @php $remarks = $audit->{$field . '_remarks'} ?? null; @endphp
                            <div class="grid grid-cols-3 gap-4 px-5 py-3">
                                <dt class="text-slate-400">{{ $label }}</dt>
                                <dd class="col-span-2">
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->{$field}) }}">
                                        {{ $audit->{$field} ?: '—' }}
                                    </span>
                                    @if ($remarks)
                                        <p class="text-slate-500 mt-1 text-xs">{{ $remarks }}</p>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach

            {{-- ── Overall remarks ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Overall Remarks</h2>
                </div>
                <div class="px-5 py-4 text-sm text-slate-700 whitespace-pre-line">
                    {{ $audit->overall_remarks ?: '—' }}
                </div>
            </section>

            {{-- ── Attachments ── --}}
            @if ($audit->attachments->isNotEmpty())
                <section class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                        <h2 class="text-sm font-semibold">Attachments <span class="num text-slate-400">({{ $audit->attachments->count() }})</span></h2>
                    </div>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($audit->attachments->sortBy('sort_order') as $attachment)
                            <li class="flex items-center justify-between px-5 py-3">
                                <span class="text-slate-700 flex items-center gap-2">
                                    <i class="fa-solid fa-paperclip text-slate-300 text-xs"></i>
                                    {{ $attachment->name }}
                                </span>
                                <a href="{{ asset('storage/' . $attachment->file_path) }}" target="_blank"
                                   class="text-xs font-medium text-accent-700 hover:underline">Open →</a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        {{-- ══════════ RIGHT: patient & case ══════════ --}}
        <div class="space-y-8">
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Patient &amp; Case</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ([
                        'Patient Name'          => $audit->patient_name,
                        'Registration ID'       => $t?->registration_id,
                        'Case ID'               => $t?->case_id,
                        'Member ID'             => $t?->member_id,
                        'Patient District'      => $t?->patientDistrict?->name,
                        'Address'               => $t?->address,
                        'Package Booked'        => $audit->package_booked,
                        'Treating Doctor'       => $audit->treating_doctor,
                        'Doctor Specialization' => $audit->doctor_specialization,
                        'Treatment Type'        => $audit->treatment_type,
                        'Diagnosis'             => $audit->diagnosis,
                        'Admission'             => $audit->admission_datetime?->format('d M Y, H:i'),
                        'Discharge'             => $audit->discharge_datetime?->format('d M Y, H:i'),
                    ] as $label => $value)
                        <div class="px-5 py-3">
                            <dt class="text-xs text-slate-400 mb-0.5">{{ $label }}</dt>
                            <dd class="text-slate-700">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                    <div class="px-5 py-3">
                        <dt class="text-xs text-slate-400 mb-0.5">LAMA</dt>
                        <dd>
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $audit->lama === 'Yes' ? 'bg-amber-50 text-amber-600' : $ynBadge($audit->lama) }}">
                                {{ $audit->lama ?: '—' }}
                            </span>
                            @if ($audit->lama_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $audit->lama_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>


{{-- Location at submission --}}
@include('partials.audit-extras', ['a' => $audit])
@stop