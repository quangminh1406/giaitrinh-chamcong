<?php

namespace App\Http\Controllers;

use App\Models\ExportLog;
use App\Models\Period;
use App\Models\Restaurant;
use App\Models\Setting;
use App\Models\ShiftRecord;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Export\Services\ExportExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ExportController extends Controller
{
    public function __construct(private readonly ExportExcelService $exportService)
    {
    }

    public function index(Request $request): View
    {
        $periods = Period::query()
            ->with(['periodRestaurants.restaurant'])
            ->orderByDesc('id')
            ->get();

        $selectedPeriodId = $request->query('period')
            ? (int) $request->query('period')
            : ($periods->first()?->id);

        $selectedPeriod = $selectedPeriodId ? $periods->firstWhere('id', $selectedPeriodId) : null;

        $periodStats = ['approved_exp' => 0, 'hr_direct' => 0, 'pending' => 0];
        $periodRestaurants = collect();

        if ($selectedPeriod) {
            $periodRestaurants = Restaurant::query()
                ->whereIn('id', $selectedPeriod->periodRestaurants->pluck('restaurant_id'))
                ->orderBy('code')
                ->get();

            $periodStats['approved_exp'] = ShiftRecord::query()
                ->where('period_id', $selectedPeriod->id)
                ->where('status', ShiftRecord::STATUS_APPROVED)
                ->where('change_source', ShiftRecord::SOURCE_EXPLANATION)
                ->count();

            $periodStats['hr_direct'] = ShiftRecord::query()
                ->where('period_id', $selectedPeriod->id)
                ->where('change_source', ShiftRecord::SOURCE_HR_DIRECT)
                ->count();

            $periodStats['pending'] = ShiftRecord::query()
                ->where('period_id', $selectedPeriod->id)
                ->where('status', ShiftRecord::STATUS_PENDING)
                ->count();
        }

        $defaultMode = (string) Setting::getValue('excel_export_mode', 'full_with_comments');

        $history = ExportLog::query()
            ->with(['period:id,name', 'restaurant:id,code', 'exporter:id,name'])
            ->orderByDesc('id')
            ->paginate(15);

        return view('exports.index', [
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'periodRestaurants' => $periodRestaurants,
            'periodStats' => $periodStats,
            'defaultEnableComments' => $defaultMode === 'full_with_comments',
            'defaultAddAuditSheet' => $defaultMode === 'highlight_with_audit_sheet',
            'history' => $history,
        ]);
    }

    public function exportPeriod(Request $request, Period $period): RedirectResponse
    {
        $data = $request->validate([
            'restaurant_id' => ['nullable', 'integer', 'exists:restaurants,id'],
            'include_pending' => ['nullable', 'boolean'],
            'enable_comments' => ['nullable', 'boolean'],
            'add_audit_sheet' => ['nullable', 'boolean'],
        ]);

        try {
            $log = $this->exportService->exportPeriod($period, $request->user(), [
                'restaurant_id' => $data['restaurant_id'] ?? null,
                'include_pending' => $request->boolean('include_pending'),
                'enable_comments' => $request->boolean('enable_comments', true),
                'add_audit_sheet' => $request->boolean('add_audit_sheet', false),
            ]);
        } catch (Throwable $e) {
            return back()->withErrors(['export' => 'Xuất Excel thất bại: ' . $e->getMessage()]);
        }

        $msg = "Đã tạo file Excel giữ nguyên định dạng gốc ({$log->patched_cell_count} ô đã vá"
            . ($log->is_provisional ? ' — BẢN TẠM vì còn giải trình chờ duyệt' : '')
            . ').';

        return redirect()->route('exports.index', ['period' => $period->id])
            ->with('success', $msg)
            ->with('latest_export_id', $log->id);
    }

    public function download(Request $request, ExportLog $exportLog): StreamedResponse
    {
        if (!Storage::disk('local')->exists($exportLog->stored_path)) {
            abort(404, 'Không tìm thấy file Excel đã xuất.');
        }

        AuditLogger::log('export.download', 'ExportLog', $exportLog->id, null, [
            'file_name' => $exportLog->file_name,
        ], $request->user()->id);

        return Storage::disk('local')->download($exportLog->stored_path, $exportLog->file_name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
