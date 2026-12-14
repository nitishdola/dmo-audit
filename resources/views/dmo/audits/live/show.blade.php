{{-- resources/views/dmo/audits/live/show.blade.php --}}
@extends('dmo.layout.layout')

@section('main_title')

<div class="flex flex-wrap items-center gap-2 text-sm text-slate-400 mb-5">
    <div class="no-print flex items-center gap-2">
    <a href="{{ route('dmo.audits.live_audit.all') }}" class="hover:text-emerald-600">
        <i class="fas fa-arrow-left mr-1 text-xs"></i> Back to Live Audits
    </a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-600">Audit Details</span>
    </div>
    <div class="ml-auto">@include('admin._print-button', ['filename' => 'Live-Audit-' . $liveAudit->id])</div>
</div>

<div class="flex flex-wrap items-center justify-between gap-4 mb-7">
    <div>
        <h2 class="text-2xl md:text-3xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <i class="fa-solid fa-bolt text-emerald-600 text-2xl"></i>
            Live Audit Details
        </h2>
        <p class="text-sm text-slate-500 mt-1">
            Submitted on {{ $liveAudit->created_at->format('d M Y, h:i A') }}
        </p>
    </div>

    @if($liveAudit->aiPassed())
        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
            <i class="fa-solid fa-circle-check"></i> AI Validation Passed
        </span>
    @else
        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
            <i class="fa-solid fa-triangle-exclamation"></i> AI Validation — Needs Review
        </span>
    @endif
</div>
@endsection

@section('main_content')

@php
    $badge = fn ($v) => match ($v) {
        'Yes'   => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        'No'    => 'bg-rose-50 text-rose-700 border border-rose-200',
        'NA'    => 'bg-slate-100 text-slate-500 border border-slate-200',
        default => 'bg-slate-100 text-slate-400 border border-slate-200',
    };

    $bool = fn ($v) => $v
        ? '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200"><i class="fa-solid fa-check text-[10px]"></i> Yes</span>'
        : '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200"><i class="fa-solid fa-xmark text-[10px]"></i> No</span>';
@endphp

