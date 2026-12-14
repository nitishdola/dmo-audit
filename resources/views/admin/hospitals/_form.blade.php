{{-- Shared hospital fields. Expects: $hospital, $districts, $types --}}

<label class="block">
    <span class="block text-xs font-medium text-slate-500 mb-1.5">Hospital name</span>
    <input type="text" name="name" value="{{ old('name', $hospital->name) }}" required maxlength="255"
           placeholder="e.g. Gauhati Medical College & Hospital"
           class="h-9 w-full px-2.5 rounded-md border bg-white text-sm text-slate-700
                  focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600
                  {{ $errors->has('name') ? 'border-red-400' : 'border-slate-300' }}">
</label>

<label class="block">
    <span class="block text-xs font-medium text-slate-500 mb-1.5">Hospital code</span>
    <input type="text" name="hospital_code" value="{{ old('hospital_code', $hospital->hospital_code) }}" required maxlength="50"
           placeholder="PMJAY hospital ID"
           class="h-9 w-full px-2.5 rounded-md border bg-white text-sm text-slate-700 num
                  focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600
                  {{ $errors->has('hospital_code') ? 'border-red-400' : 'border-slate-300' }}">
    <span class="block text-xs text-slate-400 mt-1">Must match the code in PMJAY uploads so treatments link to this hospital.</span>
</label>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    <label class="block">
        <span class="block text-xs font-medium text-slate-500 mb-1.5">Hospital type</span>
        <select name="hospital_type" required
                class="h-9 w-full px-2.5 rounded-md border bg-white text-sm text-slate-700
                       focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600
                       {{ $errors->has('hospital_type') ? 'border-red-400' : 'border-slate-300' }}">
            <option value="">Select type</option>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected(old('hospital_type', $hospital->hospital_type) === $type)>{{ $type }}</option>
            @endforeach
        </select>
    </label>

    <label class="block">
        <span class="block text-xs font-medium text-slate-500 mb-1.5">District</span>
        <select name="district_id" required
                class="h-9 w-full px-2.5 rounded-md border bg-white text-sm text-slate-700
                       focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600
                       {{ $errors->has('district_id') ? 'border-red-400' : 'border-slate-300' }}">
            <option value="">Select district</option>
            @foreach ($districts as $district)
                <option value="{{ $district->id }}" @selected((string) old('district_id', $hospital->district_id) === (string) $district->id)>
                    {{ $district->name }}
                </option>
            @endforeach
        </select>
    </label>
</div>
