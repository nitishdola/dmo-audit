@extends('dmo.layout.layout')

@section('main_title')

<div class="flex flex-wrap items-center gap-2 text-sm text-slate-400 mb-5">
    <div class="no-print flex items-center gap-2">
    <a href="{{ route('dmo.audits.beneficiary_audit.all') }}" class="hover:text-emerald-600">
        <i class="fas fa-arrow-left mr-1 text-xs"></i> Back to Beneficiary Audits
    </a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-600">Audit Details</span>
    </div>
    <div class="ml-auto">@include('admin._print-button', ['filename' => 'Home-Visit-Audit-' . $audit->id])</div>
</div>

<div class="flex flex-wrap items-center justify-between gap-4 mb-7">
    <div>
        <h2 class="text-2xl md:text-3xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <i class="fa-solid fa-house-medical text-emerald-600 text-2xl"></i>
            Beneficiary Audit Details
        </h2>
        <p class="text-sm text-slate-500 mt-1">
            Home visit submitted on {{ $audit->created_at->format('d M Y, h:i A') }}
        </p>
    </div>

    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium
        {{ $audit->availed_services === 'Yes' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
        <i class="fa-solid fa-hospital"></i>
        Services Availed: {{ $audit->availed_services }}
    </span>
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

    $date = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d M Y') : '—';
@endphp

<div class="space-y-6">

    <!-- ══════════ Original Case (PMJAY Treatment) ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-file-medical text-emerald-600"></i> Original Case Information
            </h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-5 text-sm">
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Patient Name (as per claim)</p>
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
                <p class="text-xs text-slate-400 mb-0.5">Claim Hospital</p>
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

    <!-- ══════════ Beneficiary Details (as verified at home) ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-id-card text-emerald-600"></i> Beneficiary Details (verified during visit)
            </h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-5 text-sm">
            <div>
                <p class="text-xs text-slate-400 mb-0.5">PMJAY Family ID</p>
                <p class="font-medium text-slate-800">{{ $audit->pmjay_family_id }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Name</p>
                <p class="font-medium text-slate-800">{{ $audit->name }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Guardian Name</p>
                <p class="font-medium text-slate-800">{{ $audit->guardian_name }}</p>
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <p class="text-xs text-slate-400 mb-0.5">Address</p>
                <p class="font-medium text-slate-800">{{ $audit->address }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">District</p>
                <p class="font-medium text-slate-800">{{ $audit->district->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">State</p>
                <p class="font-medium text-slate-800">{{ $audit->state }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">PIN Code</p>
                <p class="font-medium text-slate-800">{{ $audit->pin_code }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Contact No</p>
                <p class="font-medium text-slate-800">{{ $audit->contact_no }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Photo matches beneficiary</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($audit->photo_match) }}">
                    {{ $audit->photo_match }}
                </span>
            </div>
        </div>
    </div>

    <!-- ══════════ Family Members on Card ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-people-roof text-emerald-600"></i>
                Family Members on Card
                <span class="text-xs font-normal text-slate-400">({{ $audit->members->count() }})</span>
            </h3>
        </div>
        @if($audit->members->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs font-medium border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3 text-left">#</th>
                        <th class="px-6 py-3 text-left">Name</th>
                        <th class="px-6 py-3 text-left">PMJAY ID Number</th>
                        <th class="px-6 py-3 text-left">Gender</th>
                        <th class="px-6 py-3 text-left">Age</th>
                        <th class="px-6 py-3 text-left">Relationship</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($audit->members as $member)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="px-6 py-3 text-slate-400">{{ $member->sort_order ?? $loop->iteration }}</td>
                        <td class="px-6 py-3 font-medium text-slate-800">{{ $member->name ?? '—' }}</td>
                        <td class="px-6 py-3 text-slate-600">{{ $member->pmjay_id_number ?? '—' }}</td>
                        <td class="px-6 py-3 text-slate-600">{{ $member->gender ?? '—' }}</td>
                        <td class="px-6 py-3 text-slate-600">{{ $member->age ?? '—' }}</td>
                        <td class="px-6 py-3 text-slate-600">{{ $member->relationship ?? '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="p-6 text-sm text-slate-400">No family members recorded.</div>
        @endif
    </div>

    <!-- ══════════ E-Card Details ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-credit-card text-emerald-600"></i> E-Card Details
            </h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-5 text-sm">
            <div>
                <p class="text-xs text-slate-400 mb-0.5">E-Card made at</p>
                <p class="font-medium text-slate-800">{{ $audit->ecard_made_at }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Charged for E-Card</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($audit->ecard_charged) }}">
                    {{ $audit->ecard_charged }}
                </span>
            </div>
            @if($audit->ecard_charged === 'Yes')
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Amount Charged</p>
                <p class="font-medium text-rose-600">₹ {{ number_format((float) $audit->ecard_charge_amount, 2) }}</p>
            </div>
            @endif
        </div>
    </div>

    <!-- ══════════ Services Availed ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-bed-pulse text-emerald-600"></i> Services Availed
            </h3>
        </div>

        @if($audit->availed_services === 'Yes')
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-5 text-sm">
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Hospital (as stated by beneficiary)</p>
                <p class="font-medium text-slate-800">{{ $audit->hospital->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Admission Date</p>
                <p class="font-medium text-slate-800">{{ $date($audit->admission_date) }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Discharge Date</p>
                <p class="font-medium text-slate-800">{{ $date($audit->discharge_date) }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Days Hospitalized</p>
                <p class="font-medium text-slate-800">{{ $audit->days_hospitalized ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Free Food Provided</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($audit->free_food) }}">
                    {{ $audit->free_food ?? '—' }}
                </span>
            </div>
            <div>
                <p class="text-xs text-slate-400 mb-0.5">Surgery Scar Present</p>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge($audit->surgery_scar) }}">
                    {{ $audit->surgery_scar ?? '—' }}
                </span>
                @if($audit->surgery_scar_remarks)
                    <p class="text-xs text-slate-500 mt-1">{{ $audit->surgery_scar_remarks }}</p>
                @endif
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <p class="text-xs text-slate-400 mb-0.5">Symptoms</p>
                <p class="font-medium text-slate-800">{{ $audit->symptoms }}</p>
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <p class="text-xs text-slate-400 mb-0.5">Treatment Given</p>
                <p class="font-medium text-slate-800">{{ $audit->treatment_given }}</p>
            </div>
        </div>
        @else
        <div class="p-6 text-sm text-slate-500">
            Beneficiary reported <span class="font-medium text-rose-600">not availing</span> any PMJAY services.
        </div>
        @endif
    </div>

    <!-- ══════════ Supporting Documents ══════════ -->
    @if($audit->gps_photo_path || $audit->signed_audit_form_path)
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-paperclip text-emerald-600"></i> Supporting Documents
            </h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
            @if($audit->gps_photo_path)
            <div>
                <p class="text-xs text-slate-400 mb-1.5">GPS Photo</p>
                <a href="{{ Storage::disk('public')->url($audit->gps_photo_path) }}" target="_blank" class="block group">
                    <img src="{{ Storage::disk('public')->url($audit->gps_photo_path) }}" alt="GPS photo"
                         class="rounded-xl border border-slate-200 max-h-56 object-cover group-hover:opacity-90 transition">
                </a>
                @if($audit->gps_photo_latitude && $audit->gps_photo_longitude)
                <p class="text-xs text-slate-500 mt-1.5">
                    <i class="fa-solid fa-location-dot text-emerald-600 mr-1"></i>
                    {{ $audit->gps_photo_latitude }}, {{ $audit->gps_photo_longitude }}
                    <a href="https://www.google.com/maps?q={{ $audit->gps_photo_latitude }},{{ $audit->gps_photo_longitude }}"
                       target="_blank" class="text-emerald-700 hover:underline ml-1">View on map</a>
                </p>
                @endif
            </div>
            @endif

            @if($audit->signed_audit_form_path)
            <div>
                <p class="text-xs text-slate-400 mb-1.5">Signed Audit Format</p>
                @if(Str::endsWith($audit->signed_audit_form_path, '.pdf'))
                <a href="{{ Storage::disk('public')->url($audit->signed_audit_form_path) }}" target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 transition text-sm font-medium">
                    <i class="fa-solid fa-file-pdf text-rose-500"></i> View signed PDF
                </a>
                @else
                <a href="{{ Storage::disk('public')->url($audit->signed_audit_form_path) }}" target="_blank" class="block group">
                    <img src="{{ Storage::disk('public')->url($audit->signed_audit_form_path) }}" alt="Signed audit format"
                         class="rounded-xl border border-slate-200 max-h-56 object-cover group-hover:opacity-90 transition">
                </a>
                @endif
            </div>
            @endif
        </div>
    </div>
    @endif

    <!-- ══════════ Remarks & Recommendation ══════════ -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-comment-medical text-emerald-600"></i> Remarks & Recommendation
            </h3>
        </div>
        <div class="p-6 space-y-5 text-sm">
            @if($audit->other_remarks)
            <div>
                <p class="text-xs text-slate-400 mb-1">Other Remarks</p>
                <p class="text-slate-700 leading-relaxed whitespace-pre-line">{{ $audit->other_remarks }}</p>
            </div>
            @endif
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4">
                <p class="text-xs text-emerald-700 font-medium mb-1">
                    <i class="fa-solid fa-clipboard-check mr-1"></i> Recommendation
                </p>
                <p class="text-slate-700 leading-relaxed whitespace-pre-line">{{ $audit->recommendation }}</p>
            </div>
        </div>
    </div>

</div>

{{-- Location at submission --}}
@include('partials.audit-extras', ['a' => $audit])
@endsection
