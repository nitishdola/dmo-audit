@extends('dmo.layout.layout')

@section('main_title')
<div class="flex items-center gap-2 text-sm text-slate-400 mb-5">
    <a href="{{ route('dmo.dashboard') }}" class="hover:text-emerald-600"><i class="fas fa-arrow-left mr-1 text-xs"></i> Back to Dashboard</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-600"> Audits </span>
</div>

<div class="flex flex-wrap items-center justify-between gap-4 mb-7">
    <div>
        <h2 class="text-2xl md:text-3xl font-semibold text-slate-800 tracking-tight flex items-center gap-2">
            <i class="fa-solid fa-phone-volume text-emerald-600 text-2xl"></i>
            Beneficiary data for Audit
        </h2>
        <p class="text-sm text-slate-500 mt-1">Detailed list of Beneficiaries</p>
    </div>
</div>
@endsection

@section('main_content')
<!-- ========== FILTER PANEL ========== -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 md:p-6 mb-5">
    <form method="GET" action="{{ route('dmo.audits.all') }}">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">

            <div>
                <label class="filter-label">Registration ID</label>
                <input type="text" name="registration_id" value="{{ request('registration_id') }}"
                    placeholder="Reg. ID" class="field-input">
            </div>

            <div>
                <label class="filter-label">Member ID</label>
                <input type="text" name="member_id" value="{{ request('member_id') }}"
                    placeholder="Member ID" class="field-input">
            </div>

            <div>
                <label class="filter-label">Hospital District</label>
                <select id="filter-district" name="district_id" class="field-input">
                    <option value="">All districts</option>
                    @foreach($districts as $district)
                    <option value="{{ $district->id }}" {{ request('district_id') == $district->id ? 'selected' : '' }}>
                        {{ $district->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="filter-label">Hospital</label>
                <select id="filter-hospital" name="hospital_id" class="field-input"
                        data-selected="{{ request('hospital_id') }}">
                    <option value="">All hospitals</option>
                    @foreach($hospitals as $hospital)
                    <option value="{{ $hospital->id }}"
                            data-district="{{ $hospital->district_id }}"
                            {{ request('hospital_id') == $hospital->id ? 'selected' : '' }}>
                        {{ $hospital->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="filter-label">Patient District</label>
                <select id="filter-patient-district" name="patient_district_id" class="field-input">
                    <option value="">All districts</option>
                    @foreach($districts as $district)
                    <option value="{{ $district->id }}" {{ request('patient_district_id') == $district->id ? 'selected' : '' }}>
                        {{ $district->name }}
                    </option>
                    @endforeach
                </select>
            </div>

        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mt-3">

            <div>
                <label class="filter-label">Preauth date from</label>
                <input type="date" name="preauth_date_from" value="{{ request('preauth_date_from') }}" class="field-input">
            </div>

            <div>
                <label class="filter-label">Preauth date to</label>
                <input type="date" name="preauth_date_to" value="{{ request('preauth_date_to') }}" class="field-input">
            </div>

            <div>
                <label class="filter-label">Sort Amount</label>
                <select name="sort_amount" class="field-input">
                    <option value="">Default (Latest)</option>
                    <option value="desc" {{ request('sort_amount') == 'desc' ? 'selected' : '' }}>High to Low</option>
                    <option value="asc" {{ request('sort_amount') == 'asc' ? 'selected' : '' }}>Low to High</option>
                </select>
            </div>

        </div>

        <div class="flex items-center gap-2 mt-4">
            <button type="submit"
                class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium flex items-center gap-2 transition">
                <i class="fas fa-filter"></i> Apply filters
            </button>
            <a href="{{ route('dmo.audits.all') }}"
                class="px-5 py-2.5 rounded-xl border-2 border-slate-300 text-slate-600 hover:bg-slate-50 text-sm font-medium flex items-center gap-2 transition">
                <i class="fas fa-times"></i> Clear
            </a>
        </div>
    </form>
</div>

<!-- ========== AUDIT TABLE ========== -->
<div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-xs font-medium border-b border-slate-200">
                <tr>
                    <th class="px-6 py-4 text-left">Sl</th>
                    <th class="px-6 py-4 text-left">Name</th>
                    <th class="px-6 py-4 text-left">Mobile No</th>
                    <th class="px-6 py-4 text-left">Hospital</th>
                    <th class="px-6 py-4 text-left">
                        <a href="{{ request()->fullUrlWithQuery(['sort_amount' => request('sort_amount') == 'desc' ? 'asc' : 'desc']) }}" class="flex items-center gap-1 hover:text-emerald-600">
                            Approved Amount
                            @if(request('sort_amount') == 'asc')
                                <i class="fas fa-sort-numeric-down text-emerald-600"></i>
                            @elseif(request('sort_amount') == 'desc')
                                <i class="fas fa-sort-numeric-up-alt text-emerald-600"></i>
                            @else
                                <i class="fas fa-sort text-slate-300"></i>
                            @endif
                        </a>
                    </th>
                    <th class="px-6 py-4 text-left">Preauth date</th>
                    <th class="px-6 py-4 text-left">Status</th>
                    <th class="px-6 py-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($audits as $k => $v)
                <tr class="hover:bg-slate-50/60 transition">
                    <td class="px-6 py-4 font-medium text-slate-800">
                        {{ $audits->firstItem() + $loop->index }}
                    </td>
                    <td class="px-6 py-4 font-medium text-slate-800">{{ $v->patient_name }}</td>
                    <td class="px-6 py-4 text-slate-600">{{ $v->ben_mobile_no }}</td>
                    <td class="px-6 py-4 text-slate-600">{{ $v->hospital->name ?? 'N/A' }}</td>
                    <td class="px-6 py-4 font-medium text-slate-700">₹{{ number_format($v->amount_preauth_approved, 2) }}</td>
                    <td class="px-6 py-4 text-slate-500">{{ $v->preauth_init_date }}</td>
                    <td class="px-6 py-4 text-right">
                        <a href="{{ route('dmo.audits.view', $v->id) }}" 
                           target="_blank"
                           class="text-slate-400 hover:text-emerald-600 mx-1"><i class="fas fa-eye"></i></a>
                    </td>

                    <td class="px-1 py-4 text-right">
                        {{-- Blue = that audit is already completed for this case --}}
                        <a href="{{ route('dmo.audits.telephonic.view', $v->id) }}" 
                           target="_blank"
                           title="{{ $v->telephonic_done ? 'Telephonic Audit completed' : 'Conduct Telephonic Audit' }}" class="text-slate-400 hover:text-emerald-600 mx-1"><i class="fa-solid fa-phone {{ $v->telephonic_done ? 'text-blue-600' : 'text-gray-800' }}"></i></a>
                    
                        <a href="{{ route('dmo.audits.medical.view', $v->id) }}"
                           target="_blank"
                           title="{{ $v->medical_done ? 'Medical Audit completed' : 'Conduct Medical Audit' }}" class="text-slate-400 hover:text-emerald-600 mx-1">
                            <i class="fa-solid fa-book-medical {{ $v->medical_done ? 'text-blue-600' : 'text-red-600' }}"></i>
                        </a>

                        <a href="{{ route('dmo.audits.beneficiary_audit.view', $v->id) }}"
                           target="_blank"
                           title="{{ $v->home_done ? 'Home Visit completed' : 'Conduct Home Visit' }}" class="text-slate-400 hover:text-emerald-600 mx-1">
                            <i class="fa-solid fa-house {{ $v->home_done ? 'text-blue-600' : 'text-gray-800' }}"></i>
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex items-center justify-between px-6 py-4 border-t border-slate-200">
        <div class="text-sm text-slate-600">
            Showing {{ $audits->firstItem() }} to {{ $audits->lastItem() }}
            of {{ $audits->total() }} beneficiaries
        </div>

        {{ $audits->links() }}
    </div>
</div>
@endsection

@section('pageCss')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
<style>
    .field-input { width:100%; padding:.6rem .8rem; border:2px solid #e2e8f0; border-radius:.75rem; background:#f8fafc; font-size:.85rem; color:#1e293b; transition:border-color .15s,background .15s; outline:none; }
    .field-input:focus { border-color:#34d399; background:#fff; }
    select.field-input { appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right .7rem center; background-size:1.05em; padding-right:2.2rem; }
    .filter-label { font-size:.7rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#94a3b8; margin-bottom:.35rem; display:block; }

    /* Make Choices.js dropdowns match the field-input look */
    .choices { margin-bottom: 0; font-size: .85rem; }
    .choices__inner {
        min-height: 0;
        padding: .5rem .8rem;
        border: 2px solid #e2e8f0;
        border-radius: .75rem;
        background: #f8fafc;
    }
    .choices.is-focused .choices__inner,
    .choices.is-open .choices__inner { border-color: #34d399; background: #fff; }
    .choices__list--dropdown { border-color: #e2e8f0; border-radius: .75rem; overflow: hidden; }
    .choices__list--dropdown .choices__item--selectable.is-highlighted { background-color: #ecfdf5; }
</style>
@endsection

@section('pageJs')
<script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const districtSelectEl = document.getElementById('filter-district');
    const hospitalSelectEl = document.getElementById('filter-hospital');
    const patientDistrictSelectEl = document.getElementById('filter-patient-district');

    // Snapshot every hospital + its district before Choices.js rewrites the <select>
    const allHospitals = Array.from(hospitalSelectEl.querySelectorAll('option[value]:not([value=""])'))
        .map(function (opt) {
            return {
                value: opt.value,
                label: opt.textContent.trim(),
                districtId: opt.dataset.district || '',
            };
        });

    const preselectedHospital = hospitalSelectEl.dataset.selected || '';

    const districtChoices = new Choices(districtSelectEl, {
        searchEnabled: true,
        shouldSort: false,
        itemSelectText: '',
    });

    const hospitalChoices = new Choices(hospitalSelectEl, {
        searchEnabled: true,
        shouldSort: false,
        itemSelectText: '',
    });

    new Choices(patientDistrictSelectEl, {
        searchEnabled: true,
        shouldSort: false,
        itemSelectText: '',
    });

    function hospitalOptionsFor(districtId) {
        const filtered = districtId
            ? allHospitals.filter(function (h) { return String(h.districtId) === String(districtId); })
            : allHospitals;

        return [{ value: '', label: 'All hospitals', selected: true }]
            .concat(filtered.map(function (h) { return { value: h.value, label: h.label }; }));
    }

    function refreshHospitalChoices(districtId, preserveValue) {
        const options = hospitalOptionsFor(districtId);
        hospitalChoices.clearStore();
        hospitalChoices.setChoices(options, 'value', 'label', true);

        const stillValid = preserveValue
            && options.some(function (o) { return o.value === preserveValue; });

        if (stillValid) {
            hospitalChoices.setChoiceByValue(preserveValue);
        }
    }

    // Initial render: keep whatever hospital/district came in via the query string
    refreshHospitalChoices(districtSelectEl.value, preselectedHospital);

    districtSelectEl.addEventListener('change', function () {
        // Changing the district invalidates a hospital pick from a different district
        refreshHospitalChoices(this.value, null);
    });
});
</script>
@endsection
