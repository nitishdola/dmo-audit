<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DmoDistrictController extends Controller
{
    public function assignForm($userId): View
    {
        $dmo = $this->findDmo($userId);

        $districts = District::orderBy('name')->get(['id', 'name']);
        $assigned  = $dmo->districts()->pluck('districts.id')->all();

        // Which other DMOs already cover each district — helps when re-assigning.
        $coveredBy = DB::table('dmo_districts')
            ->join('users', 'users.id', '=', 'dmo_districts.user_id')
            ->where('dmo_districts.user_id', '!=', $dmo->id)
            ->orderBy('users.name')
            ->get(['dmo_districts.district_id', 'users.name'])
            ->groupBy('district_id')
            ->map(fn ($rows) => $rows->pluck('name')->all());

        return view('admin.dmo.assign', compact('dmo', 'districts', 'assigned', 'coveredBy'));
    }

    public function assignDistricts(Request $request, $userId): RedirectResponse
    {
        $dmo = $this->findDmo($userId);

        $validated = $request->validate([
            'districts'   => ['nullable', 'array'],
            'districts.*' => ['integer', 'exists:districts,id'],
        ]);

        $ids = $validated['districts'] ?? [];
        $dmo->districts()->sync($ids);

        $n = count($ids);

        return redirect()
            ->route('admin.dmos.index')
            ->with('status', $n
                ? "{$dmo->name} is now assigned {$n} " . str('district')->plural($n) . '.'
                : "All districts were removed from {$dmo->name}.");
    }

    private function findDmo($userId): User
    {
        return User::where('role', UserRole::DMO->value)->findOrFail($userId);
    }
}
