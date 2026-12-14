@extends('admin.layout.app')
@section('main_content')

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Medical Audits</h1>
            <p class="text-sm text-slate-400 mt-1">All medical record audits submitted by DMOs</p>
        </div>
        <p class="text-xs text-slate-400">Last updated <span class="num">{{ now()->format('d M Y, H:i') }}</span></p>
    </div>

    <!-- ── Filters ── -->
    <form method="GET" action="{{ route('admin.audits.medical.index') }}"
          class="flex flex-wrap items-end gap-3 mb-10 p-4 border border-slate-200 rounded-lg bg-slate-50/60">
        @include('admin.audits._mis-filter-note', ['type' => 'medical', 'keep' => ['hospital_id', 'finding']])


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
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Patient / Member / Reg / Case ID</span>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search…"
                   class="h-9 w-56 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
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

        @if (request()->hasAny(['dmo_id', 'district_id', 'search', 'from', 'to']))
            <a href="{{ route('admin.audits.medical.index') }}"
               class="h-9 inline-flex items-center px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                Reset
            </a>
        @endif
    </form>

    <!-- ── Summary ── -->
    <section class="grid grid-cols-3 gap-px bg-slate-200 border border-slate-200 rounded-lg overflow-hidden mb-12">
        <div class="bg-white p-5 border-t-2 border-med-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">Total Audits</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="bg-white p-5 border-t-2 border-med-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">LAMA Cases</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['lama']) }}</p>
        </div>
        <div class="bg-white p-5 border-t-2 border-med-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">Discharge Summary Missing</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['no_discharge']) }}</p>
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
                        <th class="px-5 py-3 font-medium">Patient</th>
                        <th class="px-5 py-3 font-medium hidden md:table-cell">Reg / Case ID</th>
                        <th class="px-5 py-3 font-medium hidden sm:table-cell">District</th>
                        <th class="px-5 py-3 font-medium hidden lg:table-cell">Doctor</th>
                        <th class="px-5 py-3 font-medium hidden lg:table-cell">LAMA</th>
                        <th class="px-5 py-3 font-medium text-right">Submitted</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($audits as $audit)
                        @php $t = $audit->pmjay_treatment; @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 text-slate-400 num">{{ $audit->id }}</td>
                            <td class="px-5 py-4 font-medium">{{ $audit->submittedBy?->name ?? '—' }}</td>
                            <td class="px-5 py-4">
                                {{ $audit->patient_name ?? '—' }}
                                @if ($t?->member_id)
                                    <span class="block text-xs text-slate-400 num">{{ $t->member_id }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500 hidden md:table-cell num text-xs">
                                {{ $t?->registration_id ?? '—' }}
                                @if ($t?->case_id)
                                    <span class="block text-slate-400">{{ $t->case_id }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500 hidden sm:table-cell">{{ $t?->patientDistrict?->name ?? '—' }}</td>
                            <td class="px-5 py-4 text-slate-500 hidden lg:table-cell">{{ $audit->treating_doctor ?? '—' }}</td>
                            <td class="px-5 py-4 hidden lg:table-cell">
                                @if ($audit->lama === 'Yes')
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-600">Yes</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-500">{{ $audit->lama ?: '—' }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-400 text-right text-xs num whitespace-nowrap">
                                {{ $audit->created_at?->format('d M Y, H:i') }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.audits.medical.show', $audit->id) }}"
                                   class="text-xs font-medium text-accent-700 hover:underline">View →</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-10 text-center text-sm text-slate-400">
                                No medical audits found. Adjust the filters above to widen the range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $audits->links() }}</div>
    </section>

@stop