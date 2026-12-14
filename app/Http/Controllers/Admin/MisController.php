<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\User;
use App\Services\MisService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class MisController extends Controller
{
    public function dmo(Request $request, MisService $mis): View
    {
        return $this->render('dmo', $request, $mis);
    }

    public function hospital(Request $request, MisService $mis): View
    {
        return $this->render('hospital', $request, $mis);
    }

    private function render(string $kind, Request $request, MisService $mis): View
    {
        $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'],
            'dmo_id' => ['nullable', 'integer'], 'district_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $from = Carbon::parse($request->input('from', now()->startOfMonth()))->startOfDay();
        $to   = Carbon::parse($request->input('to',   now()->endOfMonth()))->endOfDay();

        $filters = [
            'dmo_id'      => $request->integer('dmo_id') ?: null,
            'district_id' => $kind === 'hospital' ? ($request->integer('district_id') ?: null) : null,
            'search'      => $kind === 'hospital' ? (trim((string) $request->input('search')) ?: null) : null,
        ];

        $result    = $mis->build($kind, $from, $to, $filters);
        $dmos      = User::where('role', 'dmo')->orderBy('name')->get(['id', 'name']);
        $districts = District::orderBy('name')->get(['id', 'name']);

        return view('admin.mis.index', $result + compact('kind', 'from', 'to', 'filters', 'dmos', 'districts'));
    }
}
