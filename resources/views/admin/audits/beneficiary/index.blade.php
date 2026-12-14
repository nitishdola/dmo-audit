@extends('admin.layout.app')
@section('main_content')

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Home Visit Audits</h1>
            <p class="text-sm text-slate-400 mt-1">All beneficiary home visit audits submitted by DMOs</p>
        </div>
        <p class="text-xs text-slate-400">Last updated <span class="num">{{ now()->format('d M Y, H:i') }}</span></p>
    </div>

    <!-- ── Filters ── -->
    <form method="GET" action="{{ route('admin.audits.beneficiary.index') }}"
          class="flex flex-wrap items-end gap-3 mb-10 p-4 border border-slate-200 rounded-lg bg-slate-50/60">
        @include('admin.audits._mis-filter-note', ['type' => 'home', 'keep' => ['finding']])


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
            <span class="block text-xs font-medium text-slate-500 mb-1.5">District</span>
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
            <span class="block text-xs font-medium text-slate-500 mb-1.5">e-Card Charged</span>
            <select name="ecard_charged"
                    class="h-9 w-32 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                           focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
                <option value="">All</option>
                @foreach (['Yes', 'No', 'NA'] as $option)
                    <option value="{{ $option }}" @selected(request('ecard_charged') === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Name / Family ID / Contact</span>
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

        @if (request()->hasAny(['dmo_id', 'district_id', 'hospital_id', 'ecard_charged', 'search', 'from', 'to']))
            <a href="{{ route('admin.audits.beneficiary.index') }}"
               class="h-9 inline-flex items-center px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                Reset
            </a>
        @endif
    </form>

    <!-- ── Summary ── -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-slate-200 border border-slate-200 rounded-lg overflow-hidden mb-12">
        <div class="bg-white p-5 border-t-2 border-home-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">Total Home Visits</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="bg-white p-5 border-t-2 border-home-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">Charged for e-Card</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['ecard_charged']) }}</p>
        </div>
        <div class="bg-white p-5 border-t-2 border-home-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">Availed Services</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['availed']) }}</p>
        </div>
        <div class="bg-white p-5 border-t-2 border-home-500">
            <p class="text-xs text-slate-600 font-semibold mb-2">Photo Matched</p>
            <p class="num text-2xl font-semibold tracking-tight">{{ number_format($summary['photo_match']) }}</p>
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
                        <th class="px-5 py-3 font-medium">Beneficiary</th>
                        <th class="px-5 py-3 font-medium hidden md:table-cell">Hospital</th>
                        <th class="px-5 py-3 font-medium hidden sm:table-cell">District</th>
                        <th class="px-5 py-3 font-medium hidden lg:table-cell">Members</th>
                        <th class="px-5 py-3 font-medium hidden lg:table-cell">e-Card Charged</th>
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
                                {{ $audit->name ?? '—' }}
                                @if ($audit->pmjay_family_id)
                                    <span class="block text-xs text-slate-400 num">{{ $audit->pmjay_family_id }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500 hidden md:table-cell">{{ $audit->hospital?->name ?? '—' }}</td>
                            <td class="px-5 py-4 text-slate-500 hidden sm:table-cell">{{ $audit->district?->name ?? '—' }}</td>
                            <td class="px-5 py-4 text-slate-500 hidden lg:table-cell num">{{ $audit->members_count }}</td>
                            <td class="px-5 py-4 hidden lg:table-cell">
                                @if ($audit->ecard_charged === 'Yes')
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-red-50 text-red-600">
                                        Yes @if($audit->ecard_charge_amount) · ₹{{ number_format((float) $audit->ecard_charge_amount, 2) }} @endif
                                    </span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-500">{{ $audit->ecard_charged ?: '—' }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-400 text-right text-xs num whitespace-nowrap">
                                {{ $audit->created_at?->format('d M Y, H:i') }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.audits.beneficiary.show', $audit->id) }}"
                                   class="text-xs font-medium text-accent-700 hover:underline">View →</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-10 text-center text-sm text-slate-400">
                                No home visit audits found. Adjust the filters above to widen the range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $audits->links() }}</div>
    </section>

@stop