@extends('admin.layout.app')
@section('main_content')

    @php $t = $audit->pmjay_treatment; @endphp

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h1 class="text-2xl font-semibold tracking-tight">Telephonic Audit <span class="num text-slate-400">#{{ $audit->id }}</span></h1>
                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-tele-50 text-tele-500">Telephonic</span>
            </div>
            <p class="text-sm text-slate-400">
                Submitted by <span class="text-slate-600 font-medium">{{ $audit->submittedBy?->name ?? '—' }}</span>
                · <span class="num">{{ $audit->created_at?->format('d M Y, H:i') }}</span>
            </p>
        </div>
        <div class="flex items-center gap-2">
            @include('admin._print-button', ['filename' => 'Telephonic-Audit-' . $audit->id])
            <a href="{{ route('admin.audits.telephonic.index') }}"
               class="no-print h-9 inline-flex items-center gap-2 px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                ← Back to all Telephonic Audits
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

        {{-- ── Left: treatment / case details ── --}}
        <div class="xl:col-span-2 space-y-8">
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">PMJAY Case Details</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ([
                        'Patient Name'      => $t?->patient_name,
                        'Member ID'         => $t?->member_id,
                        'Registration ID'   => $t?->registration_id,
                        'Case ID'           => $t?->case_id,
                        'Beneficiary Mobile'=> $t?->ben_mobile_no,
                        'Address'           => $t?->address,
                        'Patient District'  => $t?->patientDistrict?->name,
                        'Hospital'          => $t?->hospital?->name,
                        'Procedure Code'    => $t?->procedure_code,
                        'Procedure Details' => $t?->procedure_details,
                        'Category'          => $t?->category_details,
                        'Case Status'       => $t?->case_status,
                        'Admission'         => $t?->admission_dt,
                        'Discharge'         => $t?->discharge_dt,
                    ] as $label => $value)
                        <div class="grid grid-cols-3 gap-4 px-5 py-3">
                            <dt class="text-slate-400">{{ $label }}</dt>
                            <dd class="col-span-2 text-slate-700">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Pre-auth Approved</dt>
                        <dd class="col-span-2 text-slate-700 num">
                            {{ $t?->amount_preauth_approved ? '₹' . number_format((float) $t->amount_preauth_approved, 2) : '—' }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-3 gap-4 px-5 py-3">
                        <dt class="text-slate-400">Claim Paid</dt>
                        <dd class="col-span-2 text-slate-700 num">
                            {{ $t?->amount_claim_paid ? '₹' . number_format((float) $t->amount_claim_paid, 2) : '—' }}
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        {{-- ── Right: audit outcome ── --}}
        <div class="space-y-8">
            <section class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/60">
                    <h2 class="text-sm font-semibold">Audit Outcome</h2>
                </div>
                <div class="p-5 space-y-4 text-sm">
                    <div>
                        <p class="text-xs text-slate-400 mb-1">Conclusion</p>
                        @if ($audit->audit_conclusion)
                            <span class="inline-block px-2.5 py-1 rounded text-xs font-medium bg-tele-50 text-tele-500">
                                {{ $audit->audit_conclusion->name ?? $audit->audit_conclusion->title ?? '#' . $audit->audit_conclusion->id }}
                            </span>
                        @else
                            <p class="text-slate-400">—</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 mb-1">Observation</p>
                        <p class="text-slate-700 whitespace-pre-line">{{ $audit->observation ?: '—' }}</p>
                    </div>
                </div>
            </section>
        </div>
    </div>

@stop