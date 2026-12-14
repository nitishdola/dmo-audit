<?php

namespace App\Http\Controllers\DMO;

use App\Http\Controllers\Controller;
use App\Models\AuditDraft;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Save / discard a partially filled audit form (answers only). */
class AuditDraftController extends Controller
{
    /** Fields never kept in a draft (tokens, files, photo/AI/GPS values tied to a photo). */
    private const SKIP = ['_token', '_method'];

    public function save(Request $request, string $form, string $key): JsonResponse
    {
        abort_unless(isset(AuditDraft::FORMS[$form]), 404);
        abort_unless($key === 'new' || ctype_digit($key), 404);

        $data = collect($request->input('data', []))
            ->except(self::SKIP)
            ->filter(fn ($v, $k) => is_string($k) && strlen($k) <= 100)
            ->map(fn ($v) => is_array($v) ? array_values(array_map(fn ($x) => mb_substr((string) $x, 0, 5000), $v)) : mb_substr((string) $v, 0, 5000))
            ->all();

        abort_if(strlen(json_encode($data)) > 200_000, 413, 'Draft is too large.');

        $draft = AuditDraft::updateOrCreate(
            ['user_id' => auth()->id(), 'form' => $form, 'draft_key' => $key],
            ['data' => $data],
        );
        $draft->touch();

        return response()->json([
            'saved_at' => $draft->updated_at->format('d M Y, h:i A'),
            'fields'   => count($data),
        ]);
    }

    public function destroy(string $form, string $key): JsonResponse
    {
        abort_unless(isset(AuditDraft::FORMS[$form]), 404);
        AuditDraft::forget($form, $key);

        return response()->json(['deleted' => true]);
    }
}
