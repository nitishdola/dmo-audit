<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Audits\InfrastructureAudit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminInfrastructureAuditController extends Controller
{
    public function index(Request $request): View
    {
        /* ── Filter options ── */
        $dmos = User::role('dmo')->orderBy('name')->select('id', 'name')->get();

        /* ── Filters ── */
        $dmoId        = $request->integer('dmo_id') ?: null;
        $hospitalType = $request->input('hospital_type') ?: null;   // Public | Private
        $bannerStatus = $request->input('banner_status') ?: null;   // passed | failed | unchecked
        $search       = trim((string) $request->input('search')) ?: null;
        $finding      = $request->input('finding') ?: null;                                  // MIS critical finding
        $hospital     = $request->integer('hospital_id') ? \App\Models\Hospital::find($request->integer('hospital_id')) : null;

        $from = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : null;
        $to   = $request->filled('to')   ? Carbon::parse($request->input('to'))->endOfDay()     : null;

        $base = InfrastructureAudit::query()
            ->when($dmoId,        fn ($q) => $q->where('submitted_by', $dmoId))
            ->when($hospitalType, fn ($q) => $q->where('hospital_type', $hospitalType))
            ->when($bannerStatus, fn ($q) => match ($bannerStatus) {
                'passed'    => $q->where('ai_banner_pass', true),
                'failed'    => $q->where('ai_banner_pass', false),
                'unchecked' => $q->whereNull('ai_banner_pass'),
                default     => $q,
            })
            ->when($search,       fn ($q) => $q->where(fn ($w) => $w
                ->where('hospital_name', 'like', "%{$search}%")
                ->orWhere('hospital_id',  'like', "%{$search}%")))
            ->when($hospital,     fn ($q) => \App\Services\MisService::infraForHospital($q, $hospital))
            ->when($finding,      fn ($q) => \App\Services\MisService::applyFinding($q, 'infra', $finding))
            ->when($from,         fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to,           fn ($q) => $q->where('created_at', '<=', $to));

        /* ── Summary (respects filters) ── */
        $summary = [
            'total'         => (clone $base)->count(),
            'private'       => (clone $base)->where('hospital_type', 'Private')->count(),
            'banner_failed' => (clone $base)->where('ai_banner_pass', false)->count(),
            'poor_hygiene'  => (clone $base)->where('overall_hygiene', 'Poor')->count(),
        ];

        /* ── Listing ── */
        $audits = (clone $base)
            ->with('submittedBy:id,name')
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.audits.infrastructure.index', compact(
            'audits', 'dmos', 'summary', 'from', 'to'
        ));
    }

    public function show(int $id): View
    {
        $audit = InfrastructureAudit::with('submittedBy:id,name')->findOrFail($id);

        return view('admin.audits.infrastructure.show', compact('audit'));
    }
}