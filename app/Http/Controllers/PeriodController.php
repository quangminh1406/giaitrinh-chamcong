<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\Restaurant;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Import\Jobs\ImportExcelBatchJob;
use App\Modules\Import\Services\ExcelImportService;
use App\Modules\Notifications\Services\ShiftNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PeriodController extends Controller
{
    public function __construct(private readonly ExcelImportService $importService)
    {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', Period::class);

        $periods = Period::query()
            ->with(['creator:id,name', 'importBatches' => fn ($q) => $q->latest('id')])
            ->withCount(['periodRestaurants', 'shiftRecords'])
            ->orderByDesc('id')
            ->paginate(15);

        $pendingBatches = ImportBatch::query()
            ->whereNull('period_id')
            ->where('status', ImportBatch::STATUS_PREVIEWED)
            ->latest('id')
            ->limit(10)
            ->get();

        return view('periods.index', [
            'periods' => $periods,
            'pendingBatches' => $pendingBatches,
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        Gate::authorize('manage', Period::class);

        $maxKb = (int) config('shift.max_excel_upload_mb', 20) * 1024;
        $request->validate([
            'excel_file' => ['required', 'file', 'mimes:xlsx', "max:{$maxKb}"],
        ], [
            'excel_file.required' => 'Vui lòng chọn file Excel (.xlsx).',
            'excel_file.mimes' => 'Chỉ hỗ trợ định dạng file .xlsx.',
            'excel_file.max' => 'Dung lượng file vượt quá giới hạn cho phép.',
        ]);

        try {
            $batch = $this->importService->analyzeUpload($request->file('excel_file'), $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['excel_file' => 'Không thể đọc file Excel: ' . $e->getMessage()]);
        }

        return redirect()->route('periods.preview', $batch)
            ->with('success', 'Đã phân tích xong file Excel. Vui lòng kiểm tra bản xem trước và xác nhận khoảng ngày.');
    }

    public function preview(Request $request, ImportBatch $batch): View
    {
        Gate::authorize('manage', Period::class);

        $meta = $batch->preview_meta ?? [];
        $dateFromStr = (string) $request->query('date_from', $meta['suggested_date_from'] ?? now()->startOfMonth()->format('Y-m-d'));
        $dateToStr = (string) $request->query('date_to', $meta['suggested_date_to'] ?? now()->format('Y-m-d'));

        $dateFrom = Carbon::parse($dateFromStr);
        $dateTo = Carbon::parse($dateToStr);
        if ($dateTo->lt($dateFrom)) {
            $dateTo = $dateFrom->copy();
        }

        $overlaps = $this->importService->detectOverlaps($batch, $dateFrom, $dateTo);
        $defaultDeadlineDays = (int) config('shift.default_deadline_days', 3);
        $suggestedName = sprintf(
            'Vân tay %s – %s',
            $dateFrom->format('d/m/Y'),
            $dateTo->format('d/m/Y')
        );

        return view('periods.preview', [
            'batch' => $batch,
            'meta' => $meta,
            'dateFrom' => $dateFrom->format('Y-m-d'),
            'dateTo' => $dateTo->format('Y-m-d'),
            'suggestedName' => $suggestedName,
            'defaultDeadline' => now()->addDays($defaultDeadlineDays)->setTime(23, 59)->format('Y-m-d\TH:i'),
            'overlaps' => $overlaps,
        ]);
    }

    public function downloadErrors(ImportBatch $batch): StreamedResponse
    {
        Gate::authorize('manage', Period::class);

        $rows = array_merge(
            array_map(fn ($e) => ['Mức độ' => 'LỖI (Bỏ qua)', 'Dòng' => $e['row'] ?? '', 'Loại' => $e['type'] ?? '', 'Chi tiết' => $e['message'] ?? ''], $batch->errors ?? []),
            array_map(fn ($w) => ['Mức độ' => 'CẢNH BÁO', 'Dòng' => $w['row'] ?? '', 'Loại' => $w['type'] ?? '', 'Chi tiết' => $w['message'] ?? ''], $batch->warnings ?? [])
        );

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM de Excel tren Windows mo tieng Viet co dau khong bi loi font
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Mức độ', 'Dòng Excel', 'Mã loại', 'Nội dung chi tiết']);
            foreach ($rows as $r) {
                fputcsv($out, [$r['Mức độ'], $r['Dòng'], $r['Loại'], $r['Chi tiết']]);
            }
            fclose($out);
        }, "bao_cao_import_batch_{$batch->id}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function confirm(Request $request, ImportBatch $batch): RedirectResponse
    {
        Gate::authorize('manage', Period::class);

        if ($batch->status === ImportBatch::STATUS_IMPORTED) {
            return redirect()->route('periods.show', $batch->period_id)
                ->with('warning', 'Lô dữ liệu này đã được nhập trước đó.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'default_deadline' => ['required', 'date'],
            'overlap_policy' => ['required', Rule::in([
                ImportBatch::OVERLAP_SKIP,
                ImportBatch::OVERLAP_UPDATE_OK,
                ImportBatch::OVERLAP_CANCEL,
            ])],
            'run_immediately' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Vui lòng nhập tên kỳ dữ liệu.',
            'date_to.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ]);

        if ($data['overlap_policy'] === ImportBatch::OVERLAP_CANCEL) {
            return redirect()->route('periods.index')
                ->with('warning', 'Đã hủy nhập dữ liệu theo lựa chọn xử lý chồng lấn.');
        }

        $period = Period::query()->create([
            'name' => trim($data['name']),
            'date_from' => $data['date_from'],
            'date_to' => $data['date_to'],
            'status' => Period::STATUS_DRAFT,
            'default_deadline' => Carbon::parse($data['default_deadline']),
            'created_by' => $request->user()->id,
        ]);

        $batch->update([
            'period_id' => $period->id,
            'overlap_policy' => $data['overlap_policy'],
            'status' => ImportBatch::STATUS_QUEUED,
            'progress_percent' => 5,
        ]);

        AuditLogger::log('period.create', 'Period', $period->id, null, [
            'name' => $period->name,
            'date_from' => $period->date_from->format('Y-m-d'),
            'date_to' => $period->date_to->format('Y-m-d'),
            'default_deadline' => $period->default_deadline?->format('Y-m-d H:i'),
            'overlap_policy' => $data['overlap_policy'],
        ]);

        if ($request->boolean('run_immediately', true)) {
            ImportExcelBatchJob::dispatchSync($batch->id, $period->id, $data['overlap_policy']);

            return redirect()->route('periods.show', $period)
                ->with('success', 'Đã nhập dữ liệu Excel hoàn tất và mở kỳ giải trình.');
        }

        ImportExcelBatchJob::dispatch($batch->id, $period->id, $data['overlap_policy']);

        return redirect()->route('periods.show', $period)
            ->with('success', 'Đã đưa tác vụ nhập Excel vào hàng đợi nền. Tiến độ sẽ tự cập nhật.');
    }

    public function show(Period $period): View
    {
        Gate::authorize('manage', Period::class);

        $period->load([
            'creator:id,name',
            'importBatches' => fn ($q) => $q->latest('id'),
            'periodRestaurants.restaurant',
        ]);

        $recordCounts = $period->shiftRecords()
            ->selectRaw('restaurant_id, COUNT(*) as total_cells, COUNT(DISTINCT employee_id) as employee_count')
            ->groupBy('restaurant_id')
            ->get()
            ->keyBy('restaurant_id');

        return view('periods.show', [
            'period' => $period,
            'recordCounts' => $recordCounts,
        ]);
    }

    public function processQueued(Period $period): RedirectResponse
    {
        Gate::authorize('manage', Period::class);
        Artisan::call('queue:work', [
            'connection' => 'database',
            '--stop-when-empty' => true,
            '--max-time' => 60,
        ]);

        return back()->with('success', 'Đã chạy xử lý hàng đợi cho kỳ dữ liệu.');
    }

    public function updateDeadline(Request $request, Period $period): RedirectResponse
    {
        Gate::authorize('manage', Period::class);

        $data = $request->validate([
            'default_deadline' => ['required', 'date'],
        ]);

        $old = ['default_deadline' => $period->default_deadline?->format('Y-m-d H:i')];
        $period->update(['default_deadline' => Carbon::parse($data['default_deadline'])]);

        AuditLogger::log('period.update_deadline', 'Period', $period->id, $old, [
            'default_deadline' => $period->default_deadline?->format('Y-m-d H:i'),
        ]);

        return back()->with('success', 'Đã cập nhật hạn giải trình mặc định của kỳ.');
    }

    public function extendRestaurant(Request $request, Period $period, Restaurant $restaurant): RedirectResponse
    {
        Gate::authorize('manage', Period::class);

        $data = $request->validate([
            'deadline' => ['required', 'date'],
        ]);

        $pr = PeriodRestaurant::query()->firstOrCreate(
            ['period_id' => $period->id, 'restaurant_id' => $restaurant->id],
            ['status' => PeriodRestaurant::STATUS_NOT_STARTED]
        );

        $old = ['deadline' => $pr->deadline?->format('Y-m-d H:i'), 'status' => $pr->status];
        $pr->update([
            'deadline' => Carbon::parse($data['deadline']),
            'status' => $pr->status === PeriodRestaurant::STATUS_LOCKED ? PeriodRestaurant::STATUS_IN_PROGRESS : $pr->status,
        ]);

        AuditLogger::log('period.extend_restaurant', 'PeriodRestaurant', $pr->id, $old, [
            'restaurant_code' => $restaurant->code,
            'deadline' => $pr->deadline?->format('Y-m-d H:i'),
        ]);

        app(ShiftNotificationService::class)->notifyRestaurantDeadlineChanged(
            $period,
            (int) $restaurant->id,
            "HR đã gia hạn giải trình kỳ \"{$period->name}\" cho nhà hàng {$restaurant->code} đến {$pr->deadline->format('d/m/Y H:i')}.",
            "Đã được gia hạn giải trình — {$restaurant->code}"
        );

        return back()->with('success', "Đã cập nhật hạn riêng cho nhà hàng {$restaurant->code}.");
    }

    public function lock(Period $period): RedirectResponse
    {
        Gate::authorize('manage', Period::class);

        $old = ['status' => $period->status];
        $period->update([
            'status' => Period::STATUS_LOCKED,
            'locked_at' => now(),
        ]);

        AuditLogger::log('period.lock', 'Period', $period->id, $old, ['status' => Period::STATUS_LOCKED]);

        return back()->with('success', 'Đã khóa kỳ dữ liệu. Các nhà hàng tạm dừng gửi giải trình mới.');
    }

    public function reopen(Period $period): RedirectResponse
    {
        Gate::authorize('manage', Period::class);

        $old = ['status' => $period->status];
        $period->update([
            'status' => Period::STATUS_OPEN,
            'locked_at' => null,
        ]);

        AuditLogger::log('period.reopen', 'Period', $period->id, $old, ['status' => Period::STATUS_OPEN]);

        return back()->with('success', 'Đã mở lại kỳ dữ liệu.');
    }
}
