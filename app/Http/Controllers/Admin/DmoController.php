<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DmoController extends Controller
{
    /**
     * List all DMOs along with the districts assigned to them.
     */
    public function index(): View
    {
        $dmos = User::role(UserRole::DMO)
            ->with('districts')
            ->orderBy('name')
            ->get();

        // Districts no DMO is responsible for yet
        $unassignedDistricts = \App\Models\District::whereNotIn('id',
                \Illuminate\Support\Facades\DB::table('dmo_districts')->select('district_id'))
            ->orderBy('name')
            ->pluck('name');

        return view('admin.dmo.index', compact('dmos', 'unassignedDistricts'));
    }

    /**
     * Show the form to add a new DMO.
     */
    public function create(): View
    {
        return view('admin.dmo.create');
    }

    /**
     * Persist a new DMO user, then send the admin on to assign districts.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'   => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'digits:10', 'unique:users,mobile'],
        ], [
            'mobile.digits' => 'Enter a valid 10-digit mobile number.',
            'mobile.unique' => 'A user with this mobile number already exists.',
        ]);

        $dmo = User::create([
            'name'   => $validated['name'],
            'mobile' => $validated['mobile'],
            'role'   => UserRole::DMO,
        ]);

        return redirect()
            ->route('admin.dmo.districts', $dmo)
            ->with('status', "DMO \"{$dmo->name}\" created. Assign districts below.");
    }

    /**
     * Show the form to edit an existing DMO.
     */
    public function edit(User $user): View
    {
        abort_unless($user->isDMO(), 404);

        return view('admin.dmo.edit', ['dmo' => $user]);
    }

    /**
     * Persist changes to an existing DMO.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isDMO(), 404);

        $validated = $request->validate([
            'name'   => ['required', 'string', 'max:255'],
            'mobile' => [
                'required',
                'digits:10',
                Rule::unique('users', 'mobile')->ignore($user->id),
            ],
        ], [
            'mobile.digits' => 'Enter a valid 10-digit mobile number.',
            'mobile.unique' => 'A user with this mobile number already exists.',
        ]);

        $user->update($validated);

        return redirect()
            ->route('admin.dmos.index')
            ->with('status', "DMO \"{$user->name}\" updated.");
    }

    /**
     * Deactivate a DMO, preventing further logins.
     */
    public function deactivate(User $user): RedirectResponse
    {
        abort_unless($user->isDMO(), 404);

        $user->update(['is_active' => false]);

        return redirect()
            ->route('admin.dmos.index')
            ->with('status', "DMO \"{$user->name}\" deactivated.");
    }

    /**
     * Reactivate a previously deactivated DMO.
     */
    public function activate(User $user): RedirectResponse
    {
        abort_unless($user->isDMO(), 404);

        $user->update(['is_active' => true]);

        return redirect()
            ->route('admin.dmos.index')
            ->with('status', "DMO \"{$user->name}\" reactivated.");
    }
}
