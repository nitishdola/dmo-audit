@extends('admin.layout.app')
@section('main_content')

    @php
        $ynBadge = fn ($v) => match ($v) {
            'Yes'   => 'bg-emerald-50 text-emerald-600',
            'No'    => 'bg-red-50 text-red-600',
            default => 'bg-slate-100 text-slate-500',
        };

        // Renders a Yes/No/NA row with optional remarks
        // [field => label], remarks column assumed "{field}_remarks" unless overridden
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h1 class="text-2xl font-semibold tracking-tight">Infrastructure Audit <span class="num text-slate-400">#{{ $audit->id }}</span></h1>
                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-med-50 text-med-500">Infrastructure</span>
                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $audit->hospital_type === 'Private' ? 'bg-violet-50 text-violet-600' : 'bg-sky-50 text-sky-600' }}">
                    {{ $audit->hospital_type }}
                </span>
            </div>
            <p class="text-sm text-slate-400">
                Submitted by <span class="text-slate-600 font-medium">{{ $audit->submittedBy?->name ?? '—' }}</span>
                · Investigated <span class="num">{{ $audit->investigation_date?->format('d M Y') ?? '—' }}</span>
                · Submitted <span class="num">{{ $audit->created_at?->format('d M Y, H:i') }}</span>
            </p>
        </div>
        <div class="flex items-center gap-2">
            @include('admin._print-button', ['filename' => 'Infrastructure-Audit-' . $audit->id])
            <a href="{{ route('admin.audits.infra_audit.index') }}"
               class="no-print h-9 inline-flex items-center gap-2 px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                ← Back to all Infrastructure Audits
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

        {{-- ══════════ LEFT ══════════ --}}
        <div class="xl:col-span-2 space-y-8">

            {{-- ── A. Hospital Details ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Hospital Details</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ([
                        'Hospital Name'               => $audit->hospital_name,
                        'Hospital ID'                 => $audit->hospital_id,
                        'Address'                     => $audit->hospital_address,
                        'PMJAY Beneficiaries (TMS)'   => $audit->pmjay_beneficiaries_tms,
                        'PMJAY Beneficiaries (Actual)'=> $audit->pmjay_beneficiaries_actual,
                    ] as $label => $value)
                        <div class="grid grid-cols-3 gap-4 px-5 py-3">
                            <dt class="text-slate-400">{{ $label }}</dt>
                            <dd class="col-span-2 text-slate-700">{{ $value ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            {{-- ── B1. Existence & Registration ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Existence &amp; Registration</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ([
                        ['hospital_existence', 'Hospital Exists at Address'],
                        ['dghs_registered',    'DGHS Registered'],
                    ] as [$field, $label])
                        <div class="grid grid-cols-3 gap-4 px-5 py-3">
                            <dt class="text-slate-400">{{ $label }}</dt>
                            <dd class="col-span-2">
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->{$field}) }}">
                                    {{ $audit->{$field} ?: '—' }}
                                </span>
                                @if ($audit->{$field . '_remarks'})
                                    <p class="text-slate-500 mt-1 text-xs">{{ $audit->{$field . '_remarks'} }}</p>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Hospital Response</dt>
                        <dd class="col-span-2">
                            @php
                                $respBadge = match ($audit->hospital_response) {
                                    'Co-operative'     => 'bg-emerald-50 text-emerald-600',
                                    'Non Co-operative' => 'bg-red-50 text-red-600',
                                    'Indifferent'      => 'bg-amber-50 text-amber-600',
                                    default            => 'bg-slate-100 text-slate-500',
                                };
                            @endphp
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $respBadge }}">
                                {{ $audit->hospital_response ?: '—' }}
                            </span>
                            @if ($audit->hospital_response_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $audit->hospital_response_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- ── B2. Branding & Kiosk ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">PMJAY Branding &amp; Kiosk</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">PMAM Kiosk Available</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->pmam_kiosk_available) }}">
                                {{ $audit->pmam_kiosk_available ?: '—' }}
                            </span>
                            @if ($audit->pmam_kiosk_location)
                                <span class="text-slate-500 ml-2 text-xs">{{ $audit->pmam_kiosk_location }}</span>
                            @endif
                            @if ($audit->pmam_kiosk_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $audit->pmam_kiosk_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Promo Boards Displayed</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->promo_boards_displayed) }}">
                                {{ $audit->promo_boards_displayed ?: '—' }}
                            </span>
                            @if ($audit->promo_boards_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $audit->promo_boards_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- ── B3. Beds, HDU, ICU, OT ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Beds &amp; Critical Care</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Beds</dt>
                        <dd class="col-span-2 text-slate-700 num">
                            Total: {{ $audit->total_beds ?? '—' }} · General Ward: {{ $audit->general_ward_beds ?? '—' }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Bed Distance Adequate</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->bed_distance_adequate) }}">
                                {{ $audit->bed_distance_adequate ?: '—' }}
                            </span>
                            @if ($audit->bed_distance_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $audit->bed_distance_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">HDU</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->hdu_available) }}">
                                {{ $audit->hdu_available ?: '—' }}
                            </span>
                            @if ($audit->hdu_beds)
                                <span class="text-slate-500 ml-2 text-xs num">{{ $audit->hdu_beds }} beds</span>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">ICU</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->icu_available) }}">
                                {{ $audit->icu_available ?: '—' }}
                            </span>
                            @if ($audit->icu_beds)
                                <span class="text-slate-500 ml-2 text-xs num">{{ $audit->icu_beds }} beds</span>
                            @endif
                            @if ($audit->icu_well_equipped)
                                <span class="text-slate-500 ml-2 text-xs">Well equipped: {{ $audit->icu_well_equipped }}</span>
                            @endif
                            @if (!empty($audit->icu_equipment))
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    @foreach ($audit->icu_equipment as $item => $status)
                                        <span class="inline-block px-2 py-0.5 rounded text-xs {{ $status === 'Yes' ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $item }}: {{ $status }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                            @if ($audit->icu_equipment_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $audit->icu_equipment_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Operation Theatre</dt>
                        <dd class="col-span-2 space-y-1.5">
                            <div>
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->ot_available) }}">
                                    {{ $audit->ot_available ?: '—' }}
                                </span>
                                @if ($audit->ot_count)
                                    <span class="text-slate-500 ml-2 text-xs num">{{ $audit->ot_count }} OT(s) · {{ $audit->ot_tables ?? '—' }} table(s)</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-1.5 text-xs">
                                @foreach ([
                                    'Sterilization' => $audit->ot_sterilization,
                                    'Lighting'      => $audit->ot_lighting,
                                    'AC'            => $audit->ot_ac,
                                    'Well Equipped' => $audit->ot_well_equipped,
                                ] as $l => $v)
                                    <span class="inline-block px-2 py-0.5 rounded {{ $ynBadge($v) }}">{{ $l }}: {{ $v ?: '—' }}</span>
                                @endforeach
                            </div>
                            @if (!empty($audit->ot_equipment))
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($audit->ot_equipment as $item => $status)
                                        <span class="inline-block px-2 py-0.5 rounded text-xs {{ $status === 'Yes' ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $item }}: {{ $status }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                            @foreach ([$audit->ot_sterilization_remarks, $audit->ot_equipment_remarks] as $r)
                                @if ($r) <p class="text-slate-500 text-xs">{{ $r }}</p> @endif
                            @endforeach
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- ── B4. Diagnostics & Hygiene ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Diagnostics &amp; Hygiene</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Pathology / Diagnostics</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-600">
                                {{ $audit->pathology_diagnostics ?: '—' }}
                            </span>
                            @if ($audit->pathology_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $audit->pathology_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Biomedical Waste Disposal</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->biomedical_waste) }}">
                                {{ $audit->biomedical_waste ?: '—' }}
                            </span>
                            @if ($audit->biomedical_waste_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $audit->biomedical_waste_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Overall Hygiene</dt>
                        <dd class="col-span-2">
                            @php
                                $hygieneBadge = match ($audit->overall_hygiene) {
                                    'Good'    => 'bg-emerald-50 text-emerald-600',
                                    'Average' => 'bg-amber-50 text-amber-600',
                                    'Poor'    => 'bg-red-50 text-red-600',
                                    default   => 'bg-slate-100 text-slate-500',
                                };
                            @endphp
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $hygieneBadge }}">
                                {{ $audit->overall_hygiene ?: '—' }}
                            </span>
                            @if ($audit->overall_hygiene_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $audit->overall_hygiene_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                    @if ($audit->infra_other_remarks)
                        <div class="grid grid-cols-3 gap-4 px-5 py-3">
                            <dt class="text-slate-400">Other Infra Remarks</dt>
                            <dd class="col-span-2 text-slate-700 whitespace-pre-line">{{ $audit->infra_other_remarks }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            {{-- ── C. Human Resource ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Human Resource</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ([
                        ['pmam_available',        'PMAM Available',         'pmam_available_remarks'],
                        ['onduty_doctors',        'On-duty Doctors',        'onduty_doctors_remarks'],
                        ['adequate_nurses',       'Adequate Nurses',        'adequate_nurses_remarks'],
                        ['nurses_qualified',      'Nurses Qualified',       'nurses_qualified_remarks'],
                        ['technicians_available', 'Technicians Available',  null],
                        ['pharmacists_available', 'Pharmacists Available',  null],
                        ['specialists_available', 'Specialists Available',  'specialists_remarks'],
                    ] as [$field, $label, $remarksField])
                        <div class="grid grid-cols-3 gap-4 px-5 py-3">
                            <dt class="text-slate-400">{{ $label }}</dt>
                            <dd class="col-span-2">
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->{$field}) }}">
                                    {{ $audit->{$field} ?: '—' }}
                                </span>
                                @if ($field === 'onduty_doctors' && !empty($audit->onduty_doctor_types))
                                    <div class="flex flex-wrap gap-1.5 mt-2">
                                        @foreach ($audit->onduty_doctor_types as $type => $status)
                                            <span class="inline-block px-2 py-0.5 rounded text-xs {{ $status === 'Yes' ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                                                {{ $type }}: {{ $status }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($remarksField && $audit->{$remarksField})
                                    <p class="text-slate-500 mt-1 text-xs">{{ $audit->{$remarksField} }}</p>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                    @if ($audit->hr_other_remarks)
                        <div class="grid grid-cols-3 gap-4 px-5 py-3">
                            <dt class="text-slate-400">Other HR Remarks</dt>
                            <dd class="col-span-2 text-slate-700 whitespace-pre-line">{{ $audit->hr_other_remarks }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        </div>

        {{-- ══════════ RIGHT: AI banner + files ══════════ --}}
        <div class="space-y-8">

            {{-- ── AI Banner Verification ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60 flex items-center justify-between">
                    <h2 class="text-sm font-semibold">AI Banner Verification</h2>
                    @php
                        $bannerBadge = match (true) {
                            is_null($audit->ai_banner_pass) => 'bg-slate-100 text-slate-500',
                            $audit->ai_banner_pass          => 'bg-emerald-50 text-emerald-600',
                            default                         => 'bg-red-50 text-red-600',
                        };
                    @endphp
                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $bannerBadge }}">
                        {{ $audit->ai_banner_status }}
                    </span>
                </div>
                <div class="p-5">
                    @if ($audit->banner_photo_url)
                        <a href="{{ $audit->banner_photo_url }}" target="_blank" class="block group">
                            <img src="{{ $audit->banner_photo_url }}" alt="PMJAY banner photo"
                                 class="w-full rounded-md border border-slate-200 group-hover:opacity-90 transition">
                        </a>
                    @else
                        <p class="text-sm text-slate-400 text-center py-4">No banner photo uploaded.</p>
                    @endif

                    <dl class="mt-4 divide-y divide-slate-100 text-sm border-t border-slate-100">
                        @foreach ([
                            'PMJAY Branding Detected' => $audit->ai_pmjay_branding,
                            'Banner Clearly Visible'  => $audit->ai_banner_visible,
                        ] as $label => $flag)
                            <div class="flex items-center justify-between py-2.5">
                                <dt class="text-slate-400 text-xs">{{ $label }}</dt>
                                <dd>
                                    @if (is_null($flag))
                                        <span class="text-slate-400 text-xs">—</span>
                                    @elseif ($flag)
                                        <i class="fa-solid fa-circle-check text-emerald-500"></i>
                                    @else
                                        <i class="fa-solid fa-circle-xmark text-red-400"></i>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>

                    @if ($audit->ai_banner_summary)
                        <p class="text-xs text-slate-600 mt-3">{{ $audit->ai_banner_summary }}</p>
                    @endif
                    @if ($audit->banner_remarks)
                        <p class="text-xs text-slate-500 mt-2"><span class="text-slate-400">DMO remarks:</span> {{ $audit->banner_remarks }}</p>
                    @endif
                </div>
            </section>

            {{-- ── Additional Files ── --}}
            @if (!empty($audit->additional_file_paths))
                <section class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                        <h2 class="text-sm font-semibold">Additional Files <span class="num text-slate-400">({{ count($audit->additional_file_paths) }})</span></h2>
                    </div>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($audit->additional_file_paths as $i => $path)
                            <li class="flex items-center justify-between px-5 py-3">
                                <span class="text-slate-700 flex items-center gap-2">
                                    <i class="fa-solid fa-paperclip text-slate-300 text-xs"></i>
                                    {{ $audit->additional_file_names[$i] ?? basename($path) }}
                                </span>
                                <a href="{{ asset('storage/' . $path) }}" target="_blank"
                                   class="text-xs font-medium text-accent-700 hover:underline">Open →</a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>


{{-- Location at submission + hospital authority --}}
@include('partials.audit-extras', ['a' => $audit, 'authority' => true])
@stop