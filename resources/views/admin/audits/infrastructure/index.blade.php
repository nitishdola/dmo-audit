@extends('admin.layout.app')
@section('main_content')

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Infrastructure Audits</h1>
            <p class="text-sm text-slate-400 mt-1">All hospital infrastructure audits submitted by DMOs</p>
        </div>
        <p class="text-xs text-slate-400">Last updated <span class="num">{{ now()->format('d M Y, H:i') }}</span></p>
    </div>

    <!-- ── Filters ── -->
    <form method="GET" action="{{ route('admin.audits.infra_audit.index') }}"
          class="flex flex-wrap items-end gap-3 mb-10 p-4 border border-slate-200 rounded-lg bg-slate-50/60">
        @include('admin.audits._mis-filter-note', ['type' => 'infra', 'keep' => ['hospital_id', 'finding']])


        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">DMO</span>
            <select name="dmo_id"
                    class="h-9 w-44 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                           focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
                <option value="">All DMOs</option>
                @foreach ($dmos as $dmo)
                    <option value="{{ $dmo->id }}" @selected(request('dmo_id') == $dmo->id)>{{ $dmo->name }}</option>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Hospital Type</span>
            <select name="hospital_type"
                    class="h-9 w-36 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                           focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
                <option value="">All Types</option>
                @foreach (['Public', 'Private'] as $type)
                    <option value="{{ $type }}" @selected(request('hospital_type') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">AI Banner Check</span>
            <select name="banner_status"
                    class="h-9 w-36 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                           focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
                <option value="">All</option>
                <option value="passed"    @selected(request('banner_status') === 'passed')>Passed</option>
                <option value="failed"    @selected(request('banner_status') === 'failed')>Failed</option>
                <option value="unchecked" @selected(request('banner_status') === 'unchecked')>Not checked</option>
            </select>
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Hospital Name / ID</span>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search…"
                   class="h-9 w-52 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                          focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">From</span>
            <input type="date" name="from" value="{{ request('from') }}"
                   class="h-9 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700 num
                          focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">To</span>
            <input type="date" name="to" value="{{ request('to') }}"
                   class="h-9 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700 num
                          focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
        </label>

        <button type="submit"
                class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-accent-600 text-white text-sm font-medium
                       hover:bg-accent-700 transition cursor-pointer">
            <i class="fa-solid fa-filter text-xs"></i> Apply
        </button>

        @if (request()->hasAny(['dmo_id', 'hospital_type', 'banner_status', 'search', 'from', 'to']))
            <a href="{{ route('admin.audits.infra_audit.index') }}"
               class="h-9 inline-flex items-center px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                Reset
            </a>
        @endif
    </form>

    <!-- ── Summary ── -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-slate-200 border border-slate-200 rounded-lg overflow-hidden mb-12">
        <div class="bg-white p-5 border-t-2 border-med-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">Total Audits</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="bg-white p-5 border-t-2 border-med-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">Private Hospitals</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['private']) }}</p>
        </div>
        <div class="bg-white p-5 border-t-2 border-med-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">AI Banner Failed</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['banner_failed']) }}</p>
        </div>
        <div class="bg-white p-5 border-t-2 border-med-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">Poor Hygiene</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['poor_hygiene']) }}</p>
        </div>
    </section>

    <!-- ── Table ── -->
    <section>
        <div class="border border-slate-200 rounded-lg overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 border-b border-slate-200">
                        <th class="px-5 py-3 font-medium">#</th>
                        <th class="px-5 py-3 font-medium">DMO</th>
                        <th class="px-5 py-3 font-medium">Hospital</th>
                        <th class="px-5 py-3 font-medium hidden sm:table-cell">Type</th>
                        <th class="px-5 py-3 font-medium hidden lg:table-cell">Beds</th>
                        <th class="px-5 py-3 font-medium hidden md:table-cell">AI Banner</th>
                        <th class="px-5 py-3 font-medium hidden lg:table-cell">Hygiene</th>
                        <th class="px-5 py-3 font-medium hidden xl:table-cell">Investigation</th>
                        <th class="px-5 py-3 font-medium text-right">Submitted</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($audits as $audit)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 text-slate-400 num">{{ $audit->id }}</td>
                            <td class="px-5 py-4 font-medium">{{ $audit->submittedBy?->name ?? '—' }}</td>
                            <td class="px-5 py-4">
                                {{ $audit->hospital_name ?? '—' }}
                                @if ($audit->hospital_id)
                                    <span class="block text-xs text-slate-400 num">{{ $audit->hospital_id }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 hidden sm:table-cell">
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $audit->hospital_type === 'Private' ? 'bg-violet-50 text-violet-600' : 'bg-sky-50 text-sky-600' }}">
                                    {{ $audit->hospital_type ?? '—' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-500 hidden lg:table-cell num">{{ $audit->total_beds ?? '—' }}</td>
                            <td class="px-5 py-4 hidden md:table-cell">
                                @if (is_null($audit->ai_banner_pass))
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-500">Not checked</span>
                                @elseif ($audit->ai_banner_pass)
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-emerald-50 text-emerald-600">Passed</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-red-50 text-red-600">Failed</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 hidden lg:table-cell">
                                @php
                                    $hygieneBadge = match ($audit->overall_hygiene) {
                                        'Good'    => 'bg-emerald-50 text-emerald-600',
                                        'Average' => 'bg-amber-50 text-amber-600',
                                        'Poor'    => 'bg-red-50 text-red-600',
                                        default   => 'bg-slate-100 text-slate-500',
                                    };
                                @endphp
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $hygieneBadge }}">
                                    {{ $audit->overall_hygiene ?? '—' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-500 hidden xl:table-cell num text-xs">
                                {{ $audit->investigation_date?->format('d M Y') ?? '—' }}
                            </td>
                            <td class="px-5 py-4 text-slate-400 text-right text-xs num whitespace-nowrap">
                                {{ $audit->created_at?->format('d M Y, H:i') }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.audits.infra_audit.show', $audit->id) }}"
                                   class="text-xs font-medium text-accent-700 hover:underline">View →</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-10 text-center text-sm text-slate-400">
                                No infrastructure audits found. Adjust the filters above to widen the range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $audits->links() }}</div>
    </section>

@stop