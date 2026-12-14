@extends('admin.layout.app')
@section('main_content')

    {{-- ── Page title ── --}}
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h1 class="text-2xl font-semibold tracking-tight">Live Audit <span class="num text-slate-400">#{{ $liveAudit->id }}</span></h1>
                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-live-50 text-live-500">Live</span>
            </div>
            <p class="text-sm text-slate-400">
                Submitted by <span class="text-slate-600 font-medium">{{ $liveAudit->submittedBy?->name ?? '—' }}</span>
                · <span class="num">{{ $liveAudit->created_at?->format('d M Y, H:i') }}</span>
            </p>
        </div>
        <div class="flex items-center gap-2">
            @include('admin._print-button', ['filename' => 'Live-Audit-' . $liveAudit->id])
            <a href="{{ route('admin.audits.live.index') }}"
               class="no-print h-9 inline-flex items-center gap-2 px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                ← Back to all Live Audits
            </a>
        </div>
    </div>

    @php
        // Small helper for Yes/No/NA badges
        $ynBadge = fn ($v) => match ($v) {
            'Yes'   => 'bg-emerald-50 text-emerald-600',
            'No'    => 'bg-red-50 text-red-600',
            default => 'bg-slate-100 text-slate-500',
        };
    @endphp

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

        {{-- ══════════ LEFT: main details ══════════ --}}
        <div class="xl:col-span-2 space-y-8">

            {{-- ── A. Patient & Case Details ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Patient &amp; Case Details</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ([
                        'Patient Name'          => $liveAudit->patient_name,
                        'Contact Number'        => $liveAudit->contact_number,
                        'PMJAY ID'              => $liveAudit->pmjay_id,
                        'Registration Number'   => $liveAudit->registration_number,
                        'Hospital'              => $liveAudit->hospital?->name,
                        'District'              => $liveAudit->district?->name,
                        'Package Booked'        => $liveAudit->package_booked,
                        'Treating Doctor'       => $liveAudit->treating_doctor,
                        'Doctor Specialization' => $liveAudit->doctor_specialization,
                        'Treatment Type'        => $liveAudit->treatment_type,
                        'Admission'             => $liveAudit->admission_datetime?->format('d M Y, H:i'),
                        'Discharge'             => $liveAudit->discharge_datetime?->format('d M Y, H:i') ?? 'Still admitted / not recorded',
                    ] as $label => $value)
                        <div class="grid grid-cols-3 gap-4 px-5 py-3">
                            <dt class="text-slate-400">{{ $label }}</dt>
                            <dd class="col-span-2 text-slate-700">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            {{-- ── B. Clinical Interview ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Clinical Interview</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Presenting Complaints</dt>
                        <dd class="col-span-2 text-slate-700">{{ $liveAudit->presenting_complaints ?: '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Symptoms Duration</dt>
                        <dd class="col-span-2 text-slate-700">{{ $liveAudit->symptoms_duration ?: '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Referred From Other Facility</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($liveAudit->referred_from_other) }}">
                                {{ $liveAudit->referred_from_other ?: '—' }}
                            </span>
                            @if ($liveAudit->referred_from_name)
                                <span class="text-slate-500 ml-2">{{ $liveAudit->referred_from_name }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Admitted When</dt>
                        <dd class="col-span-2 text-slate-700 num">{{ $liveAudit->patient_admitted_when?->format('d M Y, H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Patient Still Admitted</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($liveAudit->patient_still_admitted) }}">
                                {{ $liveAudit->patient_still_admitted ?: '—' }}
                            </span>
                            @if ($liveAudit->patient_still_admitted_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $liveAudit->patient_still_admitted_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Diagnostic Tests Done</dt>
                        <dd class="col-span-2 text-slate-700">{{ $liveAudit->diagnostic_tests_done ?: '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Surgery Conducted</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($liveAudit->surgery_conducted) }}">
                                {{ $liveAudit->surgery_conducted ?: '—' }}
                            </span>
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Surgery Scar Present</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($liveAudit->surgery_scar_present) }}">
                                {{ $liveAudit->surgery_scar_present ?: '—' }}
                            </span>
                            @if ($liveAudit->surgery_scar_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $liveAudit->surgery_scar_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- ── C. Money Charged ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Out of Pocket Expenditure</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Money Charged</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $liveAudit->money_charged === 'Yes' ? 'bg-red-50 text-red-600' : $ynBadge($liveAudit->money_charged) }}">
                                {{ $liveAudit->money_charged ?: '—' }}
                            </span>
                        </dd>
                    </div>
                    @if ($liveAudit->money_charged === 'Yes')
                        <div class="grid grid-cols-3 gap-4 px-5 py-3">
                            <dt class="text-slate-400">Amount</dt>
                            <dd class="col-span-2 text-slate-700 num font-medium">
                                ₹{{ number_format((float) $liveAudit->money_charged_amount, 2) }}
                            </dd>
                        </div>
                    @endif
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Receipt Available</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($liveAudit->receipt_available) }}">
                                {{ $liveAudit->receipt_available ?: '—' }}
                            </span>
                            @if ($liveAudit->receipt_path)
                                <a href="{{ asset('storage/' . $liveAudit->receipt_path) }}" target="_blank"
                                   class="text-xs font-medium text-accent-700 hover:underline ml-2">View receipt →</a>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- ── D. History & Remarks ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">History &amp; Remarks</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Patient ID Collected</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($liveAudit->patient_id_collected) }}">
                                {{ $liveAudit->patient_id_collected ?: '—' }}
                            </span>
                            @if ($liveAudit->patient_id_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $liveAudit->patient_id_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Previous Hospitalisation</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($liveAudit->previous_hospitalisation) }}">
                                {{ $liveAudit->previous_hospitalisation ?: '—' }}
                            </span>
                            @if ($liveAudit->previous_hospitalisation_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $liveAudit->previous_hospitalisation_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Other Remarks</dt>
                        <dd class="col-span-2 text-slate-700 whitespace-pre-line">{{ $liveAudit->other_remarks ?: '—' }}</dd>
                    </div>
                </dl>
            </section>

            {{-- ── E. Attachments ── --}}
            @if ($liveAudit->attachments->isNotEmpty())
                <section class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                        <h2 class="text-sm font-semibold">Attachments <span class="num text-slate-400">({{ $liveAudit->attachments->count() }})</span></h2>
                    </div>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($liveAudit->attachments->sortBy('sort_order') as $attachment)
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

        {{-- ══════════ RIGHT: photo + AI verification ══════════ --}}
        <div class="space-y-8">

            {{-- ── On-bed Photo ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">On-bed Photo</h2>
                </div>
                <div class="p-5">
                    @if ($liveAudit->bed_photo_path)
                        <a href="{{ asset('storage/' . $liveAudit->bed_photo_path) }}" target="_blank" class="block group">
                            <img src="{{ asset('storage/' . $liveAudit->bed_photo_path) }}"
                                 alt="On-bed photo of patient"
                                 class="w-full rounded-md border border-slate-200 group-hover:opacity-90 transition">
                        </a>
                        <dl class="mt-4 space-y-2 text-xs text-slate-500">
                            @if ($liveAudit->bed_photo_taken_at)
                                <div class="flex justify-between gap-2">
                                    <dt class="text-slate-400">Taken at</dt>
                                    <dd class="num text-right">{{ $liveAudit->bed_photo_taken_at->format('d M Y, H:i') }}</dd>
                                </div>
                            @endif
                            @if ($liveAudit->bed_photo_latitude && $liveAudit->bed_photo_longitude)
                                <div class="flex justify-between gap-2">
                                    <dt class="text-slate-400">Coordinates</dt>
                                    <dd class="num text-right">
                                        <a href="https://www.google.com/maps?q={{ $liveAudit->bed_photo_latitude }},{{ $liveAudit->bed_photo_longitude }}"
                                           target="_blank" class="text-accent-700 hover:underline">
                                            {{ $liveAudit->bed_photo_latitude }}, {{ $liveAudit->bed_photo_longitude }}
                                        </a>
                                    </dd>
                                </div>
                            @endif
                            @if ($liveAudit->bed_photo_address)
                                <div>
                                    <dt class="text-slate-400 mb-0.5">Address</dt>
                                    <dd>{{ $liveAudit->bed_photo_address }}</dd>
                                </div>
                            @endif
                        </dl>
                    @else
                        <p class="text-sm text-slate-400 text-center py-6">No photo uploaded.</p>
                    @endif
                </div>
            </section>

            {{-- ── AI Verification ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60 flex items-center justify-between">
                    <h2 class="text-sm font-semibold">AI Verification</h2>
                    @if ($liveAudit->aiPassed())
                        <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-emerald-50 text-emerald-600">Passed</span>
                    @else
                        <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-600">Needs review</span>
                    @endif
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ([
                        'Bed Detected'        => $liveAudit->ai_bed_detected,
                        'Patient Detected'    => $liveAudit->ai_patient_detected,
                        'PMJAY Card Detected' => $liveAudit->ai_pmjay_card_detected,
                    ] as $label => $flag)
                        <div class="flex items-center justify-between px-5 py-3">
                            <dt class="text-slate-400">{{ $label }}</dt>
                            <dd>
                                @if ($flag)
                                    <i class="fa-solid fa-circle-check text-emerald-500"></i>
                                @else
                                    <i class="fa-solid fa-circle-xmark text-red-400"></i>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                    <div class="flex items-center justify-between px-5 py-3">
                        <dt class="text-slate-400">Faces Detected</dt>
                        <dd class="num text-slate-700">{{ $liveAudit->ai_face_count ?? 0 }}</dd>
                    </div>
                    @if (!empty($liveAudit->ai_labels))
                        <div class="px-5 py-3">
                            <dt class="text-slate-400 mb-2">Detected Labels</dt>
                            <dd class="flex flex-wrap gap-1.5">
                                @foreach ($liveAudit->ai_labels as $labelItem)
                                    <span class="inline-block px-2 py-0.5 rounded text-xs bg-slate-100 text-slate-600">
                                        {{ is_array($labelItem) ? ($labelItem['description'] ?? $labelItem['name'] ?? json_encode($labelItem)) : $labelItem }}
                                    </span>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                    @if ($liveAudit->ai_validation_message)
                        <div class="px-5 py-3">
                            <dt class="text-slate-400 mb-1">Validation Message</dt>
                            <dd class="text-xs text-slate-600">{{ $liveAudit->ai_validation_message }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        </div>
    </div>


{{-- Location at submission + hospital authority --}}
@include('partials.audit-extras', ['a' => $liveAudit, 'authority' => true])
@stop