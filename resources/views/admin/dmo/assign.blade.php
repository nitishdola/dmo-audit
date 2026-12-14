@extends('admin.layout.app')

@section('page_title', 'Assign districts · ' . $dmo->name)

@section('main_content')
    <div class="flex items-center gap-2 text-sm text-slate-400 mb-2">
        <a href="{{ route('admin.dmos.index') }}" class="hover:text-accent-700 transition">DMO Districts</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-600">{{ $dmo->name }}</span>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Assign districts</h1>
            <p class="text-sm text-slate-400 mt-1">
                Tick the districts <span class="text-slate-600 font-medium">{{ $dmo->name }}</span> is responsible for.
                Untick a district to take it away from this DMO.
            </p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-6 p-3 border border-red-200 bg-red-50/60 rounded-lg text-xs text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.dmo.districts.store', $dmo->id) }}" id="assign-form">
        @csrf

        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center gap-3 mb-4 p-3 border border-slate-200 rounded-lg bg-slate-50/60">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                <input type="search" id="district-search" placeholder="Search districts"
                       class="h-9 w-60 max-w-full pl-8 pr-3 rounded-md border border-slate-300 bg-white text-sm
                              focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
            </div>
            <button type="button" data-select="all"
                    class="h-9 px-3 rounded-md text-sm text-slate-600 hover:bg-white border border-transparent hover:border-slate-200 transition cursor-pointer">
                Select all
            </button>
            <button type="button" data-select="none"
                    class="h-9 px-3 rounded-md text-sm text-slate-600 hover:bg-white border border-transparent hover:border-slate-200 transition cursor-pointer">
                Clear all
            </button>
            <span class="ml-auto text-sm text-slate-500"><span class="num font-semibold text-slate-800" id="selected-count">{{ count($assigned) }}</span> selected</span>
        </div>

        {{-- District grid --}}
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2 mb-8" id="district-grid">
            @foreach ($districts as $district)
                @php
                    $checked = in_array($district->id, $assigned);
                    $others  = $coveredBy[$district->id] ?? [];
                @endphp
                <label data-name="{{ strtolower($district->name) }}"
                       class="district-item flex items-start gap-3 p-3 rounded-lg border cursor-pointer transition
                              border-slate-200 bg-white hover:border-slate-300
                              has-[:checked]:border-accent-600 has-[:checked]:bg-accent-50">
                    <input type="checkbox" name="districts[]" value="{{ $district->id }}" @checked($checked)
                           class="mt-0.5 h-4 w-4 accent-[#2f6f5a] cursor-pointer">
                    <span class="min-w-0">
                        <span class="block text-sm font-medium text-slate-800">{{ $district->name }}</span>
                        @if ($others)
                            <span class="block text-[11px] text-slate-500 mt-0.5">Also: {{ implode(', ', $others) }}</span>
                        @elseif (! $checked)
                            <span class="block text-[11px] text-red-500 mt-0.5">No DMO assigned</span>
                        @endif
                    </span>
                </label>
            @endforeach
        </div>
        <p id="no-match" class="hidden mb-8 text-sm text-slate-400">No districts match your search.</p>

        <div class="flex items-center gap-3 sticky bottom-0 py-4 bg-white/90 backdrop-blur border-t border-slate-200">
            <button type="submit"
                    class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-accent-600 text-white text-sm font-medium hover:bg-accent-700 transition cursor-pointer">
                <i class="fa-solid fa-check text-xs"></i> Save assignment
            </button>
            <a href="{{ route('admin.dmos.index') }}"
               class="h-9 inline-flex items-center px-3 rounded-md text-sm text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition">
                Cancel
            </a>
        </div>
    </form>
@endsection

@section('pageJs')
<script>
    (function () {
        const items  = [...document.querySelectorAll('.district-item')];
        const boxes  = items.map(i => i.querySelector('input'));
        const count  = document.getElementById('selected-count');
        const noMatch = document.getElementById('no-match');
        const update = () => count.textContent = boxes.filter(b => b.checked).length;

        boxes.forEach(b => b.addEventListener('change', update));

        document.getElementById('district-search').addEventListener('input', e => {
            const q = e.target.value.trim().toLowerCase();
            let shown = 0;
            items.forEach(i => { const hit = i.dataset.name.includes(q); i.classList.toggle('hidden', !hit); shown += hit; });
            noMatch.classList.toggle('hidden', shown > 0);
        });

        // Select / clear only acts on districts visible under the current search
        document.querySelectorAll('[data-select]').forEach(btn => btn.addEventListener('click', () => {
            const on = btn.dataset.select === 'all';
            items.forEach(i => { if (!i.classList.contains('hidden')) i.querySelector('input').checked = on; });
            update();
        }));
    })();
</script>
@endsection
