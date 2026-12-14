<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Hospital;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HospitalController extends Controller
{
    /**
     * List hospitals with search, district and type filters.
     */
    public function index(Request $request): View
    {
        $search     = trim((string) $request->input('search')) ?: null;
        $districtId = $request->input('district_id') ?: null;
        $type       = $request->input('hospital_type') ?: null;

        $hospitals = Hospital::query()
            ->with('district')
            ->withCount('treatments')
            ->search($search)
            ->when($districtId, fn ($q) => $q->where('district_id', $districtId))
            ->when($type, fn ($q) => $q->where('hospital_type', $type))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $districts = District::orderBy('name')->get(['id', 'name']);
        $types     = Hospital::TYPES;

        return view('admin.hospitals.index', compact('hospitals', 'districts', 'types'));
    }

    /**
     * Show the form to add a new hospital.
     */
    public function create(): View
    {
        return view('admin.hospitals.create', [
            'hospital'  => new Hospital(),
            'districts' => District::orderBy('name')->get(['id', 'name']),
            'types'     => Hospital::TYPES,
        ]);
    }

    /**
     * Persist a new hospital.
     */
    public function store(Request $request): RedirectResponse
    {
        $hospital = Hospital::create($this->validated($request));

        return redirect()
            ->route('admin.hospitals.index')
            ->with('status', "Hospital \"{$hospital->name}\" added.");
    }

    /**
     * Show the form to edit an existing hospital.
     */
    public function edit(Hospital $hospital): View
    {
        return view('admin.hospitals.edit', [
            'hospital'  => $hospital,
            'districts' => District::orderBy('name')->get(['id', 'name']),
            'types'     => Hospital::TYPES,
        ]);
    }

    /**
     * Persist changes to an existing hospital.
     */
    public function update(Request $request, Hospital $hospital): RedirectResponse
    {
        $hospital->update($this->validated($request, $hospital));

        return redirect()
            ->route('admin.hospitals.index')
            ->with('status', "Hospital \"{$hospital->name}\" updated.");
    }

    /**
     * Shared validation for store/update.
     */
    private function validated(Request $request, ?Hospital $hospital = null): array
    {
        $request->merge([
            'hospital_code' => trim((string) $request->input('hospital_code')),
        ]);

        return $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'hospital_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('hospitals', 'hospital_code')->ignore($hospital?->id),
            ],
            'hospital_type' => ['required', Rule::in(Hospital::TYPES)],
            'district_id'   => ['required', 'integer', 'exists:districts,id'],
        ], [
            'hospital_code.unique' => 'A hospital with this code already exists.',
            'hospital_type.in'     => 'Hospital type must be Public or Private.',
            'district_id.required' => 'Please select a district.',
            'district_id.exists'   => 'The selected district is invalid.',
        ]);
    }
}
