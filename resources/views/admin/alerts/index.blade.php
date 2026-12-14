@extends('admin.layout.app')

@section('page_title', 'Alerts · ' . $meta['label'])

@section('pageCss')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.min.css">
@endsection

@section('main_content')
@php

    $types   = \App\Services\AlertService::TYPES;
    $keep    = array_filter([
        'from' => $from->toDateString(), 'to' => $to->toDateString(),
        'dmo_id' => $filters['dmo_id'], 'district_id' => $filters['district_id'], 'hospital_id' => $filters['hospital_id'],
        'with_cases' => $filters['with_cases'] ? null : '0',
    ], fn ($v) => $v !== null && $v !== '');
    $tone    = ['red' => ['bg-red-50 text-red-700 border-red-200', 'bg-red-600'], 'amber' => ['bg-amber-50 text-amber-800 border-amber-200', 'bg-amber-500']];
    $d       = fn ($v) => $v ? $v->format('d M Y') : '—';
    $money   = fn ($v) => is_numeric($v) ? '₹' . number_format((float) $v) : ($v ?: '—');
    $short   = fn ($v, $n = 90) => \Illuminate\Support\Str::limit(trim((string) $v), $n) ?: '—';
    $th      = 'px-4 py-3 font-medium whitespace-nowrap';
    $td      = 'px-4 py-3 align-top';
    $input   = 'h-9 px-2.5 rounded-md border border-slate-300 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600';
@endphp

{{-- ── Title ── --}}
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Alerts</h1>
        <p class="text-sm text-slate-400 mt-1">Fraud and follow-up triggers worked out from audits and PMJAY claims. Click a row to open the audit.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.alerts', ['type' => $type] + $keep + ['export' => 'csv']) }}"
           class="no-print h-9 inline-flex items-center gap-2 px-3 rounded-md border border-slate-300 bg-white text-sm text-slate-700 hover:bg-slate-50 transition">
            <i class="fa-solid fa-file-csv text-xs"></i> Download CSV
        </a>
        @include('admin._print-button', ['filename' => 'Alerts-' . $type . '-' . now()->format('Ymd')])
    </div>
</div>

{{-- ── One tab per trigger ── --}}
<div class="no-print grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 mb-6">
    @foreach ($types as $k => $t)
        @php $on = $k === $type; $n = $counts[$k] ?? 0; @endphp
        <a href="{{ route('admin.alerts', ['type' => $k] + $keep) }}"
           class="block rounded-lg border p-3.5 transition {{ $on ? 'border-accent-600 ring-2 ring-accent-600/20 bg-white' : 'border-slate-200 bg-white hover:border-slate-300' }}">
            <span class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium {{ $on ? 'text-accent-700' : 'text-slate-500' }}">{{ $t['short'] }}</span>
                <span class="h-2 w-2 rounded-full {{ $n ? $tone[$t['tone']][1] : 'bg-slate-200' }}"></span>
            </span>
            <span class="block mt-1.5 text-2xl font-semibold num {{ $n ? 'text-slate-900' : 'text-slate-300' }}">{{ number_format($n) }}</span>
        </a>
    @endforeach
</div>

{{-- ── Filters ── --}}
<form method="GET" action="{{ route('admin.alerts', $type) }}"
      class="no-print flex flex-wrap items-end gap-3 mb-6 p-4 border border-slate-200 rounded-lg bg-slate-50/60">
    <label class="block">
        <span class="block text-xs font-medium text-slate-500 mb-1.5">From</span>
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="{{ $input }} num">
    </label>
    <label class="block">
        <span class="block text-xs font-medium text-slate-500 mb-1.5">To</span>
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="{{ $input }} num">
    </label>
    <label class="block">
        <span class="block text-xs font-medium text-slate-500 mb-1.5">DMO</span>
        <select name="dmo_id" class="{{ $input }} w-48">
            <option value="">All DMOs</option>
            @foreach ($dmos as $x)<option value="{{ $x->id }}" @selected($filters['dmo_id'] == $x->id)>{{ $x->name }}</option>@endforeach
        </select>
    </label>
    <label class="block">
        <span class="block text-xs font-medium text-slate-500 mb-1.5">Hospital district</span>
        <select name="district_id" class="{{ $input }} w-44">
            <option value="">All districts</option>
            @foreach ($districts as $x)<option value="{{ $x->id }}" @selected($filters['district_id'] == $x->id)>{{ $x->name }}</option>@endforeach
        </select>
    </label>
    <label class="block">
        <span class="block text-xs font-medium text-slate-500 mb-1.5">Hospital</span>
        <select name="hospital_id" data-searchable class="{{ $input }} w-64">
            <option value="">All hospitals</option>
            @foreach ($hospitals as $x)<option value="{{ $x->id }}" @selected($filters['hospital_id'] == $x->id)>{{ $x->name }}{{ $x->hospital_code ? ' (' . $x->hospital_code . ')' : '' }}</option>@endforeach
        </select>
    </label>
    @if ($type === 'infra_due')
        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Show</span>
            <select name="with_cases" class="{{ $input }} w-56">
                <option value="1" @selected($filters['with_cases'])>Hospitals with PMJAY cases</option>
                <option value="0" @selected(! $filters['with_cases'])>All hospitals</option>
            </select>
        </label>
    @endif
    <button type="submit" class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-accent-600 text-white text-sm font-medium hover:bg-accent-700 transition cursor-pointer">
        <i class="fa-solid fa-filter text-xs"></i> Apply
    </button>
    @if (request()->hasAny(['from', 'to', 'dmo_id', 'district_id', 'hospital_id', 'with_cases']))
        <a href="{{ route('admin.alerts', $type) }}" class="h-9 inline-flex items-center px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">Reset</a>
    @endif
