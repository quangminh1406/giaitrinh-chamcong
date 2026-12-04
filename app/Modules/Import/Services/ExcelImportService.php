<?php

namespace App\Modules\Import\Services;

use App\Models\Employee;
use App\Models\ImportBatch;
use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\Restaurant;
use App\Models\ShiftCode;
use App\Models\ShiftRecord;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Notifications\Services\ShiftNotificationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ExcelImportService
{
    public function __construct(private readonly ExcelAttendanceParser $parser)
    {
    }

    /**
     * Luu file goc ngoai public/, tinh SHA-256 va phan tich de xem truoc.
     */
    public function analyzeUpload(UploadedFile $file, User $user): ImportBatch
    {
        $subDir = config('shift.private_excel_dir', 'private/excel_originals') . '/' . now()->format('Y/m');
        $uuidName = (string) Str::uuid() . '.xlsx';
        $storedPath = $file->storeAs($subDir, $uuidName, 'local');
        $absolutePath = Storage::disk('local')->path($storedPath);

        $fileHash = hash_file('sha256', $absolutePath);
        $originalName = $file->getClientOriginalName();

        $duplicateBatch = ImportBatch::query()
            ->where('file_hash', $fileHash)
            ->where('status', ImportBatch::STATUS_IMPORTED)
            ->latest('id')
            ->first();

        $analysis = $this->parser->analyze($absolutePath, $originalName);

        $warnings = $analysis['warnings'];
        if ($duplicateBatch) {
            array_unshift($warnings, [
                'row' => 0,
                'type' => 'duplicate_file_hash',
                'message' => "File có nội dung giống hệt bản đã nhập trước đó (lô #{$duplicateBatch->id}, ngày " . $duplicateBatch->created_at->format('d/m/Y H:i') . ').',
            ]);
        }

        $batch = ImportBatch::query()->create([
            'file_name' => $originalName,
            'file_hash' => $fileHash,
            'stored_path' => $storedPath,
            'sheet_name' => $analysis['sheet_name'],
            'header_row' => $analysis['header_row'],
            'row_count' => $analysis['row_count'],
            'cell_count' => $analysis['cell_count'],
            'warnings' => $warnings,
            'errors' => $analysis['errors'],
            'preview_meta' => [
                'col_map' => $analysis['col_map'],
                'day_columns' => $analysis['day_columns'],
                'restaurants_found' => $analysis['restaurants_found'],
                'new_restaurants' => $analysis['new_restaurants'],
                'new_shift_codes' => $analysis['new_shift_codes'],
                'days_with_data' => $analysis['days_with_data'],
                'suggested_date_from' => $analysis['suggested_date_from'],
                'suggested_date_to' => $analysis['suggested_date_to'],
                'sample_rows' => $analysis['sample_rows'],
                'att_codes' => $analysis['att_codes'],
            ],
            'status' => ImportBatch::STATUS_PREVIEWED,
            'progress_percent' => 0,
            'uploaded_by' => $user->id,
        ]);

        AuditLogger::log('import.uploaded', 'ImportBatch', $batch->id, null, [
            'file_name' => $originalName,
            'row_count' => $batch->row_count,
            'cell_count' => $batch->cell_count,
        ], $user->id);

        return $batch;
    }

    /**
     * Kiem tra ky chong lan voi cac ky truoc cho cung nhan vien + ngay.
     *
     * @return array{total: int, ok_count: int, protected_count: int}
     */
    public function detectOverlaps(ImportBatch $batch, Carbon $dateFrom, Carbon $dateTo): array
    {
        $attCodes = $batch->preview_meta['att_codes'] ?? [];
        if (empty($attCodes)) {
            return ['total' => 0, 'ok_count' => 0, 'protected_count' => 0];
        }

        $employeeIds = Employee::query()->whereIn('att_code', $attCodes)->pluck('id')->all();
        if (empty($employeeIds)) {
            return ['total' => 0, 'ok_count' => 0, 'protected_count' => 0];
        }

        $baseQuery = ShiftRecord::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('work_date', [$dateFrom->format('Y-m-d'), $dateTo->format('Y-m-d')]);

        if ($batch->period_id) {
            $baseQuery->where('period_id', '!=', $batch->period_id);
        }

        $total = (clone $baseQuery)->count();
        $okCount = (clone $baseQuery)->where('status', ShiftRecord::STATUS_OK)->count();
        $protectedCount = $total - $okCount;

        return [
            'total' => $total,
            'ok_count' => $okCount,
            'protected_count' => $protectedCount,
        ];
    }

    /**
     * Nhap du lieu chinh thuc tu file Excel goc vao CSDL theo lo (idempotent + bao ve o approved).
     */
    public function executeImport(ImportBatch $batch, Period $period, string $overlapPolicy): void
    {
        $batch->update([
            'period_id' => $period->id,
            'overlap_policy' => $overlapPolicy,
            'status' => ImportBatch::STATUS_IMPORTING,
            'progress_percent' => 10,
        ]);

        $absolutePath = Storage::disk('local')->path($batch->stored_path);
        $meta = [
            'sheet_name' => $batch->sheet_name,
            'header_row' => $batch->header_row,
            'col_map' => $batch->preview_meta['col_map'] ?? [],
            'day_columns' => $batch->preview_meta['day_columns'] ?? [],
        ];

        // Lap bang anh xa day-of-month (1..31) -> work_date (Y-m-d) nam trong [date_from, date_to]
        $dayToDateMap = [];
        $cursor = $period->date_from->copy();
        while ($cursor->lte($period->date_to)) {
            $dayToDateMap[(int) $cursor->day] = $cursor->format('Y-m-d');
            $cursor->addDay();
        }

        $restaurantCache = Restaurant::query()->get()->keyBy(fn ($r) => mb_strtoupper($r->code));
        $employeeCache = Employee::query()->get()->keyBy('att_code');
        $shiftCodeCache = ShiftCode::query()->pluck('id', 'code')->all();

        $insertedCells = 0;
        $updatedOkCells = 0;
        $skippedOverlapCells = 0;
        $protectedSkippedCells = 0;
        $processedRows = 0;
        $totalExpectedRows = max(1, (int) $batch->row_count);
        $periodRestaurantIds = [];

        $bufferRows = [];

        $flushBuffer = function () use (
            &$bufferRows,
            &$restaurantCache,
            &$employeeCache,
            &$shiftCodeCache,
            &$insertedCells,
            &$updatedOkCells,
            &$skippedOverlapCells,
            &$protectedSkippedCells,
            &$periodRestaurantIds,
            $dayToDateMap,
            $period,
            $batch,
            $overlapPolicy
        ) {
            if (empty($bufferRows)) {
                return;
            }

            DB::transaction(function () use (
                $bufferRows,
                &$restaurantCache,
                &$employeeCache,
                &$shiftCodeCache,
                &$insertedCells,
                &$updatedOkCells,
                &$skippedOverlapCells,
                &$protectedSkippedCells,
                &$periodRestaurantIds,
                $dayToDateMap,
                $period,
                $batch,
                $overlapPolicy
            ) {
                foreach ($bufferRows as $row) {
                    $restKey = mb_strtoupper($row['restaurant_code']);
                    if (!isset($restaurantCache[$restKey])) {
                        $rest = Restaurant::query()->create([
                            'code' => $restKey,
                            'name' => $restKey,
                            'is_active' => true,
                        ]);
                        $restaurantCache[$restKey] = $rest;
                        AuditLogger::log('restaurant.auto_created', 'Restaurant', $rest->id, null, ['code' => $restKey], $batch->uploaded_by);
                    }
                    $restaurant = $restaurantCache[$restKey];
                    $periodRestaurantIds[$restaurant->id] = true;

                    // Nhan vien (tu tao neu moi, cap nhat ten + ghi log neu doi ten)
                    if (!isset($employeeCache[$row['att_code']])) {
                        $emp = Employee::query()->create([
                            'att_code' => $row['att_code'],
                            'emp_code' => $row['emp_code'],
                            'full_name' => $row['full_name'],
                            'is_active' => true,
                        ]);
                        $employeeCache[$row['att_code']] = $emp;
                    } else {
                        $emp = $employeeCache[$row['att_code']];
                        if ($emp->full_name !== $row['full_name'] || ($row['emp_code'] && $emp->emp_code !== $row['emp_code'])) {
                            $oldEmp = $emp->only('full_name', 'emp_code');
                            $emp->update([
                                'full_name' => $row['full_name'],
                                'emp_code' => $row['emp_code'] ?? $emp->emp_code,
                            ]);
                            AuditLogger::log('employee.updated_on_import', 'Employee', $emp->id, $oldEmp, $emp->only('full_name', 'emp_code'), $batch->uploaded_by);
                        }
                    }

                    // Nhap cac o co ca nam trong khoang ngay cua ky
                    foreach ($row['shifts'] as $day => $shiftInfo) {
                        if (!isset($dayToDateMap[(int) $day])) {
                            continue;
                        }
                        $workDate = $dayToDateMap[(int) $day];
                        $code = $shiftInfo['code'];

                        // Tu nap ma ca la vao danh muc mo
                        if (!isset($shiftCodeCache[$code])) {
                            $sc = ShiftCode::query()->firstOrCreate(
                                ['code' => $code],
                                ['label' => null, 'sort_order' => 200, 'is_active' => true, 'auto_created' => true]
                            );
                            $shiftCodeCache[$code] = $sc->id;
                        }

                        // Kiem tra chong lan voi ky truoc (cung employee_id + work_date)
                        $otherPeriodExisting = ShiftRecord::query()
                            ->where('employee_id', $emp->id)
                            ->whereDate('work_date', $workDate)
                            ->where('period_id', '!=', $period->id)
                            ->first();

                        if ($otherPeriodExisting) {
                            // KHONG BAO GIO ghi de o da approved / pending / rejected
                            if ($otherPeriodExisting->status !== ShiftRecord::STATUS_OK) {
                                $protectedSkippedCells++;
                                continue;
                            }

                            if ($overlapPolicy === ImportBatch::OVERLAP_SKIP) {
                                $skippedOverlapCells++;
                                continue;
                            }

                            if ($overlapPolicy === ImportBatch::OVERLAP_UPDATE_OK) {
                                $otherPeriodExisting->update([
                                    'original_code' => $code,
                                    'current_code' => $code,
                                    'version' => $otherPeriodExisting->version + 1,
                                ]);
                                $updatedOkCells++;
                                continue;
                            }
                        }

                        // Idempotent trong cung ky: khong ghi de o da duoc xu ly giai trinh
                        $samePeriodExisting = ShiftRecord::query()
                            ->where('period_id', $period->id)
                            ->where('employee_id', $emp->id)
                            ->whereDate('work_date', $workDate)
                            ->first();

                        if ($samePeriodExisting) {
                            if ($samePeriodExisting->status !== ShiftRecord::STATUS_OK) {
                                $protectedSkippedCells++;
                                continue;
                            }
                            $samePeriodExisting->update([
                                'import_batch_id' => $batch->id,
                                'restaurant_id' => $restaurant->id,
                                'original_code' => $code,
                                'current_code' => $code,
                                'src_row' => $shiftInfo['src_row'],
                                'src_col' => $shiftInfo['src_col'],
                            ]);
                            $updatedOkCells++;
                        } else {
                            ShiftRecord::query()->create([
                                'period_id' => $period->id,
                                'import_batch_id' => $batch->id,
                                'employee_id' => $emp->id,
                                'restaurant_id' => $restaurant->id,
                                'work_date' => $workDate,
                                'original_code' => $code,
                                'current_code' => $code,
                                'status' => ShiftRecord::STATUS_OK,
                                'change_source' => ShiftRecord::SOURCE_NONE,
                                'src_row' => $shiftInfo['src_row'],
                                'src_col' => $shiftInfo['src_col'],
                                'version' => 1,
                            ]);
                            $insertedCells++;
                        }
                    }
                }
            });

            $bufferRows = [];
        };

        $this->parser->iterateDataRows($absolutePath, $meta, function (array $row) use (
            &$bufferRows,
            &$processedRows,
            $totalExpectedRows,
            $batch,
            $flushBuffer
        ) {
            if ($row['error'] !== null) {
                return;
            }
            $bufferRows[] = $row;
            $processedRows++;

            if (count($bufferRows) >= 100) {
                $flushBuffer();
                $pct = min(92, 10 + (int) floor(($processedRows / $totalExpectedRows) * 82));
                $batch->update(['progress_percent' => $pct]);
            }
        });

        $flushBuffer();

        // Tao ban ghi period_restaurants cho tung nha hang trong ky
        foreach (array_keys($periodRestaurantIds) as $rid) {
            PeriodRestaurant::query()->firstOrCreate(
                ['period_id' => $period->id, 'restaurant_id' => $rid],
                ['status' => PeriodRestaurant::STATUS_NOT_STARTED]
            );
        }

        $metaUpdated = $batch->preview_meta ?? [];
        $metaUpdated['import_result'] = [
            'inserted_cells' => $insertedCells,
            'updated_ok_cells' => $updatedOkCells,
            'skipped_overlap_cells' => $skippedOverlapCells,
            'protected_skipped_cells' => $protectedSkippedCells,
            'restaurants_count' => count($periodRestaurantIds),
        ];

        $batch->update([
            'status' => ImportBatch::STATUS_IMPORTED,
            'progress_percent' => 100,
            'preview_meta' => $metaUpdated,
        ]);

        if ($period->status === Period::STATUS_DRAFT) {
            $period->update(['status' => Period::STATUS_OPEN]);
            app(ShiftNotificationService::class)->notifyPeriodOpened($period);
        }

        AuditLogger::log('period.import_completed', 'Period', $period->id, null, [
            'import_batch_id' => $batch->id,
            'inserted_cells' => $insertedCells,
            'updated_ok_cells' => $updatedOkCells,
            'skipped_overlap_cells' => $skippedOverlapCells,
            'protected_skipped_cells' => $protectedSkippedCells,
        ], $batch->uploaded_by);
    }
}