<div class="space-y-6">

    <!-- ══════════ Patient & Case Details ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-hospital-user text-emerald-600"></i> Patient &amp; Case Details
            </h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-5 text-sm">
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Patient Name</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->patient_name }}</p>
                @if($liveAudit->pmjay_id)
                    <p class="text-xs italic text-slate-500">PMJAY ID: {{ $liveAudit->pmjay_id }}</p>
                @endif
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Contact Number</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->contact_number }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Registration Number</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->registration_number ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Hospital</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->hospital->name ?? $liveAudit->hospital_name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">District</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->district->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Package Booked</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->package_booked ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Treating Doctor</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->treating_doctor ?? '—' }}</p>
                @if($liveAudit->doctor_specialization)
                    <p class="text-xs italic text-slate-500">{{ $liveAudit->doctor_specialization }}</p>
                @endif
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Admission</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->admission_datetime?->format('d M Y, h:i A') ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Discharge</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->discharge_datetime?->format('d M Y, h:i A') ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Treatment Type</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->treatment_type ?? '—' }}</p>
            </div>
        </div>
    </div>

    <!-- ══════════ On-Bed Photo & AI Validation ══════════ -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Photo -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
                <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                    <i class="fa-solid fa-camera text-emerald-600"></i> On-Bed Photo
                </h3>
            </div>
            <div class="p-6">
                @if($liveAudit->bed_photo_path)
                    <a href="{{ \Illuminate\Support\Facades\Storage::url($liveAudit->bed_photo_path) }}" target="_blank" rel="noopener">
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($liveAudit->bed_photo_path) }}"
                             alt="On-bed photo of patient"
                             class="w-full max-h-96 object-cover rounded-2xl border border-slate-200 hover:opacity-90 transition">
                    </a>
                @else
                    <p class="text-sm text-slate-400">No photo available.</p>
                @endif

                <div class="mt-4 space-y-1.5 text-xs text-slate-500">
                    @if($liveAudit->bed_photo_taken_at)
                        <p><i class="fa-regular fa-clock mr-1.5 text-slate-400"></i>Taken at {{ $liveAudit->bed_photo_taken_at->format('d M Y, h:i A') }}</p>
                    @endif
                    @if($liveAudit->bed_photo_address)
                        <p><i class="fa-solid fa-location-dot mr-1.5 text-slate-400"></i>{{ $liveAudit->bed_photo_address }}</p>
                    @endif
                    @if($liveAudit->bed_photo_latitude && $liveAudit->bed_photo_longitude)
                        <p>
                            <i class="fa-solid fa-map-pin mr-1.5 text-slate-400"></i>
                            {{ $liveAudit->bed_photo_latitude }}, {{ $liveAudit->bed_photo_longitude }}
                            <a href="https://www.google.com/maps?q={{ $liveAudit->bed_photo_latitude }},{{ $liveAudit->bed_photo_longitude }}"
                               target="_blank" rel="noopener"
                               class="text-emerald-600 hover:underline ml-1">Open in Maps</a>
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <!-- AI Validation -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
                <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                    <i class="fa-solid fa-robot text-emerald-600"></i> AI Photo Validation
                </h3>
            </div>
            <div class="p-6 space-y-4 text-sm">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-slate-400 mb-1">Bed Detected</p>
                        {!! $bool($liveAudit->ai_bed_detected) !!}
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 mb-1">Patient Detected</p>
                        {!! $bool($liveAudit->ai_patient_detected) !!}
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 mb-1">PMJAY Card Detected</p>
                        {!! $bool($liveAudit->ai_pmjay_card_detected) !!}
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 mb-1">Faces Detected</p>
                        <p class="font-medium text-slate-800">{{ $liveAudit->ai_face_count ?? 0 }}</p>
                    </div>
                </div>

                @if($liveAudit->ai_validation_message)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-3 text-xs text-slate-600">
                        {{ $liveAudit->ai_validation_message }}
                    </div>
                @endif

                @if(!empty($liveAudit->ai_labels))
                    <div>
                        <p class="text-xs text-slate-400 mb-1.5">Detected Labels</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($liveAudit->ai_labels as $label)
                                <span class="px-2 py-0.5 rounded-full text-xs bg-sky-50 text-sky-700 border border-sky-200">
                                    {{ is_array($label) ? ($label['description'] ?? $label['name'] ?? json_encode($label)) : $label }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(!empty($liveAudit->ai_objects))
                    <div>
                        <p class="text-xs text-slate-400 mb-1.5">Detected Objects</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($liveAudit->ai_objects as $object)
                                <span class="px-2 py-0.5 rounded-full text-xs bg-violet-50 text-violet-700 border border-violet-200">
                                    {{ is_array($object) ? ($object['name'] ?? $object['description'] ?? json_encode($object)) : $object }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- ══════════ Patient ID Proof ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-id-card text-emerald-600"></i> Patient ID Proof
            </h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5 text-sm">
            <div>
                <p class="text-xs text-slate-400 mb-1">ID Proof Collected</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($liveAudit->patient_id_collected) }}">
                    {{ $liveAudit->patient_id_collected ?? '—' }}
                </span>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Remarks</p>
                <p class="text-slate-700">{{ $liveAudit->patient_id_remarks ?? '—' }}</p>
            </div>
        </div>
    </div>

    <!-- ══════════ Clinical Interview ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-stethoscope text-emerald-600"></i> Clinical Interview
            </h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-5 text-sm">
            <div class="sm:col-span-2 lg:col-span-3">
                <p class="text-xs text-slate-400 mb-0.5">Presenting Complaints</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->presenting_complaints ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Duration of Symptoms</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->symptoms_duration ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-1">Referred from Other Facility</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($liveAudit->referred_from_other) }}">
                    {{ $liveAudit->referred_from_other ?? '—' }}
                </span>
                @if($liveAudit->referred_from_name)
                    <p class="text-xs text-slate-500 mt-1">{{ $liveAudit->referred_from_name }}</p>
                @endif
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Admitted On (as stated)</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->patient_admitted_when?->format('d M Y, h:i A') ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-1">Patient Still Admitted</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($liveAudit->patient_still_admitted) }}">
                    {{ $liveAudit->patient_still_admitted ?? '—' }}
                </span>
                @if($liveAudit->patient_still_admitted_remarks)
                    <p class="text-xs text-slate-500 mt-1">{{ $liveAudit->patient_still_admitted_remarks }}</p>
                @endif
            </div>
            <div class="sm:col-span-2">
                <p class="text-xs text-slate-400 mb-0.5">Diagnostic Tests Done</p>
                <p class="font-medium text-slate-800">{{ $liveAudit->diagnostic_tests_done ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-1">Surgery Conducted</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($liveAudit->surgery_conducted) }}">
                    {{ $liveAudit->surgery_conducted ?? '—' }}
                </span>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-1">Surgery Scar Present</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($liveAudit->surgery_scar_present) }}">
                    {{ $liveAudit->surgery_scar_present ?? '—' }}
                </span>
                @if($liveAudit->surgery_scar_remarks)
                    <p class="text-xs text-slate-500 mt-1">{{ $liveAudit->surgery_scar_remarks }}</p>
                @endif
            </div>
        </div>
    </div>

    <!-- ══════════ Money Charged ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-indian-rupee-sign text-emerald-600"></i> Out-of-Pocket Payment
            </h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-5 text-sm">
            <div>
                <p class="text-xs text-slate-400 mb-1">Money Charged</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($liveAudit->money_charged) }}">
                    {{ $liveAudit->money_charged ?? '—' }}
                </span>
            </div>
            @if($liveAudit->money_charged === 'Yes')
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Amount</p>
                <p class="font-medium text-rose-600">₹ {{ number_format((float) $liveAudit->money_charged_amount, 2) }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-1">Receipt Available</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($liveAudit->receipt_available) }}">
                    {{ $liveAudit->receipt_available ?? '—' }}
                </span>
                @if($liveAudit->receipt_path)
                    <p class="mt-1.5">
                        <a href="{{ \Illuminate\Support\Facades\Storage::url($liveAudit->receipt_path) }}"
                           target="_blank" rel="noopener"
                           class="text-xs text-emerald-600 hover:underline">
                            <i class="fa-solid fa-receipt mr-1"></i>View Receipt
                        </a>
                    </p>
                @endif
            </div>
            @endif
        </div>
    </div>

    <!-- ══════════ Previous Hospitalisation & Other Remarks ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-comment-medical text-emerald-600"></i> History &amp; Remarks
            </h3>
        </div>
        <div class="p-6 space-y-5 text-sm">
            <div>
                <p class="text-xs text-slate-400 mb-1">Previous Hospitalisation under PMJAY</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($liveAudit->previous_hospitalisation) }}">
                    {{ $liveAudit->previous_hospitalisation ?? '—' }}
                </span>
                @if($liveAudit->previous_hospitalisation_remarks)
                    <p class="text-slate-700 mt-2 leading-relaxed">{{ $liveAudit->previous_hospitalisation_remarks }}</p>
                @endif
            </div>
            @if($liveAudit->other_remarks)
            <div>
                <p class="text-xs text-slate-400 mb-1">Other Remarks</p>
                <p class="text-slate-700 leading-relaxed whitespace-pre-line">{{ $liveAudit->other_remarks }}</p>
            </div>
            @endif
        </div>
    </div>

    <!-- ══════════ Attachments ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-paperclip text-emerald-600"></i>
                Attachments
                <span class="text-xs font-normal text-slate-400">({{ $liveAudit->attachments->count() }})</span>
            </h3>
        </div>
        <div class="p-6">
            @forelse($liveAudit->attachments->sortBy('sort_order') as $attachment)
                @php
                    $ext   = strtolower(pathinfo($attachment->file_path, PATHINFO_EXTENSION));
                    $isPdf = $ext === 'pdf';
                @endphp
                <a href="{{ \Illuminate\Support\Facades\Storage::url($attachment->file_path) }}"
                   target="_blank" rel="noopener"
                   class="flex items-center gap-3 px-4 py-3 rounded-2xl border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/40 transition mb-2 last:mb-0">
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

{{-- Location at submission + hospital authority --}}
@include('partials.audit-extras', ['a' => $liveAudit, 'authority' => true])
@endsection
