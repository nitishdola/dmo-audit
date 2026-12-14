@extends('admin.layout.app')

@section('page_title', $report ? $report['hospital']->name . ' · Hospital Report' : 'Dashboard')

@section('pageCss')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.min.css">
<style>
    /* Searchable filter dropdowns (Tom Select) — match the other filter inputs */
    .ts-wrapper.filter-select { padding: 0 !important; border: 0 !important; height: auto !important; background: transparent !important; }
    .ts-wrapper.filter-select .ts-control {
        min-height: 2.25rem; padding: 0.375rem 2rem 0.375rem 0.625rem; border: 1px solid #cbd5e1; border-radius: 0.375rem;
        font-size: 0.875rem; color: #334155; box-shadow: none; background-color: #fff; cursor: pointer;
    }
    .ts-wrapper.filter-select.focus .ts-control { border-color: #2f6f5a; box-shadow: 0 0 0 3px rgb(47 111 90 / 0.2); }
    .ts-wrapper.filter-select, .ts-wrapper.filter-select .ts-control, .ts-wrapper.filter-select :focus { outline: none !important; }
    .ts-wrapper.filter-select .ts-dropdown { min-width: 100%; width: max-content; max-width: min(28rem, calc(100vw - 2rem)); }
    .ts-dropdown .dropdown-input { border: 1px solid #cbd5e1; border-radius: 0.375rem; margin: 0.375rem; width: calc(100% - 0.75rem); padding: 0.375rem 0.625rem; }
    .ts-dropdown .dropdown-input:focus { outline: none; border-color: #2f6f5a; box-shadow: 0 0 0 3px rgb(47 111 90 / 0.2); }
    .ts-wrapper.filter-select .ts-control > input { font-size: 0.875rem; }
    .ts-wrapper.filter-select .ts-control .item { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; }
    .ts-dropdown { font-size: 0.875rem; border-color: #cbd5e1; border-radius: 0.375rem; box-shadow: 0 10px 25px -5px rgb(15 23 42 / 0.12); z-index: 30; }
    .ts-dropdown .ts-dropdown-content { max-height: 320px; }
    .ts-dropdown .optgroup-header { font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: #94a3b8; padding-top: 0.5rem; }
    .ts-dropdown .active { background-color: #f0f7f4; color: #275c4b; }
    .ts-dropdown .selected { font-weight: 600; }
    .ts-dropdown .highlight { background: #fde68a; border-radius: 2px; }
    .ts-dropdown .no-results { color: #94a3b8; }
    @media print { .ts-dropdown { display: none !important; } }
</style>
<style>
    @media print {
        header, footer, .backdrop, .no-print { display: none !important; }
        main { padding-top: 0 !important; animation: none !important; }
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .print-avoid-break { break-inside: avoid; }
        a { text-decoration: none !important; color: inherit !important; }
    }
</style>
@endsection

@section('main_content')
    <!-- Page title -->
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Overview</h1>
            <p class="text-sm text-slate-400 mt-1">
                Audit activity
                @if ($report) at <span class="text-slate-600 font-medium">{{ $report['hospital']->name }}</span> @endif
                @if ($selectedDmo) by <span class="text-slate-600 font-medium">{{ $selectedDmo->name }}</span> @endif
                · Period {{ $from->format('Y-m-d') }} To {{ $to->format('Y-m-d') }}
            </p>
        </div>
        <p class="text-xs text-slate-400">Last updated <span class="num">{{ now()->format('d M Y, H:i') }}</span></p>
    </div>

    <!-- ── Filters ── -->
    <form method="GET" action="/admin/dashboard"
            class="no-print flex flex-wrap items-end gap-3 mb-12 p-4 border border-slate-200 rounded-lg bg-slate-50/60">

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">DMO</span>
            <select name="dmo_id" data-searchable placeholder="Search…"
                    class="h-9 w-48 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                            focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
                <option value="">All DMOs</option>
                @foreach ($dmos as $dmo)
                    <option value="{{ $dmo->id }}" @selected(request('dmo_id') == $dmo->id)>
                        {{ $dmo->name }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Hospital</span>
            <select name="hospital_id" data-searchable placeholder="Search…"
                    class="h-9 w-72 max-w-full px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                            focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
                <option value="">All hospitals (overview)</option>
                @foreach ($hospitals as $districtName => $group)
                    <optgroup label="{{ $districtName }}">
                        @foreach ($group as $h)
                            <option value="{{ $h->id }}" @selected(request('hospital_id') == $h->id)>
                                {{ $h->name }}@if ($h->hospital_code) ({{ $h->hospital_code }})@endif
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">From</span>
            <input type="date" name="from" value="{{ $from->format('Y-m-d') }}"
                    class="h-9 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700 num
                            focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">To</span>
            <input type="date" name="to" value="{{ $to->format('Y-m-d') }}"
                    class="h-9 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700 num
                            focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
        </label>

        <button type="submit"
                class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-accent-600 text-white text-sm font-medium
                        hover:bg-accent-700 transition cursor-pointer">
            <i class="fa-solid fa-filter text-xs"></i> {{ request('hospital_id') ? 'Generate report' : 'Apply' }}
        </button>

        @if (request()->hasAny(['dmo_id', 'hospital_id', 'from', 'to']))
            <a href="/admin/dashboard"
                class="h-9 inline-flex items-center px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                Reset
            </a>
        @endif
    </form>

    @if ($report)
        @include('admin.dashboard-hospital-report', ['r' => $report])
    @else
    <!-- ── Key figures ── -->
    <section class="grid grid-cols-2 lg:grid-cols-5 gap-px bg-slate-200 border border-slate-200 rounded-lg overflow-hidden mb-16">

        <div class="bg-white p-6 border-t-2 border-live-500">
            <p class="text-xs text-slate-600 font-semibold mb-2 flex items-center gap-2">
                <span class="h-1.5 w-1.5 rounded-full bg-live-500"></span> Live Audits
            </p>
            <p class="num text-3xl font-semibold tracking-tight">
                <a href="{{ route('admin.audits.live.index') }}">
                    {{ number_format($stats['live']) }}
                </a>
            </p>
            <p class="text-xs text-slate-400 mt-1">Out of Pocket Expenditure <span class="num text-slate-600">{{ $stats['live_oop'] }}</span></p>
        </div>

        <div class="bg-white p-6 border-t-2 border-tele-500">
            <p class="text-xs text-slate-600 font-semibold mb-2 flex items-center gap-2">
                <span class="h-1.5 w-1.5 rounded-full bg-tele-500"></span> Telephonic Audits
            </p>
            <p class="num text-3xl font-semibold tracking-tight">
                <a href="{{ route('admin.audits.telephonic.index') }}">
                    {{ number_format($stats['telephonic']) }}
                </a>
            </p>
        </div>

        <div class="bg-white p-6 border-t-2 border-med-500">
            <p class="text-xs text-slate-600 font-semibold mb-2 flex items-center gap-2">
                <span class="h-1.5 w-1.5 rounded-full bg-med-500"></span> Medical Audit
            </p>
            <p class="num text-3xl font-semibold tracking-tight">
                <a href="{{ route('admin.audits.medical.index') }}">
                    {{ number_format($stats['medical']) }}
                </a>
            </p>
        </div>

        <div class="bg-white p-6 border-t-2 border-home-500">
            <p class="text-xs text-slate-600 font-semibold mb-2 flex items-center gap-2">
                <span class="h-1.5 w-1.5 rounded-full bg-home-500"></span> Home Visit
            </p>
            <p class="num text-3xl font-semibold tracking-tight">
                <a href="{{ route('admin.audits.beneficiary.index') }}">
                    {{ number_format($stats['home']) }}
                </a>
            </p>
            <p class="text-xs text-slate-400 mt-1">Charged against e-Card Creation <span class="num text-slate-600">{{ $stats['home_ecard'] }}</span></p>
        </div>


        <div class="bg-white p-6 border-t-2 border-med-500">
            <p class="text-xs text-slate-600 font-semibold mb-2 flex items-center gap-2">
                <span class="h-1.5 w-1.5 rounded-full bg-med-500"></span> Infrastructure Audits
            </p>
            <p class="num text-3xl font-semibold tracking-tight">
                <a href="{{ route('admin.audits.infra_audit.index') }}">    
                    {{ $stats['infra'] }}
                </a>
            </p>
        </div>
    </section>

    <!-- ── DMO-wise audit progress: cases provided vs audits conducted ── -->
    @php
        $pctCell = function (int $done, int $cases) {
            $pct  = $cases ? round($done / $cases * 100, 1) : null;
            $tone = $pct === null ? 'bg-slate-200' : ($pct >= 75 ? 'bg-emerald-500' : ($pct >= 40 ? 'bg-amber-500' : 'bg-red-500'));
            return [$pct, $tone];
        };
    @endphp
    <section class="mb-16">
        <div class="mb-6">
            <h2 class="text-sm font-semibold mb-1">DMO-wise audit progress</h2>
            <p class="text-xs text-slate-400">
                Cases provided = PMJAY records uploaded {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }} whose patient district is assigned to the DMO.
                Audits = submitted by the DMO in the same period (as in the cards above). Live audits are not assigned, so they are excluded.
            </p>
        </div>

        @if ($dmoProgress->isEmpty())
            <div class="p-5 border border-slate-200 rounded-lg text-sm text-slate-500 bg-slate-50/60">
                No DMO has districts assigned{{ $selectedDmo ? ' (' . $selectedDmo->name . ')' : '' }}.
                <a href="{{ route('admin.dmos.index') }}" class="text-accent-700 font-medium hover:underline">Assign districts →</a>
            </div>
        @else
            <div class="border border-slate-200 rounded-lg overflow-x-auto bg-white">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 border-b border-slate-200">
                            <th class="px-5 py-3 font-medium">DMO</th>
                            <th class="px-5 py-3 font-medium text-right whitespace-nowrap">Cases provided</th>
                            <th class="px-5 py-3 font-medium min-w-40"><span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-tele-500"></span>Telephonic</span></th>
                            <th class="px-5 py-3 font-medium min-w-40"><span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-med-500"></span>Medical</span></th>
                            <th class="px-5 py-3 font-medium min-w-40"><span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-home-500"></span>Home Visit</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dmoProgress as $p)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5">
                                    <span class="font-medium text-slate-800">{{ $p->dmo }}</span>
                                    <span class="block text-[11px] text-slate-400 mt-0.5">
                                        {{ $p->districts->isNotEmpty() ? $p->districts->implode(', ') : 'No districts assigned' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right num font-semibold">{{ number_format($p->cases) }}</td>
                                @foreach (['telephonic', 'medical', 'home'] as $k)
                                    @php [$pct] = $pctCell($p->$k, $p->cases); @endphp
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-baseline justify-between gap-2">
                                            <span class="num font-semibold">{{ number_format($p->$k) }}</span>
                                            <span class="num text-xs font-semibold {{ $pct === null ? 'text-slate-300' : 'text-slate-700' }}">{{ $pct === null ? '—' : $pct . '%' }}</span>
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @include('admin._ai-summary')

    <!-- ── Recent submissions ── -->

    <a href="{{ route('admin.dmos.create') }}"
        class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-accent-600 text-white text-sm font-medium hover:bg-accent-700 transition">
            <i class="fa-solid fa-user-plus text-xs"></i> Add DMO
        </a>
    <section>
        <div class="flex items-baseline justify-between mb-6">
            <div>
                <h2 class="text-sm font-semibold mb-1">Recent submissions</h2>
                <p class="text-xs text-slate-400">Latest audits submitted by DMOs</p>
            </div>
            <a href="/admin/audits/telephonic" class="text-xs font-medium text-accent-700 hover:underline">View all →</a>
        </div>

        <div class="border border-slate-200 rounded-lg overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 border-b border-slate-200">
                        <th class="px-5 py-3 font-medium">DMO</th>
                        <th class="px-5 py-3 font-medium">Audit Type</th>
                        <th class="px-5 py-3 font-medium hidden md:table-cell">Hospital</th>
                        <th class="px-5 py-3 font-medium hidden sm:table-cell">District</th>
                        <th class="px-5 py-3 font-medium hidden lg:table-cell">Doctor</th>
                        <th class="px-5 py-3 font-medium text-right">Submitted</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recent as $row)
                        @php
                            $badge = match ($row['type']) {
                                'Live'       => 'bg-live-50 text-live-500',
                                'Telephonic' => 'bg-tele-50 text-tele-500',
                                'Medical'    => 'bg-med-50 text-med-500',
                                'Home Visit' => 'bg-home-50 text-home-500',
                                default      => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 font-medium">{{ $row['dmo'] }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $badge }}">{{ $row['type'] }}</span>
                            </td>
                            <td class="px-5 py-4 text-slate-500 hidden md:table-cell">{{ $row['hospital'] }}</td>
                            <td class="px-5 py-4 text-slate-500 hidden sm:table-cell">{{ $row['district'] }}</td>
                            <td class="px-5 py-4 text-slate-500 hidden lg:table-cell">{{ $row['doctor'] }}</td>
                            <td class="px-5 py-4 text-slate-400 text-right text-xs num">{{ $row['at']?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">
                                No submissions for this period. Adjust the filters above to widen the range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- ── District coverage ── -->
    <section class="mt-16">
        <div class="flex items-baseline justify-between mb-6">
            <div>
                <h2 class="text-sm font-semibold mb-1">District coverage</h2>
                <p class="text-xs text-slate-400">
                    Audit activity per district for the selected period
                    @if ($selectedDmo) (filtered to {{ $selectedDmo->name }}) @endif
                </p>
            </div>
            @if ($uncoveredDistricts->isNotEmpty())
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-red-50 text-red-600 text-xs font-medium">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    {{ $uncoveredDistricts->count() }} {{ Str::plural('district', $uncoveredDistricts->count()) }} with no audits
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-600 text-xs font-medium">
                    <i class="fa-solid fa-circle-check"></i> All districts covered
                </span>
            @endif
        </div>

        {{-- Callout listing fully uncovered districts --}}
        @if ($uncoveredDistricts->isNotEmpty())
            <div class="mb-6 p-4 border border-red-200 bg-red-50/50 rounded-lg">
                <p class="text-xs font-semibold text-red-700 mb-1.5">No audits conducted this period in:</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($uncoveredDistricts as $d)
                        <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-white border border-red-200 text-red-600">
                            {{ $d->name }}
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="border border-slate-200 rounded-lg overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 border-b border-slate-200">
                        <th class="px-5 py-3 font-medium">District</th>
                        <th class="px-5 py-3 font-medium text-center">Total Records</th>
                        <th class="px-5 py-3 font-medium text-center">Telephonic</th>
                        <th class="px-5 py-3 font-medium text-center">Live</th>
                        <th class="px-5 py-3 font-medium text-center">Medical</th>
                        <th class="px-5 py-3 font-medium text-center hidden sm:table-cell">Total</th>
                        <th class="px-5 py-3 font-medium hidden md:table-cell">Gaps</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($coverage as $row)
                        <tr class="hover:bg-slate-50/70 transition {{ $row->missing_count === 3 ? 'bg-red-50/30' : '' }}">
                            <td class="px-5 py-3.5 font-medium">{{ $row->name }}</td>
                            <td class="px-5 py-3.5 text-center num text-slate-600">{{ number_format($row->records) }}</td>

                            @foreach (['telephonic' => 'tele', 'live' => 'live', 'medical' => 'med'] as $field => $color)
                                <td class="px-5 py-3.5 text-center">
                                    @if ($row->{$field} > 0)
                                        <span class="num inline-block min-w-8 px-2 py-0.5 rounded text-xs font-medium bg-{{ $color }}-50 text-{{ $color }}-500">
                                            {{ $row->{$field} }}
                                        </span>
                                    @else
                                        <span class="num inline-block min-w-8 px-2 py-0.5 rounded text-xs font-medium bg-red-50 text-red-500">0</span>
                                    @endif
                                </td>
                            @endforeach

                            <td class="px-5 py-3.5 text-center hidden sm:table-cell num font-medium">{{ $row->total }}</td>
                            <td class="px-5 py-3.5 hidden md:table-cell">
                                @if ($row->missing->isEmpty())
                                    <span class="text-xs text-emerald-600"><i class="fa-solid fa-check mr-1"></i>Complete</span>
                                @else
                                    <span class="text-xs text-slate-500">Missing: {{ $row->missing->implode(', ') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @endif
@stop

@section('pageJs')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
<script>
    // Make the DMO and Hospital filters searchable (type to filter; hospital also matches code & district)
    document.querySelectorAll('select[data-searchable]').forEach(function (el) {
        if (typeof TomSelect === 'undefined') return;   // CDN blocked → keep the normal dropdown
        // Remember each option's group label (hospital → district) so it can be searched too
        var groupOf = {};
        el.querySelectorAll('optgroup > option').forEach(function (o) { groupOf[o.value] = o.parentElement.label; });

        var ts = new TomSelect(el, {
            wrapperClass: 'ts-wrapper filter-select',
            allowEmptyOption: true,
            maxOptions: null,
            searchField: ['text', 'group'],
            lockOptgroupOrder: true,
            plugins: ['dropdown_input'],
            render: {
                no_results: function () { return '<div class="no-results px-3 py-2">No matches</div>'; },
            },
        });
        Object.keys(ts.options).forEach(function (v) { ts.options[v].group = groupOf[v] || ''; });
    });
</script>
@endsection
