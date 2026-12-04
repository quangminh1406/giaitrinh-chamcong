<?php

namespace App\Modules\Export\Services;

use App\Models\AuditLog;
use App\Models\ExportLog;
use App\Models\ImportBatch;
use App\Models\Period;
use App\Models\Restaurant;
use App\Models\ShiftRecord;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ExportExcelService
{
    public function __construct(private readonly ExcelXmlPatcher $patcher)
    {
    }

    /**
     * Xuat file Excel giu nguyen dinh dang goc cho 1 ky (toan ky hoac 1 nha hang).
     *
     * @param array{
     *   restaurant_id?: ?int,
     *   include_pending?: bool,
     *   enable_comments?: bool,
     *   add_audit_sheet?: bool
     * } $options
     */
    public function exportPeriod(Period $period, User $actor, array $options = []): ExportLog
    {
        $restaurantId = !empty($options['restaurant_id']) ? (int) $options['restaurant_id'] : null;
        $includePending = (bool) ($options['include_pending'] ?? false);
        $enableComments = (bool) ($options['enable_comments'] ?? true);
        $addAuditSheet = (bool) ($options['add_audit_sheet'] ?? false);

        /** @var ImportBatch|null $batch */
        $batch = $period->importBatches()
            ->where('status', ImportBatch::STATUS_IMPORTED)
            ->latest('id')
            ->first();

        if (!$batch || !Storage::disk('local')->exists($batch->stored_path)) {
            throw new RuntimeException('Không tìm thấy file Excel gốc đã lưu của kỳ này để làm khuôn xuất.');
        }

        $sourcePath = Storage::disk('local')->path($batch->stored_path);

        // Kiem tra chong xuat som: dem so o pending trong pham vi xuat
        $pendingCount = ShiftRecord::query()
            ->where('period_id', $period->id)
            ->where('import_batch_id', $batch->id)
            ->when($restaurantId !== null, fn ($q) => $q->where('restaurant_id', $restaurantId))
            ->where('status', ShiftRecord::STATUS_PENDING)
            ->count();

        $isProvisional = $pendingCount > 0;

        // Lay cac o can va: da duyet (explanation/hr_direct) + tuy chon pending
        $statuses = [ShiftRecord::STATUS_APPROVED];
        if ($includePending) {
            $statuses[] = ShiftRecord::STATUS_PENDING;
        }

        $records = ShiftRecord::query()
            ->with([
                'employee:id,att_code,emp_code,full_name',
                'restaurant:id,code,name',
                'latestExplanation.latestRound.decider:id,name',
                'latestExplanation.latestRound.submitter:id,name',
            ])
            ->where('period_id', $period->id)
            ->where('import_batch_id', $batch->id)
            ->when($restaurantId !== null, fn ($q) => $q->where('restaurant_id', $restaurantId))
            ->whereIn('status', $statuses)
            ->orderBy('src_row')
            ->orderBy('src_col')
            ->get();

        // Lay ly do sua truc tiep cua HR tu audit_logs cho cac o hr_direct
        $directIds = $records->where('change_source', ShiftRecord::SOURCE_HR_DIRECT)->pluck('id')->all();
        $directAuditMap = empty($directIds)
            ? collect()
            : AuditLog::query()
                ->with('user:id,name')
                ->where('entity_type', 'ShiftRecord')
                ->where('action', 'roster.direct_edit')
                ->whereIn('entity_id', $directIds)
                ->orderByDesc('id')
                ->get()
                ->unique('entity_id')
                ->keyBy('entity_id');

        $patches = [];
        foreach ($records as $rec) {
            // Bo qua o approved nhung gia tri khong doi (phong hiem)
            if ($rec->status === ShiftRecord::STATUS_APPROVED && $rec->original_code === $rec->current_code && $rec->change_source === ShiftRecord::SOURCE_NONE) {
                continue;
            }

            $cellRef = ExcelXmlPatcher::indexToColLetters((int) $rec->src_col) . (int) $rec->src_row;
            $exp = $rec->latestExplanation;
            $round = $exp?->latestRound;

            if ($rec->status === ShiftRecord::STATUS_PENDING) {
                $highlight = ExcelXmlPatcher::HIGHLIGHT_PENDING;
                $approver = '(Chờ HR duyệt)';
                $approvedAt = '-';
                $reason = $round?->reason ?? '';
                $comment = "Đang chờ duyệt" . ($exp ? " (#GT-{$exp->id})" : '') . "\n"
                    . "Ca hiện tại (giữ nguyên): {$rec->original_code}\n"
                    . "Đề nghị đổi sang: " . ($exp?->requested_code ?? '?') . "\n"
                    . "Lý do: {$reason}";
                $newValue = (string) $rec->original_code;
            } elseif ($rec->change_source === ShiftRecord::SOURCE_HR_DIRECT) {
                $highlight = ExcelXmlPatcher::HIGHLIGHT_DIRECT_EDIT;
                $audit = $directAuditMap[$rec->id] ?? null;
                $approver = $audit?->user?->name ?? 'HR';
                $approvedAt = $audit?->created_at?->format('d/m/Y H:i') ?? $rec->updated_at->format('d/m/Y H:i');
                $reason = (string) ($audit?->new_values['reason'] ?? 'HR điều chỉnh trực tiếp');
                $comment = "HR sửa trực tiếp\n"
                    . "Ca gốc: {$rec->original_code} -> Ca mới: {$rec->current_code}\n"
                    . "Người sửa: {$approver}\n"
                    . "Thời gian: {$approvedAt}\n"
                    . "Lý do: {$reason}";
                $newValue = (string) $rec->current_code;
            } else {
                $highlight = ExcelXmlPatcher::HIGHLIGHT_APPROVED;
                $approver = $round?->decider?->name ?? 'HR';
                $approvedAt = $round?->decided_at?->format('d/m/Y H:i') ?? $rec->updated_at->format('d/m/Y H:i');
                $reason = (string) ($round?->reason ?? '');
                $comment = "Đã duyệt giải trình" . ($exp ? " (#GT-{$exp->id})" : '') . "\n"
                    . "Ca gốc: {$rec->original_code} -> Ca mới: {$rec->current_code}\n"
                    . "Người duyệt: {$approver}\n"
                    . "Ngày duyệt: {$approvedAt}\n"
                    . "Lý do: {$reason}";
                $newValue = (string) $rec->current_code;
            }

            $patches[] = [
                'cell' => $cellRef,
                'old_value' => (string) $rec->original_code,
                'new_value' => $newValue,
                'highlight' => $highlight,
                'employee' => "{$rec->employee->full_name} ({$rec->employee->att_code})",
                'restaurant' => $rec->restaurant->code,
                'work_date' => $rec->work_date->format('d/m/Y'),
                'approver' => $approver,
                'approved_at' => $approvedAt,
                'reason' => $reason,
                'comment' => $comment,
            ];
        }

        // Tao ten file xuat than thien & duong dan luu tru rieng ngoai public
        $baseName = pathinfo($batch->file_name, PATHINFO_FILENAME);
        $restSuffix = '';
        if ($restaurantId !== null) {
            $rest = Restaurant::query()->find($restaurantId);
            if ($rest) {
                $restSuffix = '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $rest->code);
            }
        }
        $provSuffix = $isProvisional ? '_BAN_TAM' : '';
        $downloadName = sprintf('%s%s%s_%s.xlsx', $baseName, $restSuffix, $provSuffix, now()->format('Ymd_Hi'));

        $relDir = trim((string) config('shift.private_export_dir', 'private/excel_exports'), '/') . '/' . now()->format('Y/m');
        $storedRelPath = $relDir . '/' . Str::uuid() . '.xlsx';
        $outputAbsPath = Storage::disk('local')->path($storedRelPath);

        $patchMeta = $this->patcher->patch($sourcePath, $outputAbsPath, $patches, [
            'sheet_name' => $batch->sheet_name,
            'enable_comments' => $enableComments,
            'add_audit_sheet' => $addAuditSheet,
            'author' => 'HR - Hệ thống Giải trình Ca',
        ]);

        $exportLog = ExportLog::query()->create([
            'period_id' => $period->id,
            'import_batch_id' => $batch->id,
            'restaurant_id' => $restaurantId,
            'file_name' => $downloadName,
            'stored_path' => $storedRelPath,
            'is_provisional' => $isProvisional,
            'options' => [
                'include_pending' => $includePending,
                'enable_comments' => $enableComments,
                'add_audit_sheet' => $addAuditSheet,
                'pending_count_at_export' => $pendingCount,
                'vml_strategy' => $patchMeta['vml_strategy'],
            ],
            'patched_cell_count' => $patchMeta['patched_cells'],
            'status' => ExportLog::STATUS_COMPLETED,
            'exported_by' => $actor->id,
        ]);

        AuditLogger::log('export.excel', 'ExportLog', $exportLog->id, null, [
            'period_id' => $period->id,
            'restaurant_id' => $restaurantId,
            'patched_cells' => $patchMeta['patched_cells'],
            'is_provisional' => $isProvisional,
            'enable_comments' => $enableComments,
            'add_audit_sheet' => $addAuditSheet,
        ], $actor->id);

        return $exportLog;
    }
}
