{{-- Filter bar for the DMO's audit lists.
     @include('dmo.audits._filters', ['type' => 'telephonic', 'route' => 'dmo.audits.telephonic.all', 'total' => $audits->total()])
     Optional: 'hospitalType' => true (Infrastructure: Public / Private) --}}
@php
    $findingOptions = \App\Services\DmoAuditFilter::findingOptions($type);
    $filterHospitals = \App\Services\DmoAuditFilter::hospitals();
    $isFiltered = \App\Services\DmoAuditFilter::active(request()) || request()->filled('type');
    $dateLabel = $type === 'infra' ? 'Investigated' : 'Submitted';
    $searchPh = match ($type) {
        'infra' => 'Hospital name or ID',
        'live'  => 'Patient, reg. no. or PMJAY ID',
        'home'  => 'Beneficiary, family ID, reg. ID',
        default => 'Patient, registration or case ID',
    };
    $inputCls = 'h-10 w-full px-3 rounded-xl border border-slate-300 bg-white text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500';
@endphp

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.min.css">
<style>
    .dmo-filter .ts-wrapper.single { padding: 0 !important; border: 0 !important; height: auto !important; background: transparent !important; }
    .dmo-filter .ts-wrapper .ts-control { min-height: 2.5rem; padding: .45rem 2rem .45rem .75rem; border: 1px solid #cbd5e1; border-radius: .75rem; font-size: .875rem; box-shadow: none; }
    .dmo-filter .ts-wrapper.focus .ts-control { border-color: #10b981; box-shadow: 0 0 0 3px rgb(16 185 129 / .2); }
    .dmo-filter .ts-dropdown { font-size: .875rem; border-radius: .75rem; z-index: 40; }
    .dmo-filter .ts-dropdown .active { background: #ecfdf5; color: #065f46; }
    .dmo-filter .ts-dropdown .dropdown-input { border: 1px solid #cbd5e1; border-radius: .5rem; margin: .375rem; width: calc(100% - .75rem); padding: .375rem .625rem; }
</style>

<form method="GET" action="{{ route($route) }}"
      class="dmo-filter no-print bg-white rounded-2xl border border-slate-200 shadow-sm p-4 mb-5 grid grid-cols-2 md:grid-cols-3 {{ !empty($hospitalType) ? 'xl:grid-cols-8' : 'xl:grid-cols-7' }} gap-3 items-end">
    <label class="block">
        <span class="block text-xs font-semibold text-slate-500 mb-1.5">{{ $dateLabel }} from</span>
        <input type="date" name="from" value="{{ request('from') }}" class="{{ $inputCls }}">
    </label>
    <label class="block">
        <span class="block text-xs font-semibold text-slate-500 mb-1.5">To</span>
        <input type="date" name="to" value="{{ request('to') }}" class="{{ $inputCls }}">
    </label>
    <label class="block col-span-2 md:col-span-1 xl:col-span-2">
        <span class="block text-xs font-semibold text-slate-500 mb-1.5">Hospital</span>
        <select name="hospital_id" data-searchable class="{{ $inputCls }}">
            <option value="">All hospitals</option>
            @foreach ($filterHospitals as $h)
                <option value="{{ $h->id }}" @selected(request('hospital_id') == $h->id)>{{ $h->name }}@if($h->hospital_code) ({{ $h->hospital_code }})@endif</option>
            @endforeach
        </select>
    </label>
    <label class="block col-span-2 md:col-span-1">
        <span class="block text-xs font-semibold text-slate-500 mb-1.5">Search</span>
        <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ $searchPh }}" class="{{ $inputCls }}">
    </label>
    <label class="block col-span-2 md:col-span-1">
        <span class="block text-xs font-semibold text-slate-500 mb-1.5">{{ \App\Services\DmoAuditFilter::findingLabel($type) }}</span>
        <select name="finding" class="{{ $inputCls }}">
            <option value="">All</option>
            @foreach ($findingOptions as $value => $label)
                <option value="{{ $value }}" @selected((string) request('finding') === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    @if (!empty($hospitalType))
        <label class="block">
            <span class="block text-xs font-semibold text-slate-500 mb-1.5">Hospital type</span>
            <select name="type" class="{{ $inputCls }}">
                <option value="">All types</option>
                @foreach (['Public', 'Private'] as $ht)
                    <option value="{{ $ht }}" @selected(request('type') === $ht)>{{ $ht }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <div class="flex gap-2 col-span-2 md:col-span-1">
        <button type="submit" class="h-10 flex-1 inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition">
            <i class="fas fa-filter text-xs"></i> Apply
        </button>
        @if ($isFiltered)
            <a href="{{ route($route) }}" class="h-10 inline-flex items-center justify-center px-3 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-50 text-sm font-semibold transition" title="Clear filters">
                <i class="fas fa-xmark"></i>
            </a>
        @endif
    </div>
    @isset($total)
        <p class="col-span-full text-xs text-slate-500 -mt-1">
            <span class="font-semibold text-slate-700">{{ number_format($total) }}</span> {{ \Illuminate\Support\Str::plural('audit', $total) }}{{ $isFiltered ? ($total === 1 ? ' matches these filters' : ' match these filters') : '' }}
        </p>
    @endisset
</form>

<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
<script>
    document.querySelectorAll('.dmo-filter select[data-searchable]').forEach(function (el) {
        if (typeof TomSelect === 'undefined') return;           // CDN blocked → normal dropdown
        new TomSelect(el, { allowEmptyOption: true, maxOptions: null, plugins: ['dropdown_input'] });
    });
</script>
