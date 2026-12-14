{{-- resources/views/dmo/audits/live/view_all.blade.php --}}
@extends('dmo.layout.layout')

@section('main_title')

<div class="flex items-center gap-2 text-sm text-slate-400 mb-5">
    <a href="{{ route('dmo.dashboard') }}" class="hover:text-emerald-600">
        <i class="fas fa-arrow-left mr-1 text-xs"></i> Back to Dashboard
    </a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-600">Live Audits</span>
</div>

<div class="flex flex-wrap items-center justify-between gap-4 mb-7">
    <div>
        <h2 class="text-2xl md:text-3xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <i class="fa-solid fa-bolt text-emerald-600 text-2xl"></i>
            Live Audits
        </h2>
        <p class="text-sm text-slate-500 mt-1">Independent on-the-spot audits conducted by you</p>
    </div>

    <a href="{{ route('dmo.audits.live_audit.create') }}"
       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-md hover:shadow-lg transition">
        <i class="fas fa-bolt"></i>
        Conduct Live Audit
    </a>
</div>
@endsection

@section('main_content')

@include('dmo.audits._filters', ['type' => 'live', 'route' => 'dmo.audits.live_audit.all', 'total' => $audits->total()])


<div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-xs font-medium border-b border-slate-200">
                <tr>
                    <th class="px-6 py-4 text-left">Patient</th>
                    <th class="px-6 py-4 text-left">Contact No</th>
                    <th class="px-6 py-4 text-left">Hospital</th>
                    <th class="px-6 py-4 text-left">District</th>
                    <th class="px-6 py-4 text-left">Treatment</th>
                    <th class="px-6 py-4 text-left">AI Check</th>
                    <th class="px-6 py-4 text-left">Audit Date</th>
                    <th class="px-6 py-4 text-left">View Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($audits as $audit)
                <tr class="hover:bg-slate-50/60 transition">
                    <td class="px-6 py-4 font-medium text-slate-800">
                        {{ $audit->patient_name }}
                        @if($audit->pmjay_id)
                            <br><span class="text-xs italic text-slate-500">{{ $audit->pmjay_id }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-slate-600">{{ $audit->contact_number }}</td>
                    <td class="px-6 py-4 text-slate-600">{{ $audit->hospital->name ?? $audit->hospital_name ?? '—' }}</td>
                    <td class="px-6 py-4 text-slate-600">{{ $audit->district->name ?? '—' }}</td>
                    <td class="px-6 py-4 text-slate-600">{{ $audit->treatment_type ?? '—' }}</td>
                    <td class="px-6 py-4">
                        @if($audit->aiPassed())
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fa-solid fa-circle-check text-[10px]"></i> Passed
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                <i class="fa-solid fa-triangle-exclamation text-[10px]"></i> Review
                            </span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-slate-600">{{ $audit->created_at->format('d M Y, h:i A') }}</td>
                    <td class="px-6 py-4">
                        <a href="{{ route('dmo.audits.live_audit.show', $audit->id) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium
                                  bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition">
                            <i class="fa-solid fa-eye text-[10px]"></i> View
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-6 py-10 text-center text-slate-400 text-sm">
                        No live audits conducted yet.
                        <a href="{{ route('dmo.audits.live_audit.create') }}" class="text-emerald-600 hover:underline font-medium">Conduct your first live audit</a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($audits->hasPages())
    <div class="px-6 py-4 border-t border-slate-100">
        {{ $audits->links() }}
    </div>
    @endif
</div>
@endsection
