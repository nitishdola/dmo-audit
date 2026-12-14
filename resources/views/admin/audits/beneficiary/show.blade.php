@extends('admin.layout.app')
@section('main_content')

    @php
        $ynBadge = fn ($v) => match ($v) {
            'Yes'   => 'bg-emerald-50 text-emerald-600',
            'No'    => 'bg-red-50 text-red-600',
            default => 'bg-slate-100 text-slate-500',
        };
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h1 class="text-2xl font-semibold tracking-tight">Home Visit Audit <span class="num text-slate-400">#{{ $audit->id }}</span></h1>
                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-home-50 text-home-500">Home Visit</span>
            </div>
            <p class="text-sm text-slate-400">
                Submitted by <span class="text-slate-600 font-medium">{{ $audit->submittedBy?->name ?? '—' }}</span>
                · <span class="num">{{ $audit->created_at?->format('d M Y, H:i') }}</span>
            </p>
        </div>
        <div class="flex items-center gap-2">
            @include('admin._print-button', ['filename' => 'Home-Visit-Audit-' . $audit->id])
            <a href="{{ route('admin.audits.beneficiary.index') }}"
               class="no-print h-9 inline-flex items-center gap-2 px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                ← Back to all Home Visit Audits
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

        {{-- ══════════ LEFT ══════════ --}}
        <div class="xl:col-span-2 space-y-8">

            {{-- ── Beneficiary Details ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Beneficiary Details</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ([
                        'Name'            => $audit->name,
                        'Guardian Name'   => $audit->guardian_name,
                        'PMJAY Family ID' => $audit->pmjay_family_id,
                        'Contact No.'     => $audit->contact_no,
                        'Address'         => $audit->address,
                        'District'        => $audit->district?->name,
                        'State'           => $audit->state,
                        'PIN Code'        => $audit->pin_code,
                    ] as $label => $value)
                        <div class="grid grid-cols-3 gap-4 px-5 py-3">
                            <dt class="text-slate-400">{{ $label }}</dt>
                            <dd class="col-span-2 text-slate-700">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            {{-- ── e-Card ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">e-Card</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">e-Card Made At</dt>
                        <dd class="col-span-2 text-slate-700">{{ $audit->ecard_made_at ?: '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Charged for e-Card</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $audit->ecard_charged === 'Yes' ? 'bg-red-50 text-red-600' : $ynBadge($audit->ecard_charged) }}">
                                {{ $audit->ecard_charged ?: '—' }}
                            </span>
                            @if ($audit->ecard_charged === 'Yes' && $audit->ecard_charge_amount)
                                <span class="num text-slate-700 font-medium ml-2">₹{{ number_format((float) $audit->ecard_charge_amount, 2) }}</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- ── Hospitalisation & Treatment ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Hospitalisation &amp; Treatment</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Availed Services</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->availed_services) }}">
                                {{ $audit->availed_services ?: '—' }}
                            </span>
                        </dd>
                    </div>
                    @foreach ([
                        'Hospital'          => $audit->hospital?->name,
                        'Symptoms'          => $audit->symptoms,
                        'Admission Date'    => $audit->admission_date,
                        'Discharge Date'    => $audit->discharge_date,
                        'Days Hospitalized' => $audit->days_hospitalized,
                        'Treatment Given'   => $audit->treatment_given,
                    ] as $label => $value)
                        <div class="grid grid-cols-3 gap-4 px-5 py-3">
                            <dt class="text-slate-400">{{ $label }}</dt>
                            <dd class="col-span-2 text-slate-700">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Free Food Provided</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->free_food) }}">
                                {{ $audit->free_food ?: '—' }}
                            </span>
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Surgery Scar</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->surgery_scar) }}">
                                {{ $audit->surgery_scar ?: '—' }}
                            </span>
                            @if ($audit->surgery_scar_remarks)
                                <p class="text-slate-500 mt-1 text-xs">{{ $audit->surgery_scar_remarks }}</p>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Photo Match</dt>
                        <dd class="col-span-2">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $ynBadge($audit->photo_match) }}">
                                {{ $audit->photo_match ?: '—' }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- ── Family Members ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Family Members <span class="num text-slate-400">({{ $audit->members->count() }})</span></h2>
                </div>
                @if ($audit->members->isNotEmpty())
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-slate-400 border-b border-slate-200">
                                <th class="px-5 py-2.5 font-medium">Name</th>
                                <th class="px-5 py-2.5 font-medium">PMJAY ID</th>
                                <th class="px-5 py-2.5 font-medium">Gender</th>
                                <th class="px-5 py-2.5 font-medium">Age</th>
                                <th class="px-5 py-2.5 font-medium">Relationship</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($audit->members->sortBy('sort_order') as $member)
                                <tr>
                                    <td class="px-5 py-3">{{ $member->name ?: '—' }}</td>
                                    <td class="px-5 py-3 text-slate-500 num text-xs">{{ $member->pmjay_id_number ?: '—' }}</td>
                                    <td class="px-5 py-3 text-slate-500">{{ $member->gender ?: '—' }}</td>
                                    <td class="px-5 py-3 text-slate-500 num">{{ $member->age ?? '—' }}</td>
                                    <td class="px-5 py-3 text-slate-500">{{ $member->relationship ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="px-5 py-6 text-sm text-slate-400 text-center">No family members recorded.</p>
                @endif
            </section>
        </div>

        {{-- ══════════ RIGHT ══════════ --}}
        <div class="space-y-8">

            {{-- ── Outcome ── --}}
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Auditor's Assessment</h2>
                </div>
                <div class="p-5 space-y-4 text-sm">
                    <div>
                        <p class="text-xs text-slate-400 mb-1">Recommendation</p>
                        <p class="text-slate-700 whitespace-pre-line">{{ $audit->recommendation ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 mb-1">Other Remarks</p>
                        <p class="text-slate-700 whitespace-pre-line">{{ $audit->other_remarks ?: '—' }}</p>
                    </div>
                </div>
            </section>

            {{-- ── Linked PMJAY Case ── --}}
            @if ($audit->pmjay_treatment)
                <section class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                        <h2 class="text-sm font-semibold">Linked PMJAY Case</h2>
                    </div>
                    <dl class="divide-y divide-slate-100 text-sm">
                        @foreach ([
                            'Registration ID' => $audit->pmjay_treatment->registration_id,
                            'Case ID'         => $audit->pmjay_treatment->case_id,
                            'Member ID'       => $audit->pmjay_treatment->member_id,
                        ] as $label => $value)
                            <div class="px-5 py-3">
                                <dt class="text-xs text-slate-400 mb-0.5">{{ $label }}</dt>
                                <dd class="text-slate-700 num">{{ $value ?: '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif
        </div>
    </div>


{{-- Location at submission --}}
@include('partials.audit-extras', ['a' => $audit])
@stop