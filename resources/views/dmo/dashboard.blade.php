@extends('dmo.layout.layout')

@section('main_title')
<div class="flex flex-wrap items-center justify-between gap-3 mb-7">
    <div>
        <h2 class="text-2xl md:text-3xl font-semibold text-slate-800 tracking-tight">
            Audit &amp; field overview
        </h2>
        <p class="text-sm text-slate-500 mt-1">
            Real-time completion metrics · PMJAY Assam district dashboard
        </p>
    </div>
    <div class="flex items-center gap-3">
    <a href="{{ route('dmo.audits.live_audit.create') }}"
       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-md hover:shadow-lg transition">
        <i class="fas fa-bolt"></i>
        Conduct Live Audit
    </a>

    <a href="{{ route('dmo.audits.infra-audit.create') }}"
       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-md hover:shadow-lg transition">
        <i class="fas fa-building"></i>
        Infrastructure Audit
    </a>
</div>
</div>
@endsection

@section('main_content')

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 lg:gap-8 mb-10">

    {{-- ── 1. Total Assigned ── --}}
    <div class="bg-white rounded-3xl border border-slate-200/70 p-6 shadow-sm hover:shadow-md transition">
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Data</span>
                <a href="{{ route('dmo.audits.all') }}"
                   class="mt-2 inline-flex items-center gap-2 text-lg font-semibold text-indigo-600 hover:text-emerald-600 transition">
                    View All Data Shared <i class="fas fa-arrow-right text-sm"></i>
                </a>
            </div>
            <div class="h-12 w-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-clipboard-list"></i>
            </div>
        </div>
        
    </div>

    {{-- ── 2. Telephonic Audit ── --}}
    <div class="bg-white rounded-3xl border border-slate-200/70 p-6 shadow-sm hover:shadow-md transition">
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Telephonic Audit</span>
                <div class="text-3xl font-bold text-slate-800 mt-1 flex items-baseline gap-2">
                    <a href="{{ route('dmo.audits.telephonic.all') }}" class="hover:text-emerald-600 transition">
                        {{ $telephonic_audits }}
                    </a>
                    <span class="text-sm font-normal text-slate-400 ml-1">calls</span>
                </div>
            </div>
            <div class="h-12 w-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-phone-alt"></i>
            </div>
        </div>
        
       
    </div>

    {{-- ── 3. Field Visits ── --}}
    <div class="bg-white rounded-3xl border border-slate-200/70 p-6 shadow-sm hover:shadow-md transition">
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Medical Audits</span>
                <div class="text-3xl font-bold text-slate-800 mt-1 flex items-baseline gap-2">
                    <a href="{{ route('dmo.audits.medical.all') }}" class="hover:text-amber-600 transition">
    {{ $medical_audits }}
