<?php

namespace App\Http\Controllers;

use App\Models\EvidenceFile;
use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Phuc vu anh bang chung luu ngoai thu muc public/ qua kiem tra Policy (chong IDOR) + ghi Audit Log.
 */
class EvidenceController extends Controller
{
    public function show(Request $request, EvidenceFile $evidence): StreamedResponse
    {
        $evidence->loadMissing('round.explanation.shiftRecord');
        Gate::authorize('view', $evidence);

        if (!Storage::disk('local')->exists($evidence->path)) {
            abort(404, 'Không tìm thấy tệp ảnh bằng chứng.');
        }

        AuditLogger::log('evidence.view', 'EvidenceFile', $evidence->id, null, [
            'round_id' => $evidence->round_id,
        ], $request->user()?->id);

        return Storage::disk('local')->response($evidence->path, $evidence->original_name ?: basename($evidence->path), [
            'Content-Type' => $evidence->mime,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function thumb(EvidenceFile $evidence): StreamedResponse
    {
        $evidence->loadMissing('round.explanation.shiftRecord');
        Gate::authorize('view', $evidence);

        $path = Storage::disk('local')->exists($evidence->thumb_path)
            ? $evidence->thumb_path
            : $evidence->path;

        if (!Storage::disk('local')->exists($path)) {
            abort(404, 'Không tìm thấy ảnh thu nhỏ.');
        }

        return Storage::disk('local')->response($path, basename($path), [
            'Content-Type' => $evidence->mime,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
