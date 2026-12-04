<?php

namespace App\Modules\Explanations\Services;

use App\Models\EvidenceFile;
use App\Models\Explanation;
use App\Models\ExplanationRound;
use App\Models\PeriodRestaurant;
use App\Models\ShiftCode;
use App\Models\ShiftRecord;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Notifications\Services\ShiftNotificationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExplanationService
{
    public function __construct(
        private readonly EvidenceImageService $imageService,
        private readonly DeadlineGuardService $deadlineGuard,
        private readonly ShiftNotificationService $notifications
    ) {
    }

    /**
     * Gui giai trinh cho 1 hoac nhieu o ca cung luc (dung chung ly do, anh bang chung va group_key ULID).
     *
     * @param array<int, int|string> $shiftRecordIds
     * @param array<int, UploadedFile> $uploadedFiles
     * @param array<int, int> $expectedVersions Map [shift_record_id => version] cho khoa lac quan
     * @return array<int, Explanation>
     */
    public function submitBatch(
        User $user,
        array $shiftRecordIds,
        string $requestedCode,
        string $reason,
        array $uploadedFiles = [],
        array $expectedVersions = []
    ): array {
        if (!$user->isRestaurant()) {
            abort(403, 'Chỉ tài khoản Nhà hàng được phép gửi giải trình ca làm việc.');
        }

        $ids = array_values(array_unique(array_map('intval', $shiftRecordIds)));
        if (empty($ids)) {
            throw ValidationException::withMessages(['shift_record_ids' => 'Vui lòng chọn ít nhất một ô ca cần giải trình.']);
        }

        $requestedCode = trim($requestedCode);
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Vui lòng nhập lý do giải trình.']);
        }

        $validCode = ShiftCode::query()->where('code', $requestedCode)->where('is_active', true)->exists();
        if (!$validCode) {
            throw ValidationException::withMessages(['requested_code' => "Mã ca \"{$requestedCode}\" không hợp lệ hoặc đã bị ẩn trong danh mục."]);
        }

        // Xu ly anh 1 lan duy nhat ben ngoai DB transaction (tranh giu lock DB lau)
        $processedImages = $this->imageService->processMany($uploadedFiles);

        $groupKey = count($ids) > 1 ? (string) Str::ulid() : null;

        $created = DB::transaction(function () use ($user, $ids, $requestedCode, $reason, $processedImages, $expectedVersions, $groupKey) {
            $records = ShiftRecord::query()
                ->with(['period', 'employee', 'restaurant'])
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($records->count() !== count($ids)) {
                throw ValidationException::withMessages(['shift_record_ids' => 'Một số ô ca được chọn không tồn tại.']);
            }

            $createdExplanations = [];

            foreach ($records as $record) {
                // 1. Kiem tra pham vi nha hang (chong IDOR)
                if (!$user->canAccessRestaurant((int) $record->restaurant_id)) {
                    abort(403, 'Bạn không có quyền gửi giải trình cho nhà hàng này.');
                }

                // 2. O trong khong duoc giai trinh
                if ($record->isEmptyCell()) {
                    throw ValidationException::withMessages([
                        'shift_record_ids' => 'Ô trống (không có ca) không được phép giải trình.',
                    ]);
                }

                // 3. Kiem tra ngay nam trong khoang ngay cua ky
                $period = $record->period;
                if ($record->work_date->lt($period->date_from) || $record->work_date->gt($period->date_to)) {
                    throw ValidationException::withMessages([
                        'shift_record_ids' => 'Chỉ các ngày nằm trong khoảng ngày của kỳ mới được giải trình.',
                    ]);
                }

                // 4. Kiem tra han giai trinh
                $deadlineCheck = $this->deadlineGuard->check($period, (int) $record->restaurant_id);
                if (!$deadlineCheck['allowed']) {
                    throw ValidationException::withMessages(['deadline' => $deadlineCheck['reason']]);
                }

                // 5. Khoa lac quan (version)
                if (isset($expectedVersions[$record->id]) && (int) $expectedVersions[$record->id] !== (int) $record->version) {
                    throw ValidationException::withMessages([
                        'version' => 'Dữ liệu ô ca của ' . $record->employee->full_name . ' (' . $record->work_date->format('d/m/Y') . ') đã thay đổi ở phiên khác. Vui lòng tải lại trang.',
                    ]);
                }

                // 6. Ca de nghi phai khac ca hien tai
                if ($requestedCode === (string) $record->current_code) {
                    throw ValidationException::withMessages([
                        'requested_code' => "Ca đúng đề nghị ({$requestedCode}) phải khác ca hiện tại của {$record->employee->full_name} ngày " . $record->work_date->format('d/m/Y') . '.',
                    ]);
                }

                // 7. Moi o toi da 1 giai trinh dang mo
                $hasOpen = Explanation::query()
                    ->where('shift_record_id', $record->id)
                    ->whereNotNull('open_lock_key')
                    ->exists();
                if ($hasOpen || in_array($record->status, [ShiftRecord::STATUS_PENDING, ShiftRecord::STATUS_REJECTED], true)) {
                    throw ValidationException::withMessages([
                        'shift_record_ids' => "Ô ca của {$record->employee->full_name} ngày " . $record->work_date->format('d/m/Y') . ' đã có giải trình đang mở.',
                    ]);
                }

                // 8. Tao Explanation + Round 1 + EvidenceFiles
                $explanation = Explanation::query()->create([
                    'shift_record_id' => $record->id,
                    'status' => Explanation::STATUS_PENDING,
                    'current_round' => 1,
                    'requested_code' => $requestedCode,
                    'group_key' => $groupKey,
                    'open_lock_key' => $record->id,
                    'created_by' => $user->id,
                ]);

                $round = ExplanationRound::query()->create([
                    'explanation_id' => $explanation->id,
                    'round_no' => 1,
                    'requested_code' => $requestedCode,
                    'reason' => $reason,
                    'submitted_by' => $user->id,
                    'submitted_at' => now(),
                    'decision' => ExplanationRound::DECISION_PENDING,
                ]);

                foreach ($processedImages as $img) {
                    EvidenceFile::query()->create([
                        'round_id' => $round->id,
                        'path' => $img['path'],
                        'thumb_path' => $img['thumb_path'],
                        'original_name' => $img['original_name'],
                        'original_size' => $img['original_size'],
                        'stored_size' => $img['stored_size'],
                        'mime' => $img['mime'],
                        'width' => $img['width'],
                        'height' => $img['height'],
                        'sha256' => $img['sha256'],
                        'uploaded_by' => $user->id,
                        'created_at' => now(),
                    ]);
                }

                $oldStatus = $record->status;
                $record->update([
                    'status' => ShiftRecord::STATUS_PENDING,
                    'version' => $record->version + 1,
                ]);

                PeriodRestaurant::query()
                    ->where('period_id', $record->period_id)
                    ->where('restaurant_id', $record->restaurant_id)
                    ->where('status', PeriodRestaurant::STATUS_NOT_STARTED)
                    ->update(['status' => PeriodRestaurant::STATUS_IN_PROGRESS]);

                AuditLogger::log('explanation.submit', 'Explanation', $explanation->id, ['shift_status' => $oldStatus], [
                    'shift_record_id' => $record->id,
                    'employee_id' => $record->employee_id,
                    'work_date' => $record->work_date->format('Y-m-d'),
                    'current_code' => $record->current_code,
                    'requested_code' => $requestedCode,
                    'round_no' => 1,
                    'group_key' => $groupKey,
                    'evidence_count' => count($processedImages),
                ], $user->id);

                $createdExplanations[] = $explanation;
            }

            return $createdExplanations;
        });

        // Thong bao cho HR (chi gui 1 thong bao dai dien neu gui nhieu o de tranh spam)
        if (!empty($created)) {
            $this->notifications->notifyNewExplanationToHr($created[0]);
        }

        return $created;
    }

    /**
     * Gui lai giai trinh (vong n+1) khi bi HR tu choi (hoac da het han va HR gia han/mo lai).
     * Khong bao gio ghi de vong cu.
     *
     * @param array<int, UploadedFile> $uploadedFiles
     */
    public function resubmit(
        User $user,
        Explanation $explanation,
        string $requestedCode,
        string $reason,
        array $uploadedFiles = [],
        ?int $expectedVersion = null
    ): Explanation {
        if (!$user->isRestaurant()) {
            abort(403, 'Chỉ tài khoản Nhà hàng được phép gửi bổ sung giải trình.');
        }

        $requestedCode = trim($requestedCode);
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Vui lòng nhập lý do bổ sung.']);
        }

        $validCode = ShiftCode::query()->where('code', $requestedCode)->where('is_active', true)->exists();
        if (!$validCode) {
            throw ValidationException::withMessages(['requested_code' => "Mã ca \"{$requestedCode}\" không hợp lệ hoặc đã bị ẩn."]);
        }

        $processedImages = $this->imageService->processMany($uploadedFiles);

        $updated = DB::transaction(function () use ($user, $explanation, $requestedCode, $reason, $processedImages, $expectedVersion) {
            $lockedExp = Explanation::query()->lockForUpdate()->findOrFail($explanation->id);
            $record = ShiftRecord::query()->with('period')->lockForUpdate()->findOrFail($lockedExp->shift_record_id);

            if (!$user->canAccessRestaurant((int) $record->restaurant_id)) {
                abort(403, 'Bạn không có quyền thao tác giải trình này.');
            }

            if (!in_array($lockedExp->status, [Explanation::STATUS_REJECTED, Explanation::STATUS_EXPIRED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Chỉ có thể gửi bổ sung cho giải trình đang bị từ chối hoặc được mở lại sau quá hạn.',
                ]);
            }

            $deadlineCheck = $this->deadlineGuard->check($record->period, (int) $record->restaurant_id);
            if (!$deadlineCheck['allowed']) {
                throw ValidationException::withMessages(['deadline' => $deadlineCheck['reason']]);
            }

            if ($expectedVersion !== null && (int) $record->version !== $expectedVersion) {
                throw ValidationException::withMessages([
                    'version' => 'Dữ liệu đã thay đổi ở phiên khác. Vui lòng tải lại trang.',
                ]);
            }

            if ($requestedCode === (string) $record->current_code) {
                throw ValidationException::withMessages([
                    'requested_code' => "Ca đúng đề nghị ({$requestedCode}) phải khác ca hiện tại ({$record->current_code}).",
                ]);
            }

            $nextRound = $lockedExp->current_round + 1;
            $oldStatus = $lockedExp->status;

            $lockedExp->update([
                'status' => Explanation::STATUS_PENDING,
                'current_round' => $nextRound,
                'requested_code' => $requestedCode,
                'open_lock_key' => $record->id,
            ]);

            $round = ExplanationRound::query()->create([
                'explanation_id' => $lockedExp->id,
                'round_no' => $nextRound,
                'requested_code' => $requestedCode,
                'reason' => $reason,
                'submitted_by' => $user->id,
                'submitted_at' => now(),
                'decision' => ExplanationRound::DECISION_PENDING,
            ]);

            foreach ($processedImages as $img) {
                EvidenceFile::query()->create([
                    'round_id' => $round->id,
                    'path' => $img['path'],
                    'thumb_path' => $img['thumb_path'],
                    'original_name' => $img['original_name'],
                    'original_size' => $img['original_size'],
                    'stored_size' => $img['stored_size'],
                    'mime' => $img['mime'],
                    'width' => $img['width'],
                    'height' => $img['height'],
                    'sha256' => $img['sha256'],
                    'uploaded_by' => $user->id,
                    'created_at' => now(),
                ]);
            }

            $record->update([
                'status' => ShiftRecord::STATUS_PENDING,
                'version' => $record->version + 1,
            ]);

            AuditLogger::log('explanation.resubmit', 'Explanation', $lockedExp->id, ['status' => $oldStatus], [
                'round_no' => $nextRound,
                'requested_code' => $requestedCode,
                'evidence_count' => count($processedImages),
            ], $user->id);

            return $lockedExp->fresh(['rounds.evidenceFiles', 'shiftRecord']);
        });

        $this->notifications->notifyNewExplanationToHr($updated);

        return $updated;
    }

    /**
     * Rut giai trinh khi dang o trang thai PENDING (chua duoc HR xu ly).
     */
    public function withdraw(User $user, Explanation $explanation, ?int $expectedVersion = null): Explanation
    {
        if (!$user->isRestaurant()) {
            abort(403, 'Chỉ tài khoản Nhà hàng được phép rút giải trình.');
        }

        return DB::transaction(function () use ($user, $explanation, $expectedVersion) {
            $lockedExp = Explanation::query()->lockForUpdate()->findOrFail($explanation->id);
            $record = ShiftRecord::query()->lockForUpdate()->findOrFail($lockedExp->shift_record_id);

            if (!$user->canAccessRestaurant((int) $record->restaurant_id)) {
                abort(403, 'Bạn không có quyền rút giải trình này.');
            }

            if ($lockedExp->status !== Explanation::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Chỉ có thể rút giải trình khi đang chờ HR duyệt (chưa được xử lý).',
                ]);
            }

            if ($expectedVersion !== null && (int) $record->version !== $expectedVersion) {
                throw ValidationException::withMessages([
                    'version' => 'Dữ liệu đã thay đổi ở phiên khác. Vui lòng tải lại trang.',
                ]);
            }

            $lockedExp->update([
                'status' => Explanation::STATUS_WITHDRAWN,
                'open_lock_key' => null,
            ]);

            $record->update([
                'status' => ShiftRecord::STATUS_OK,
                'version' => $record->version + 1,
            ]);

            AuditLogger::log('explanation.withdraw', 'Explanation', $lockedExp->id, ['status' => Explanation::STATUS_PENDING], [
                'status' => Explanation::STATUS_WITHDRAWN,
                'shift_record_id' => $record->id,
            ], $user->id);

            return $lockedExp->fresh();
        });
    }
}
