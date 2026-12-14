@extends('admin.layout.app')

@section('page_title', $kind === 'dmo' ? 'DMO-wise MIS' : 'Hospital-wise MIS')

@section('main_content')
@php
    $isDmo   = $kind === 'dmo';
    $period  = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
    $tabKeep = array_filter($period + ['dmo_id' => $filters['dmo_id']]);
    $cols    = \App\Services\MisService::CONCLUSION_COLUMNS;
    $concTone = ['Genuine' => 'text-emerald-700', 'Not Genuine' => 'text-red-600', 'Suspicious' => 'text-amber-700'];
@endphp

{{-- ── Title + tabs ── --}}
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">MIS · {{ $isDmo ? 'DMO-wise' : 'Hospital-wise' }}</h1>
        <p class="text-sm text-slate-400 mt-1">
            Audits submitted {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}.
            Click a number to see the audits behind it.
        </p>
    </div>
    <div class="flex items-center gap-2">
        <button type="button" id="mis-expand" class="no-print h-9 inline-flex items-center gap-2 px-3 rounded-md border border-slate-300 bg-white text-sm text-slate-700 hover:bg-slate-50 transition cursor-pointer">
            <i class="fa-solid fa-up-right-and-down-left-from-center text-xs"></i> <span>Expand all</span>
        </button>
        @include('admin._print-button', ['filename' => ($isDmo ? 'MIS-DMO-wise-' : 'MIS-Hospital-wise-') . $from->format('Ymd') . '-' . $to->format('Ymd')])
    </div>
</div>

<div class="no-print flex gap-1 mb-6 border-b border-slate-200 text-sm">
    @foreach (['dmo' => 'DMO-wise', 'hospital' => 'Hospital-wise'] as $k => $label)
        <a href="{{ route('admin.mis.' . $k, $tabKeep) }}"
           class="px-4 py-2 -mb-px border-b-2 transition {{ $kind === $k ? 'border-accent-600 text-accent-700 font-medium' : 'border-transparent text-slate-500 hover:text-slate-800' }}">{{ $label }}</a>
    @endforeach
</div>

