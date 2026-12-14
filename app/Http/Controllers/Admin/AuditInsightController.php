<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditInsightService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class AuditInsightController extends Controller
{
    /** GET /admin/dashboard/ai-summary?type=telephonic|medical|live&dmo_id=&hospital_id=&from=&to=&fresh=1 */
    public function show(Request $request, AuditInsightService $insights): JsonResponse
    {
        $data = $request->validate([
            'type'        => ['required', 'in:telephonic,medical,live'],
            'dmo_id'      => ['nullable', 'integer'],
            'hospital_id' => ['nullable', 'integer'],
            'from'        => ['nullable', 'date'],
            'to'          => ['nullable', 'date'],
            'fresh'       => ['nullable', 'boolean'],
        ]);

        // Same defaults as the dashboard
        $from = Carbon::parse($data['from'] ?? now()->startOfMonth())->startOfDay();
        $to   = Carbon::parse($data['to']   ?? now()->endOfMonth())->endOfDay();

        try {
            return response()->json($insights->summarise(
                $data['type'], $from, $to,
                ($data['dmo_id'] ?? null) ?: null,
                ($data['hospital_id'] ?? null) ?: null,
                (bool) ($data['fresh'] ?? false),
            ));
        } catch (\Throwable $e) {
            Log::error('AuditInsightController: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }
}