</form>

{{-- ── Selected trigger ── --}}
<div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
    <div>
        <h2 class="text-lg font-semibold tracking-tight">{{ $meta['label'] }}
            <span class="ml-1 text-sm font-medium px-2 py-0.5 rounded-full border {{ $tone[$meta['tone']][0] }} num">{{ number_format($rows->count()) }}</span>
        </h2>
        <p class="text-sm text-slate-500 mt-0.5">{{ $meta['help'] }}</p>
    </div>
    <p class="text-xs text-slate-400">
        @if ($meta['period'])
            Audits dated {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}
        @else
            As of today · claims counted from the last {{ \App\Services\AlertService::INFRA_DUE_MONTHS }} months (pre-auth date) · date{{ $type === 'infra_due' ? ' and DMO filters' : ' filter' }} not used
        @endif
    </p>
</div>

@if ($rows->isEmpty())
    <div class="p-6 border border-slate-200 rounded-lg text-sm text-slate-500 bg-slate-50/60">No alerts for this filter.</div>
@else
<div class="border border-slate-200 rounded-lg overflow-x-auto bg-white">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs text-slate-400 border-b border-slate-200">
                @switch($type)
                    @case('oop') @case('no_home')
                        <th class="{{ $th }}">Telephonic date</th><th class="{{ $th }}">Case ID</th><th class="{{ $th }}">Hospital</th>
                        <th class="{{ $th }}">DMO</th>
                        @if ($type === 'no_home')<th class="{{ $th }} text-right">Days waiting</th>@else<th class="{{ $th }} text-right">Claim paid</th>@endif
                        <th class="{{ $th }}">Observation</th>
                        @break
                    @case('bed_money')
                        <th class="{{ $th }}">Audit date</th><th class="{{ $th }}">Registration / PMJAY ID</th><th class="{{ $th }}">Hospital</th>
                        <th class="{{ $th }}">DMO</th><th class="{{ $th }} text-right">Amount charged</th><th class="{{ $th }}">Receipt</th><th class="{{ $th }}">Remarks</th>
                        @break
                    @case('not_found')
                        <th class="{{ $th }}">Investigation date</th><th class="{{ $th }}">Hospital</th><th class="{{ $th }}">Address</th>
                        <th class="{{ $th }}">DMO</th><th class="{{ $th }}">Remarks</th>
                        @break
                    @case('infra_due')
                        <th class="{{ $th }}">Hospital</th><th class="{{ $th }}">Last infrastructure audit</th>
                        <th class="{{ $th }} text-right">PMJAY cases (12 months)</th>
                        @break
                    @case('no_ot')
                        <th class="{{ $th }}">Hospital</th><th class="{{ $th }}">Infra audit (no OT)</th><th class="{{ $th }}">DMO</th>
                        <th class="{{ $th }} text-right">Surgical claims (12 months)</th><th class="{{ $th }}">Remarks</th>
                        @break
                @endswitch
                <th class="px-4 py-3 no-print"></th>
            </tr>
        </thead>
        <tbody>
        @foreach ($rows->take(1000) as $r)
            @php $url = $r->url ?? $r->last_url ?? null; @endphp
            <tr class="border-b border-slate-100 hover:bg-slate-50/70 transition">
                @php $hosp = '<span class="font-medium text-slate-800">' . e($r->hospital ?: '—') . '</span>'
                    . '<span class="block text-[11px] text-slate-400 mt-0.5">' . e(collect([$r->hospital_code ?? null, $r->district ?? null])->filter()->implode(' · ')) . '</span>'; @endphp
                @switch($type)
                    @case('oop') @case('no_home')
                        <td class="{{ $td }} num whitespace-nowrap">{{ $d($r->date) }}</td>
                        <td class="{{ $td }} num text-xs whitespace-nowrap">{{ $r->case_id ?: '—' }}</td>
                        <td class="{{ $td }}">{!! $hosp !!}</td>
                        <td class="{{ $td }} whitespace-nowrap">{{ $r->dmo ?: '—' }}</td>
                        @if ($type === 'no_home')
                            <td class="{{ $td }} num text-right font-semibold {{ $r->days_open > 15 ? 'text-red-600' : 'text-amber-700' }}">{{ $r->days_open }}</td>
                        @else
                            <td class="{{ $td }} num text-right">{{ $money($r->amount_claim_paid) }}</td>
                        @endif
                        <td class="{{ $td }} text-slate-600" title="{{ $r->observation }}">{{ $short($r->observation) }}</td>
                        @break
                    @case('bed_money')
                        <td class="{{ $td }} num whitespace-nowrap">{{ $d($r->date) }}</td>
                        <td class="{{ $td }} num text-xs">{{ $r->registration_number ?: '—' }}@if ($r->pmjay_id)<span class="block text-slate-400">{{ $r->pmjay_id }}</span>@endif</td>
                        <td class="{{ $td }}">{!! $hosp !!}</td>
                        <td class="{{ $td }} whitespace-nowrap">{{ $r->dmo ?: '—' }}</td>
                        <td class="{{ $td }} num text-right font-semibold text-red-600">{{ $money($r->money_charged_amount) }}</td>
                        <td class="{{ $td }}">{{ $r->receipt_available ?: '—' }}</td>
                        <td class="{{ $td }} text-slate-600" title="{{ $r->other_remarks }}">{{ $short($r->other_remarks, 70) }}</td>
                        @break
                    @case('not_found')
                        <td class="{{ $td }} num whitespace-nowrap">{{ $d($r->date) }}</td>
                        <td class="{{ $td }}">{!! $hosp !!}@unless ($r->h)<span class="block text-[11px] text-amber-700">Not matched to Hospitals list</span>@endunless</td>
                        <td class="{{ $td }} text-slate-600">{{ $short($r->hospital_address, 80) }}</td>
                        <td class="{{ $td }} whitespace-nowrap">{{ $r->dmo ?: '—' }}</td>
                        <td class="{{ $td }} text-slate-600" title="{{ $r->hospital_existence_remarks }}">{{ $short($r->hospital_existence_remarks, 80) }}</td>
                        @break
                    @case('infra_due')
                        <td class="{{ $td }}">{!! $hosp !!}</td>
                        <td class="{{ $td }}">
                            @if ($r->last_date)
                                <span class="num">{{ $d($r->last_date) }}</span>
                                <span class="block text-[11px] text-slate-400">{{ $r->months_since }} months ago{{ $r->last_dmo ? ' · ' . $r->last_dmo : '' }}</span>
                            @else
                                <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200">Never audited</span>
                            @endif
                        </td>
                        <td class="{{ $td }} num text-right font-semibold">{{ number_format($r->cases) }}</td>
                        @break
                    @case('no_ot')
                        <td class="{{ $td }}">{!! $hosp !!}</td>
                        <td class="{{ $td }} num whitespace-nowrap">{{ $d($r->date) }}</td>
                        <td class="{{ $td }} whitespace-nowrap">{{ $r->dmo ?: '—' }}</td>
                        <td class="{{ $td }} num text-right font-semibold text-red-600">{{ number_format($r->surgical_cases) }}</td>
                        <td class="{{ $td }} text-slate-600" title="{{ $r->remarks }}">{{ $short($r->remarks, 70) }}</td>
                        @break
                @endswitch
                <td class="{{ $td }} no-print text-right whitespace-nowrap">
                    @if ($url)
                        <a href="{{ $url }}" class="text-xs font-medium text-accent-700 hover:underline">{{ $type === 'infra_due' ? 'Last audit' : 'Open audit' }} →</a>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@if ($rows->count() > 1000)
    <p class="mt-3 text-xs text-slate-500">Showing the first 1,000 of {{ number_format($rows->count()) }}. Use filters or Download CSV for the full list.</p>
@endif
@endif

@if ($type === 'no_ot')
    <p class="mt-4 text-xs text-slate-400">Surgical claims = PMJAY cases whose procedure code starts with "{{ \App\Services\AlertService::SURGICAL_CODE_PREFIX }}" (surgical specialties). Only the hospital's latest infrastructure audit is used.</p>
@elseif ($type === 'infra_due' || $type === 'not_found')
    <p class="mt-4 text-xs text-slate-400">Infrastructure audits are matched to the Hospitals list by hospital name, or else by hospital code, as typed in the audit.</p>
@endif
@endsection

@section('pageJs')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
<script>
    document.querySelectorAll('select[data-searchable]').forEach(function (el) {
        if (typeof TomSelect === 'undefined') return;   // CDN blocked → keep the normal dropdown
        new TomSelect(el, { wrapperClass: 'ts-wrapper filter-select', allowEmptyOption: true, maxOptions: null, plugins: ['dropdown_input'] });
    });
</script>
@endsection