{{-- ── Filters ── --}}
<form method="GET" action="{{ route('admin.mis.' . $kind) }}"
      class="no-print flex flex-wrap items-end gap-3 mb-8 p-4 border border-slate-200 rounded-lg bg-slate-50/60">
    <label class="block">
        <span class="block text-xs font-medium text-slate-500 mb-1.5">From</span>
        <input type="date" name="from" value="{{ $from->toDateString() }}"
               class="h-9 px-2.5 rounded-md border border-slate-300 bg-white text-sm num focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
    </label>
    <label class="block">
        <span class="block text-xs font-medium text-slate-500 mb-1.5">To</span>
        <input type="date" name="to" value="{{ $to->toDateString() }}"
               class="h-9 px-2.5 rounded-md border border-slate-300 bg-white text-sm num focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
    </label>
    <label class="block">
        <span class="block text-xs font-medium text-slate-500 mb-1.5">DMO</span>
        <select name="dmo_id" class="h-9 w-52 px-2.5 rounded-md border border-slate-300 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
            <option value="">All DMOs</option>
            @foreach ($dmos as $d)
                <option value="{{ $d->id }}" @selected($filters['dmo_id'] == $d->id)>{{ $d->name }}</option>
            @endforeach
        </select>
    </label>
    @unless ($isDmo)
        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Hospital district</span>
            <select name="district_id" class="h-9 w-48 px-2.5 rounded-md border border-slate-300 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
                <option value="">All districts</option>
                @foreach ($districts as $d)
                    <option value="{{ $d->id }}" @selected($filters['district_id'] == $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Hospital</span>
            <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Name or code"
                   class="h-9 w-52 px-2.5 rounded-md border border-slate-300 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
        </label>
    @endunless
    <button type="submit" class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-accent-600 text-white text-sm font-medium hover:bg-accent-700 transition cursor-pointer">
        <i class="fa-solid fa-filter text-xs"></i> Apply
    </button>
    @if (request()->hasAny(['from', 'to', 'dmo_id', 'district_id', 'search']))
        <a href="{{ route('admin.mis.' . $kind) }}" class="h-9 inline-flex items-center px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">Reset</a>
    @endif
</form>

{{-- ── Table ── --}}
@if ($rows->isEmpty())
    <div class="p-6 border border-slate-200 rounded-lg text-sm text-slate-500 bg-slate-50/60">
        No {{ $isDmo ? 'DMOs' : 'hospitals with audits' }} for this filter.
    </div>
@else
<div class="border border-slate-200 rounded-lg overflow-x-auto bg-white">
    <table class="w-full text-sm" id="mis-table">
        <thead>
            <tr class="text-left text-xs text-slate-400 border-b border-slate-200">
                <th class="px-5 py-3 font-medium">{{ $isDmo ? 'DMO' : 'Hospital' }}</th>
                <th class="px-4 py-3 font-medium text-center">Audits</th>
                @foreach ($cols as $c)
                    <th class="px-4 py-3 font-medium text-center whitespace-nowrap">{{ $c }}</th>
                @endforeach
                <th class="px-4 py-3 font-medium text-center whitespace-nowrap">Critical findings</th>
                @unless ($isDmo)<th class="px-4 py-3 no-print"></th>@endunless
            </tr>
        </thead>

        @foreach ($rows->push($totals) as $i => $r)
            @php $isTotal = $r->name === 'Total' && $r->id === null; @endphp
            <tbody class="{{ $isTotal ? 'border-t-2 border-slate-300 bg-slate-50/80' : 'border-b border-slate-100' }}">
                <tr class="{{ $isTotal ? 'font-semibold' : 'hover:bg-slate-50/70' }} transition">
                    <td class="px-5 py-3">
                        <span class="{{ $isTotal ? 'text-slate-900' : 'font-medium text-slate-800' }}">{{ $r->name }}</span>
                        @if ($r->sub)<span class="block text-[11px] text-slate-400 mt-0.5 font-normal">{{ $r->sub }}</span>@endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if ($r->total)
                            <button type="button" data-toggle="{{ $i }}"
                                    class="mis-toggle num font-semibold text-accent-700 hover:underline cursor-pointer inline-flex items-center gap-1">
                                {{ number_format($r->total) }} <i class="fa-solid fa-chevron-down text-[9px] no-print"></i>
                            </button>
                        @else
                            <span class="num text-slate-300">0</span>
                        @endif
                    </td>
                    @foreach ($cols as $c)
                        @php $cell = $r->conclusions[$c]; @endphp
                        <td class="px-4 py-3 text-center num">
                            @if ($cell->count && $cell->url)
                                <a href="{{ $cell->url }}" class="font-semibold {{ $concTone[$c] }} hover:underline">{{ number_format($cell->count) }}</a>
                            @elseif ($cell->count)
                                <span class="font-semibold {{ $concTone[$c] }}">{{ number_format($cell->count) }}</span>
                            @else
                                <span class="text-slate-300">0</span>
                            @endif
                        </td>
                    @endforeach
                    <td class="px-4 py-3 text-center">
                        @if ($r->critical)
                            <button type="button" data-toggle="{{ $i }}"
                                    class="mis-toggle num inline-flex items-center gap-1 px-2 py-0.5 rounded bg-red-50 text-red-600 font-semibold hover:bg-red-100 cursor-pointer">
                                {{ number_format($r->critical) }} <i class="fa-solid fa-chevron-down text-[9px] no-print"></i>
                            </button>
                        @else
                            <span class="num text-slate-300">0</span>
                        @endif
                    </td>
                    @unless ($isDmo)
                        <td class="px-4 py-3 text-right no-print whitespace-nowrap">
                            @unless ($isTotal)
                                <a href="{{ route('admin.dashboard', $period + ['hospital_id' => $r->id] + array_filter(['dmo_id' => $filters['dmo_id']])) }}"
                                   class="text-xs font-medium text-accent-700 hover:underline">Report →</a>
                            @endunless
                        </td>
                    @endunless
                </tr>

                {{-- Drill-down: audits by type + critical findings --}}
                @if ($r->total)
                    <tr class="mis-detail hidden" data-detail="{{ $i }}">
                        <td colspan="{{ $isDmo ? 6 : 7 }}" class="px-5 pb-4 pt-1">
                            <div class="grid md:grid-cols-2 gap-4 p-4 rounded-lg bg-slate-50 border border-slate-100">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Audits by type</p>
                                    <ul class="space-y-1.5">
                                        @foreach ($r->types as $t)
                                            <li class="flex items-center justify-between gap-3 text-sm">
                                                <span class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full {{ $t->dot }}"></span>{{ $t->label }} Audit</span>
                                                @if ($t->url)
                                                    <a href="{{ $t->url }}" class="num font-semibold text-accent-700 hover:underline">{{ number_format($t->count) }} →</a>
                                                @else
                                                    <span class="num font-semibold">{{ number_format($t->count) }}</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Critical findings</p>
                                    @if ($r->findings->isEmpty())
                                        <p class="text-xs text-emerald-600"><i class="fa-solid fa-check mr-1"></i>None found</p>
                                    @else
                                        <ul class="space-y-1.5">
                                            @foreach ($r->findings as $f)
                                                <li class="flex items-center justify-between gap-3 text-sm">
                                                    <span>{{ $f->label }} <span class="text-[11px] text-slate-400">· {{ $f->type }}</span></span>
                                                    @if ($f->url)
                                                        <a href="{{ $f->url }}" class="num font-semibold text-red-600 hover:underline">{{ number_format($f->count) }} →</a>
                                                    @else
                                                        <span class="num font-semibold text-red-600">{{ number_format($f->count) }}</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @endif
            </tbody>
        @endforeach
    </table>
</div>

@if ($unmatched)
    <p class="mt-3 text-xs text-slate-500">
        <i class="fa-solid fa-circle-info text-slate-400 mr-1"></i>
        Not tied to a listed hospital (not in the table rows, but included in the Total):
        @foreach ($unmatched->types as $type => $n)
            {{ \App\Services\MisService::TYPES[$type]['label'] }} {{ $n }}@if (! $loop->last), @endif
        @endforeach.
        Infrastructure audits are matched by the hospital code or name the DMO typed in.
    </p>
@endif
@endif
@endsection

@section('pageJs')
<script>
(function () {
    const detail = i => document.querySelector(`.mis-detail[data-detail="${i}"]`);
    document.querySelectorAll('.mis-toggle').forEach(btn => btn.addEventListener('click', () => {
        const d = detail(btn.dataset.toggle);
        if (d) d.classList.toggle('hidden');
    }));
    const expand = document.getElementById('mis-expand');
    if (expand) expand.addEventListener('click', () => {
        const rows = [...document.querySelectorAll('.mis-detail')];
        const open = rows.some(r => r.classList.contains('hidden'));
        rows.forEach(r => r.classList.toggle('hidden', !open));
        expand.querySelector('span').textContent = open ? 'Collapse all' : 'Expand all';
    });
})();
</script>
@endsection
