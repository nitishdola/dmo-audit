@extends('admin.layout.app')
@section('main_content')

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Telephonic Audits</h1>
            <p class="text-sm text-slate-400 mt-1">All telephonic audit observations submitted by DMOs</p>
        </div>
        <p class="text-xs text-slate-400">Last updated <span class="num">{{ now()->format('d M Y, H:i') }}</span></p>
    </div>

    <!-- ── Filters ── -->
    <form method="GET" action="{{ route('admin.audits.telephonic.index') }}"
          class="flex flex-wrap items-end gap-3 mb-10 p-4 border border-slate-200 rounded-lg bg-slate-50/60">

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
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Patient District</span>
            <select name="district_id"
                    class="h-9 w-44 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                           focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
                <option value="">All Districts</option>
                @foreach ($districts as $district)
                    <option value="{{ $district->id }}" @selected(request('district_id') == $district->id)>{{ $district->name }}</option>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Hospital</span>
            <select name="hospital_id"
                    class="h-9 w-52 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                           focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
                <option value="">All Hospitals</option>
                @foreach ($hospitals as $hospital)
                    <option value="{{ $hospital->id }}" @selected(request('hospital_id') == $hospital->id)>{{ $hospital->name }}</option>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Conclusion</span>
            <select name="conclusion_id"
                    class="h-9 w-44 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                           focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
                <option value="">All Conclusions</option>
                @foreach ($conclusions as $conclusion)
                    <option value="{{ $conclusion->id }}" @selected(request('conclusion_id') == $conclusion->id)>
                        {{ $conclusion->name ?? $conclusion->title ?? 'Conclusion #' . $conclusion->id }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Patient / Member ID</span>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search…"
                   class="h-9 w-44 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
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

        @if (request()->hasAny(['dmo_id', 'district_id', 'hospital_id', 'conclusion_id', 'search', 'from', 'to']))
            <a href="{{ route('admin.audits.telephonic.index') }}"
               class="h-9 inline-flex items-center px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                Reset
            </a>
        @endif
    </form>

    <!-- ── Summary ── -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-slate-200 border border-slate-200 rounded-lg overflow-hidden mb-12">
        <div class="bg-white p-5 border-t-2 border-tele-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">Total Submitted</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['total']) }}</p>
        </div>
        @foreach ($conclusions->take(3) as $conclusion)
            <div class="bg-white p-5 border-t-2 border-tele-500">
                <p class="text-xs text-slate-600 font-semibold mb-2">
                    {{ $conclusion->name ?? $conclusion->title ?? 'Conclusion #' . $conclusion->id }}
                </p>
                <p class="num text-2xl font-semibold tracking-tight">
                    {{ number_format($summary['by_conclusion'][$conclusion->id] ?? 0) }}
                </p>
            </div>
        @endforeach
    </section>

    <!-- ── Table ── -->
    <section>
        <div class="border border-slate-200 rounded-lg overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-400 border-b border-slate-200">
                        <th class="px-5 py-3 font-medium">#</th>
                        <th class="px-5 py-3 font-medium">DMO</th>
                        <th class="px-5 py-3 font-medium">Patient</th>
                        <th class="px-5 py-3 font-medium hidden md:table-cell">Hospital</th>
                        <th class="px-5 py-3 font-medium hidden sm:table-cell">District</th>
                        <th class="px-5 py-3 font-medium hidden lg:table-cell">Conclusion</th>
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
                                {{ $audit->pmjay_treatment?->patient_name ?? '—' }}
                                @if ($audit->pmjay_treatment?->member_id)
                                    <span class="block text-xs text-slate-400 num">{{ $audit->pmjay_treatment->member_id }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500 hidden md:table-cell">{{ $audit->pmjay_treatment?->hospital?->name ?? '—' }}</td>
                            <td class="px-5 py-4 text-slate-500 hidden sm:table-cell">{{ $audit->pmjay_treatment?->patientDistrict?->name ?? '—' }}</td>
                            <td class="px-5 py-4 hidden lg:table-cell">
                                @if ($audit->audit_conclusion)
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-tele-50 text-tele-500">
                                        {{ $audit->audit_conclusion->name ?? $audit->audit_conclusion->title ?? '#' . $audit->audit_conclusion->id }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-400 text-right text-xs num whitespace-nowrap">
                                {{ $audit->created_at?->format('d M Y, H:i') }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.audits.telephonic.show', $audit->id) }}"
                                   class="text-xs font-medium text-accent-700 hover:underline">View →</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-slate-400">
                                No telephonic audits found. Adjust the filters above to widen the range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $audits->links() }}</div>
    </section>

@stop