@extends('admin.layout.app')
@section('main_content')

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">DMOs &amp; Districts</h1>
            <p class="text-sm text-slate-400 mt-1">
                <span class="num">{{ $dmos->count() }}</span> {{ Str::plural('District Medical Officer', $dmos->count()) }}
                · use <span class="text-slate-600 font-medium">Assign districts</span> to assign or re-assign
            </p>
        </div>
        <a href="{{ route('admin.dmos.create') }}"
           class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-accent-600 text-white text-sm font-medium
                  hover:bg-accent-700 transition">
            <i class="fa-solid fa-user-plus text-xs"></i> Add DMO
        </a>
    </div>

    @if (session('status'))
        <div class="mb-6 p-3 border border-emerald-200 bg-emerald-50/60 rounded-lg text-xs text-emerald-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($unassignedDistricts->isNotEmpty())
        <div class="mb-6 p-4 border border-red-200 bg-red-50/50 rounded-lg">
            <p class="text-xs font-semibold text-red-700 mb-1.5">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                {{ $unassignedDistricts->count() }} {{ Str::plural('district', $unassignedDistricts->count()) }} with no DMO assigned:
            </p>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($unassignedDistricts as $name)
                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-white border border-red-200 text-red-600">{{ $name }}</span>
                @endforeach
            </div>
        </div>
    @endif

    <div class="border border-slate-200 rounded-lg overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-400 border-b border-slate-200">
                    <th class="px-5 py-3 font-medium">Name</th>
                    <th class="px-5 py-3 font-medium">Mobile</th>
                    <th class="px-5 py-3 font-medium hidden sm:table-cell">Verified</th>
                    <th class="px-5 py-3 font-medium hidden sm:table-cell">Status</th>
                    <th class="px-5 py-3 font-medium">Districts</th>
                    <th class="px-5 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($dmos as $dmo)
                    <tr class="hover:bg-slate-50/70 transition {{ ! $dmo->isActive() ? 'opacity-60' : '' }}">
                        <td class="px-5 py-4 font-medium">{{ $dmo->name }}</td>
                        <td class="px-5 py-4 text-slate-500 num">{{ $dmo->mobile }}</td>
                        <td class="px-5 py-4 hidden sm:table-cell">
                            @if ($dmo->mobile_verified_at)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium bg-emerald-50 text-emerald-600">
                                    <i class="fa-solid fa-circle-check text-[10px]"></i> Verified
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-500">
                                    Pending
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-4 hidden sm:table-cell">
                            @if ($dmo->isActive())
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium bg-emerald-50 text-emerald-600">
                                    Active
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium bg-red-50 text-red-600">
                                    Deactivated
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            @if ($dmo->districts->isNotEmpty())
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($dmo->districts as $district)
                                        <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-600">
                                            {{ $district->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-red-50 text-red-500">
                                    No districts assigned
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-3">
                                <a href="{{ route('admin.dmos.edit', $dmo) }}"
                                   class="text-xs font-medium text-accent-700 hover:underline">
                                    Edit
                                </a>
                                <a href="{{ route('admin.dmo.districts', $dmo) }}"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-accent-50 text-accent-700 hover:bg-accent-100 transition">
                                    <i class="fa-solid fa-map-location-dot text-[10px]"></i> Assign districts
                                </a>
                                <form method="POST"
                                      action="{{ route($dmo->isActive() ? 'admin.dmos.deactivate' : 'admin.dmos.activate', $dmo) }}"
                                      onsubmit="return confirm('{{ $dmo->isActive() ? 'Deactivate this DMO?' : 'Reactivate this DMO?' }}');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="text-xs font-medium hover:underline {{ $dmo->isActive() ? 'text-red-600' : 'text-emerald-600' }}">
                                        {{ $dmo->isActive() ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">
                            No DMOs yet. <a href="{{ route('admin.dmos.create') }}" class="text-accent-700 hover:underline">Add one</a> to get started.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

@stop