</a>
                    <span class="text-sm font-normal text-slate-400 ml-1">Audits</span>
                </div>
            </div>
            <div class="h-12 w-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-people-arrows"></i>
            </div>
        </div>
        
        
    </div>

    {{-- ── 4. beneficiary_audits Audits ── --}}
    <div class="bg-white rounded-3xl border border-violet-200/70 p-6 shadow-sm hover:shadow-md transition relative overflow-hidden">
        {{-- subtle background accent --}}
        <div class="absolute inset-0 bg-gradient-to-br from-violet-50/60 to-transparent pointer-events-none rounded-3xl"></div>

        <div class="relative flex items-start justify-between">
            <div>
                <span class="text-xs font-semibold text-violet-400 uppercase tracking-wider"> Home Visits</span>
                <div class="text-3xl font-bold text-slate-800 mt-1 flex items-baseline gap-2">
                    <a href="{{ route('dmo.audits.beneficiary_audit.all') }}" class="hover:text-violet-600 transition">
                        {{ $beneficiary_audits }}
                    </a>
                    <span class="text-sm font-normal text-slate-400 ml-1">conducted</span>
                </div>
            </div>
            <div class="h-12 w-12 rounded-2xl bg-violet-100 text-violet-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-hospital-user"></i>
            </div>
        </div>

       
    </div>

    <div class="bg-white rounded-3xl border border-violet-200/70 p-6 shadow-sm hover:shadow-md transition relative overflow-hidden">
        {{-- subtle background accent --}}
        <div class="absolute inset-0 bg-gradient-to-br from-violet-50/60 to-transparent pointer-events-none rounded-3xl"></div>

        <div class="relative flex items-start justify-between">
            <div>
                <span class="text-xs font-semibold text-violet-400 uppercase tracking-wider"> Live Audits</span>
                <div class="text-3xl font-bold text-slate-800 mt-1 flex items-baseline gap-2">
                    <a href="{{ route('dmo.audits.live_audit.all') }}" class="hover:text-violet-600 transition">
                        {{ $live_audits }}
                    </a>
                    <span class="text-sm font-normal text-slate-400 ml-1">conducted</span>
                </div>
            </div>
            <div class="h-12 w-12 rounded-2xl bg-violet-100 text-violet-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-hospital-user"></i>
            </div>
        </div>

       
    </div>


    <div class="bg-white rounded-3xl border border-violet-200/70 p-6 shadow-sm hover:shadow-md transition relative overflow-hidden">
        {{-- subtle background accent --}}
        <div class="absolute inset-0 bg-linear-to-br from-violet-50/60 to-transparent pointer-events-none rounded-3xl"></div>

        <div class="relative flex items-start justify-between">
            <div>
                <span class="text-xs font-semibold text-violet-400 uppercase tracking-wider"> Infrastructure Audits</span>
                <div class="text-3xl font-bold text-slate-800 mt-1 flex items-baseline gap-2">
                    <a href="{{ route('dmo.audits.infra-audit.index') }}" class="hover:text-violet-600 transition">
                       {{ $infrastructureAudits }}
                    </a>
                    <span class="text-sm font-normal text-slate-400 ml-1">conducted</span>
                </div>
            </div>
            <div class="h-12 w-12 rounded-2xl bg-violet-100 text-blue-800 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-hospital"></i>
            </div>
        </div>
       
    </div>

</div>


{{-- ── My drafts (Save as draft) ── --}}
@php
    $myDrafts = \App\Models\AuditDraft::where('user_id', auth()->id())->latest('updated_at')->get();
    $draftCases = \App\Models\PmjayTreatment::whereIn('id', $myDrafts->whereIn('form', ['medical', 'home'])->pluck('draft_key')->filter(fn ($k) => ctype_digit((string) $k)))
        ->get(['id', 'patient_name', 'registration_id'])->keyBy('id');
@endphp
@if ($myDrafts->isNotEmpty())
<div class="bg-white rounded-3xl border border-amber-200/80 p-6 shadow-sm mb-10">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-base font-semibold text-slate-800 flex items-center gap-2">
            <i class="fas fa-file-pen text-amber-500"></i> My drafts
            <span class="text-xs font-medium text-slate-400">({{ $myDrafts->count() }})</span>
        </h3>
        <span class="text-xs text-slate-400">Saved answers only. Add photos and attachments before submitting.</span>
    </div>
    <ul class="divide-y divide-slate-100">
        @foreach ($myDrafts as $d)
            @php $case = $draftCases[$d->draft_key] ?? null; @endphp
            <li class="py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-700">
                        {{ \App\Models\AuditDraft::FORMS[$d->form] ?? $d->form }}
                        @if ($case) <span class="font-normal text-slate-500">· {{ $case->patient_name }} ({{ $case->registration_id }})</span>
                        @elseif (!empty($d->data['hospital_name'])) <span class="font-normal text-slate-500">· {{ $d->data['hospital_name'] }}</span>
                        @elseif (!empty($d->data['patient_name'])) <span class="font-normal text-slate-500">· {{ $d->data['patient_name'] }}</span>
                        @endif
                    </p>
                    <p class="text-xs text-slate-400 mt-0.5">Saved {{ $d->updated_at->format('d M Y, h:i A') }} · {{ count($d->data ?? []) }} answers</p>
                </div>
                <a href="{{ $d->resumeUrl() }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold transition">
                    Continue <i class="fas fa-arrow-right text-[10px]"></i>
                </a>
            </li>
        @endforeach
    </ul>
</div>
@endif
@endsection
