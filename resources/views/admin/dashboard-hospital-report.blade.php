{{-- Hospital-wise audit summary & findings. Included from admin/dashboard.blade.php with $r = HospitalReportService::build() --}}
@php
    $h = $r['hospital'];
    $c = $r['counts'];

    $conclusionTone = fn ($name) => match (strtolower((string) $name)) {
        'genuine'                   => 'bg-emerald-50 text-emerald-700',
        'not genuine'               => 'bg-red-50 text-red-600',
        'out of pocket expenditure' => 'bg-red-50 text-red-600',
        'suspicious'                => 'bg-amber-50 text-amber-700',
        default                     => 'bg-slate-100 text-slate-600',
    };

    // Case-level sections rendered with the same table layout
    $sections = [
        ['key' => 'telephonic', 'title' => 'Telephonic Audits',   'dot' => 'bg-tele-500', 'border' => 'border-tele-500'],
        ['key' => 'live',       'title' => 'Live Audits',         'dot' => 'bg-live-500', 'border' => 'border-live-500'],
        ['key' => 'medical',    'title' => 'Medical Audits',      'dot' => 'bg-med-500',  'border' => 'border-med-500'],
        ['key' => 'field',      'title' => 'Field Audits',        'dot' => 'bg-slate-500','border' => 'border-slate-400'],
        ['key' => 'home',       'title' => 'Home Visits',         'dot' => 'bg-home-500', 'border' => 'border-home-500'],
    ];
    $notAudited = collect($sections)->push(['key' => 'infra', 'title' => 'Infrastructure'])
        ->filter(fn ($s) => $c[$s['key']] === 0)->pluck('title');
@endphp

{{-- ── Hospital header ── --}}
<section class="mb-10 p-6 border border-slate-200 rounded-lg bg-white print-avoid-break">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold text-accent-700 uppercase tracking-wider mb-1">Hospital Audit Report</p>
            <h2 class="text-xl font-semibold tracking-tight">{{ $h->name }}</h2>
            <p class="text-sm text-slate-500 mt-1 flex flex-wrap gap-x-4 gap-y-1">
                @if ($h->hospital_code)<span><i class="fa-solid fa-hashtag text-xs text-slate-400 mr-1"></i>{{ $h->hospital_code }}</span>@endif
                @if ($h->hospital_type)<span><i class="fa-solid fa-building text-xs text-slate-400 mr-1"></i>{{ $h->hospital_type }}</span>@endif
                @if ($h->district)<span><i class="fa-solid fa-location-dot text-xs text-slate-400 mr-1"></i>{{ $h->district->name }}</span>@endif
                <span><i class="fa-regular fa-calendar text-xs text-slate-400 mr-1"></i>{{ $r['from']->format('d M Y') }} – {{ $r['to']->format('d M Y') }}</span>
            </p>
        </div>
        <button type="button" onclick="window.print()"
                class="no-print h-9 inline-flex items-center gap-2 px-3.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700 hover:bg-slate-50 transition cursor-pointer">
            <i class="fa-solid fa-print text-xs"></i> Print / Save PDF
        </button>
    </div>
</section>

{{-- ── Key figures ── --}}
<section class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-px bg-slate-200 border border-slate-200 rounded-lg overflow-hidden mb-10 print-avoid-break">
    @foreach ([
        ['Telephonic', $c['telephonic'], 'border-tele-500'],
        ['Live',       $c['live'],       'border-live-500'],
        ['Medical',    $c['medical'],    'border-med-500'],
        ['Field',      $c['field'],      'border-slate-400'],
        ['Home Visit', $c['home'],       'border-home-500'],
        ['Infrastructure', $c['infra'],  'border-med-500'],
    ] as [$label, $n, $border])
        <div class="bg-white p-5 border-t-2 {{ $border }}">
            <p class="text-xs text-slate-500 font-semibold mb-1.5">{{ $label }}</p>
            <p class="num text-2xl font-semibold tracking-tight {{ $n ? '' : 'text-slate-300' }}">{{ $n }}</p>
        </div>
    @endforeach
    <div class="bg-white p-5 border-t-2 border-slate-800 col-span-2 sm:col-span-1">
        <p class="text-xs text-slate-500 font-semibold mb-1.5">PMJAY cases admitted</p>
        <p class="num text-2xl font-semibold tracking-tight">{{ number_format($r['pmjay']['cases']) }}</p>
        <p class="text-[11px] text-slate-400 mt-0.5">Claims paid <span class="num text-slate-600">₹{{ number_format($r['pmjay']['claim_paid']) }}</span></p>
    </div>
