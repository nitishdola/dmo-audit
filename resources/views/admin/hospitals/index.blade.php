@extends('admin.layout.app')
@section('main_content')

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Hospitals</h1>
            <p class="text-sm text-slate-400 mt-1">
                <span class="num">{{ $hospitals->total() }}</span> {{ Str::plural('hospital', $hospitals->total()) }}
            </p>
        </div>
        <a href="{{ route('admin.hospitals.create') }}"
           class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-accent-600 text-white text-sm font-medium
                  hover:bg-accent-700 transition">
            <i class="fa-solid fa-plus text-xs"></i> Add Hospital
        </a>
    </div>

    @if (session('status'))
        <div class="mb-6 p-3 border border-emerald-200 bg-emerald-50/60 rounded-lg text-xs text-emerald-700">
            {{ session('status') }}
        </div>
    @endif

    <!-- ── Filters ── -->
    <form method="GET" action="{{ route('admin.hospitals.index') }}"
          class="flex flex-wrap items-end gap-3 mb-8 p-4 border border-slate-200 rounded-lg bg-slate-50/60">

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Search</span>
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Name or code…"
                   class="h-9 w-56 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                          focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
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
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Type</span>
            <select name="hospital_type"
                    class="h-9 w-32 px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                           focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
                <option value="">All</option>
                @foreach ($types as $type)
                    <option value="{{ $type }}" @selected(request('hospital_type') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </label>

        <div class="flex items-center gap-3">
            <button type="submit"
                    class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-slate-900 text-white text-sm font-medium
                           hover:bg-slate-700 transition cursor-pointer">
                <i class="fa-solid fa-filter text-xs"></i> Filter
            </button>
            @if (request()->hasAny(['search', 'district_id', 'hospital_type']))
                <a href="{{ route('admin.hospitals.index') }}" class="text-sm text-slate-500 hover:text-slate-800">Reset</a>
            @endif
        </div>
    </form>

    <div class="border border-slate-200 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-400 border-b border-slate-200">
                    <th class="px-5 py-3 font-medium">Name</th>
                    <th class="px-5 py-3 font-medium">Code</th>
                    <th class="px-5 py-3 font-medium hidden sm:table-cell">Type</th>
                    <th class="px-5 py-3 font-medium">District</th>
                    <th class="px-5 py-3 font-medium hidden md:table-cell text-right">Treatments</th>
                    <th class="px-5 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($hospitals as $hospital)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="px-5 py-4 font-medium">{{ $hospital->name }}</td>
                        <td class="px-5 py-4 text-slate-500 num">{{ $hospital->hospital_code }}</td>
                        <td class="px-5 py-4 hidden sm:table-cell">
                            @if ($hospital->hospital_type === 'Public')
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-sky-50 text-sky-700">Public</span>
                            @elseif ($hospital->hospital_type === 'Private')
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-700">Private</span>
                            @else
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-500">
                                    {{ $hospital->hospital_type ?: '—' }}
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-slate-600">{{ $hospital->district?->name ?? '—' }}</td>
                        <td class="px-5 py-4 hidden md:table-cell text-right text-slate-500 num">{{ number_format($hospital->treatments_count) }}</td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            <a href="{{ route('admin.hospitals.edit', $hospital) }}"
                               class="text-xs font-medium text-accent-700 hover:underline">
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">
                            @if (request()->hasAny(['search', 'district_id', 'hospital_type']))
                                No hospitals match these filters.
                            @else
                                No hospitals yet. <a href="{{ route('admin.hospitals.create') }}" class="text-accent-700 hover:underline">Add one</a> to get started.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $hospitals->links() }}</div>

@stop