</section>

{{-- ── Key findings ── --}}
<section class="mb-12 print-avoid-break">
    <h3 class="text-sm font-semibold mb-3">Key findings</h3>
    @if ($c['total'] === 0)
        <div class="p-5 border border-slate-200 rounded-lg text-sm text-slate-500 bg-slate-50/60">
            <i class="fa-solid fa-circle-info text-slate-400 mr-1.5"></i>
            No audits were submitted for this hospital in the selected period{{ $selectedDmo ? ' by ' . $selectedDmo->name : '' }}. Try widening the dates.
        </div>
    @elseif (empty($r['keyFindings']))
        <div class="p-5 border border-emerald-200 rounded-lg text-sm text-emerald-700 bg-emerald-50/60">
            <i class="fa-solid fa-circle-check mr-1.5"></i>
            No adverse findings across {{ $c['total'] }} {{ Str::plural('audit', $c['total']) }} in this period.
        </div>
    @else
        <ul class="border border-slate-200 rounded-lg divide-y divide-slate-100 bg-white">
            @foreach ($r['keyFindings'] as $f)
                <li class="px-5 py-3 text-sm flex items-start gap-3">
                    <i class="fa-solid {{ $f['tone'] === 'red' ? 'fa-circle-exclamation text-red-500' : 'fa-triangle-exclamation text-amber-500' }} mt-0.5"></i>
                    <span class="text-slate-700">{{ $f['text'] }}</span>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($c['total'] > 0 && $notAudited->isNotEmpty())
        <p class="mt-3 text-xs text-slate-500">
            <i class="fa-solid fa-circle-minus text-slate-400 mr-1"></i>
            Not audited in this period: <span class="font-medium text-slate-600">{{ $notAudited->implode(', ') }}</span>
        </p>
    @endif
</section>

@include('admin._ai-summary')

{{-- ── Case-level sections ── --}}
@foreach ($sections as $s)
    @php $rows = $r[$s['key']]['rows']; @endphp
    @continue($rows->isEmpty())

    <section class="mb-12">
        <div class="flex items-baseline justify-between mb-4">
            <h3 class="text-sm font-semibold flex items-center gap-2">
                <span class="h-1.5 w-1.5 rounded-full {{ $s['dot'] }}"></span>
                {{ $s['title'] }} <span class="num text-slate-400 font-normal">({{ $rows->count() }})</span>
            </h3>
        </div>

        {{-- Telephonic: conclusion breakdown --}}
        @if ($s['key'] === 'telephonic')
            <div class="flex flex-wrap gap-2 mb-4">
                @foreach ($r['telephonic']['byConclusion'] as $name => $n)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium {{ $conclusionTone($name) }}">
                        {{ $name }} <span class="num">{{ $n }}</span>
                    </span>
                @endforeach
            </div>
        @endif

        {{-- Medical / Field: which checklist items fail most often --}}
        @if (in_array($s['key'], ['medical', 'field']) && $r[$s['key']]['gaps']->isNotEmpty())
            <div class="mb-4 p-4 border border-slate-200 rounded-lg bg-white print-avoid-break">
                <p class="text-xs font-semibold text-slate-500 mb-3">Record-keeping gaps (cases marked “No”)</p>
                <div class="grid sm:grid-cols-2 gap-x-8 gap-y-2">
                    @foreach ($r[$s['key']]['gaps'] as $g)
                        @php $pct = $g->answered ? round($g->no / $g->answered * 100) : 0; @endphp
                        <div class="text-xs">
                            <div class="flex justify-between mb-1">
                                <span class="text-slate-600">{{ $g->label }}</span>
                                <span class="num text-slate-500">{{ $g->no }} / {{ $g->answered }}</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $pct >= 50 ? 'bg-red-500' : 'bg-amber-500' }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="border border-slate-200 rounded-lg overflow-x-auto bg-white">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 border-b border-slate-200">
                        <th class="px-4 py-3 font-medium whitespace-nowrap">Date</th>
                        <th class="px-4 py-3 font-medium">Patient</th>
                        <th class="px-4 py-3 font-medium">{{ $s['key'] === 'telephonic' ? 'Conclusion' : 'Findings' }}</th>
                        <th class="px-4 py-3 font-medium hidden md:table-cell">{{ $s['key'] === 'telephonic' ? 'Observation' : 'Remarks' }}</th>
                        <th class="px-4 py-3 font-medium hidden sm:table-cell">DMO</th>
                        <th class="px-4 py-3 no-print"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as $row)
                        <tr class="align-top hover:bg-slate-50/70 transition print-avoid-break">
                            <td class="px-4 py-3 text-xs text-slate-500 num whitespace-nowrap">{{ $row['at']?->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-slate-700">{{ $row['patient'] ?: '—' }}</span>
                                @if (!empty($row['reg']))<span class="block text-[11px] text-slate-400 num">{{ $row['reg'] }}</span>@endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($s['key'] === 'telephonic')
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $conclusionTone($row['conclusion']) }}">{{ $row['conclusion'] }}</span>
                                @elseif (empty($row['flags']))
                                    <span class="text-xs text-emerald-600"><i class="fa-solid fa-check mr-1"></i>No issues</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($row['flags'] as $flag)
                                            <span class="inline-block px-2 py-0.5 rounded text-xs bg-red-50 text-red-600">{{ $flag }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500 hidden md:table-cell max-w-sm">{{ Str::limit($row['remarks'] ?? '', 220) ?: '—' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500 hidden sm:table-cell whitespace-nowrap">{{ $row['dmo'] }}</td>
                            <td class="px-4 py-3 text-right no-print">
                                <a href="{{ $row['url'] }}" class="text-xs font-medium text-accent-700 hover:underline whitespace-nowrap">View →</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endforeach

{{-- ── Infrastructure ── --}}
@if ($r['infra']['rows']->isNotEmpty())
    <section class="mb-12">
        <h3 class="text-sm font-semibold flex items-center gap-2 mb-4">
            <span class="h-1.5 w-1.5 rounded-full bg-med-500"></span>
            Infrastructure Audits <span class="num text-slate-400 font-normal">({{ $r['infra']['rows']->count() }})</span>
        </h3>
        <div class="grid gap-4">
            @foreach ($r['infra']['rows'] as $row)
                <div class="p-5 border border-slate-200 rounded-lg bg-white print-avoid-break">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                        <p class="text-sm">
                            <span class="font-medium">Inspected {{ \Illuminate\Support\Carbon::parse($row['date'] ?? $row['at'])->format('d M Y') }}</span>
                            <span class="text-slate-400"> · {{ $row['dmo'] }}</span>
                            @if ($row['beds'])<span class="text-slate-400"> · {{ $row['beds'] }} beds</span>@endif
                        </p>
                        <a href="{{ $row['url'] }}" class="no-print text-xs font-medium text-accent-700 hover:underline">View →</a>
                    </div>
                    @if (empty($row['flags']))
                        <p class="text-xs text-emerald-600"><i class="fa-solid fa-check mr-1"></i>No deficiencies recorded</p>
                    @else
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($row['flags'] as $flag)
                                <span class="inline-block px-2 py-0.5 rounded text-xs bg-red-50 text-red-600">{{ $flag }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if ($row['remarks'])
                        <p class="mt-3 text-xs text-slate-500">{{ $row['remarks'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
