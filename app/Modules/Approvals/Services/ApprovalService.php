<?php

namespace App\Modules\Approvals\Services;

use App\Models\Explanation;
use App\Models\ExplanationRound;
use App\Models\ShiftCode;
use App\Models\ShiftRecord;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Notifications\Services\ShiftNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApprovalService
{
    public function __construct(private readonly ShiftNotificationService $notifications)
    {
    }

    /**
     * HR/Admin DONG Y giai trinh (trong 1 transaction duy nhat, khoa dong chong race condition voi thao tac rut).
     */
    public function approve(
        User $actor,
        Explanation $explanation,
        ?string $hrInternalNote = null,
        ?int $expectedVersion = null
    ): Explanation {
        if (!$actor->isHrOrAdmin()) {
            abort(403, 'Chỉ HR hoặc Admin có quyền xét duyệt giải trình.');
        }

        $updated = DB::transaction(function () use ($actor, $explanation, $hrInternalNote, $expectedVersion) {
            $lockedExp = Explanation::query()->lockForUpdate()->findOrFail($explanation->id);
            $record = ShiftRecord::query()->lockForUpdate()->findOrFail($lockedExp->shift_record_id);

            if ($lockedExp->status !== Explanation::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => "Giải trình #{$lockedExp->id} hiện đang ở trạng thái \"{$lockedExp->statusLabel()}\" (có thể nhà hàng đã rút hoặc đã được xử lý). Vui lòng tải lại.",
                ]);
            }

            if ($expectedVersion !== null && (int) $record->version !== $expectedVersion) {
                throw ValidationException::withMessages([
                    'version' => 'Dữ liệu ô ca đã thay đổi ở phiên khác. Vui lòng tải lại trước khi duyệt.',
                ]);
            }

            $round = ExplanationRound::query()
                ->where('explanation_id', $lockedExp->id)
                ->where('round_no', $lockedExp->current_round)
                ->lockForUpdate()
                ->firstOrFail();

            $oldShift = [
                'current_code' => $record->current_code,
                'status' => $record->status,
                'version' => $record->version,
            ];

            $round->update([
                'decision' => ExplanationRound::DECISION_APPROVED,
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ]);

            $expUpdate = [
                'status' => Explanation::STATUS_APPROVED,
                'open_lock_key' => null,
            ];
            if ($hrInternalNote !== null && trim($hrInternalNote) !== '') {
                $expUpdate['hr_internal_note'] = trim($hrInternalNote);
            }
            $lockedExp->update($expUpdate);

            // Cap nhat current_code ngay trong cung DB transaction (KHONG BAO GIO sua original_code!)
            $record->update([
                'current_code' => $lockedExp->requested_code,
                'status' => ShiftRecord::STATUS_APPROVED,
                'change_source' => ShiftRecord::SOURCE_EXPLANATION,
                'version' => $record->version + 1,
            ]);

            AuditLogger::log('explanation.approve', 'Explanation', $lockedExp->id, $oldShift, [
                'shift_record_id' => $record->id,
                'original_code' => $record->original_code,
                'current_code' => $record->current_code,
                'status' => ShiftRecord::STATUS_APPROVED,
                'round_no' => $lockedExp->current_round,
            ], $actor->id);

            return $lockedExp->fresh(['shiftRecord.employee', 'shiftRecord.restaurant', 'latestRound.submitter', 'creator']);
        });

        $this->notifications->notifyDecisionToSubmitter($updated, 'approved');

        return $updated;
    }

    /**
     * HR/Admin TU CHOI giai trinh (bat buoc nhap ly do).
     */
    public function reject(
        User $actor,
        Explanation $explanation,
        string $decisionReason,
        ?string $hrInternalNote = null,
        ?int $expectedVersion = null
    ): Explanation {
        if (!$actor->isHrOrAdmin()) {
            abort(403, 'Chỉ HR hoặc Admin có quyền từ chối giải trình.');
        }

        $decisionReason = trim($decisionReason);
        if ($decisionReason === '') {
            throw ValidationException::withMessages([
                'decision_reason' => 'Bắt buộc phải nhập lý do khi từ chối giải trình.',
            ]);
        }

        $updated = DB::transaction(function () use ($actor, $explanation, $decisionReason, $hrInternalNote, $expectedVersion) {
            $lockedExp = Explanation::query()->lockForUpdate()->findOrFail($explanation->id);
            $record = ShiftRecord::query()->lockForUpdate()->findOrFail($lockedExp->shift_record_id);

            if ($lockedExp->status !== Explanation::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => "Giải trình #{$lockedExp->id} hiện đang ở trạng thái \"{$lockedExp->statusLabel()}\", không thể từ chối.",
                ]);
            }

            if ($expectedVersion !== null && (int) $record->version !== $expectedVersion) {
                throw ValidationException::withMessages([
                    'version' => 'Dữ liệu ô ca đã thay đổi ở phiên khác. Vui lòng tải lại.',
                ]);
            }

            $round = ExplanationRound::query()
                ->where('explanation_id', $lockedExp->id)
                ->where('round_no', $lockedExp->current_round)
                ->lockForUpdate()
                ->firstOrFail();

            $round->update([
                'decision' => ExplanationRound::DECISION_REJECTED,
                'decision_reason' => $decisionReason,
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ]);

            $expUpdate = [
                'status' => Explanation::STATUS_REJECTED,
                // Giu open_lock_key = shift_record_id vi o van dang co giai trinh mo cho nha hang bo sung
                'open_lock_key' => $record->id,
            ];
            if ($hrInternalNote !== null && trim($hrInternalNote) !== '') {
                $expUpdate['hr_internal_note'] = trim($hrInternalNote);
            }
            $lockedExp->update($expUpdate);

            $record->update([
                'status' => ShiftRecord::STATUS_REJECTED,
                'version' => $record->version + 1,
            ]);

            AuditLogger::log('explanation.reject', 'Explanation', $lockedExp->id, ['status' => Explanation::STATUS_PENDING], [
                'shift_record_id' => $record->id,
                'round_no' => $lockedExp->current_round,
                'decision_reason' => $decisionReason,
            ], $actor->id);

            return $lockedExp->fresh(['shiftRecord.employee', 'shiftRecord.restaurant', 'latestRound.submitter', 'creator']);
        });

        $this->notifications->notifyDecisionToSubmitter($updated, 'rejected', $decisionReason);

        return $updated;
    }

    /**
     * Duyet hoac tu choi hang loat cac giai trinh HR da chon.
     *
     * @param array<int, int|string> $explanationIds
     * @return array{processed: int, skipped: int}
     */
    public function bulkDecide(User $actor, array $explanationIds, string $action, ?string $decisionReason = null): array
    {
        if (!$actor->isHrOrAdmin()) {
            abort(403);
        }

        if ($action === 'reject' && trim((string) $decisionReason) === '') {
            throw ValidationException::withMessages([
                'decision_reason' => 'Từ chối hàng loạt vẫn bắt buộc nhập lý do chung.',
            ]);
        }

        $ids = array_values(array_unique(array_map('intval', $explanationIds)));
        $processed = 0;
        $skipped = 0;

        foreach ($ids as $id) {
            $exp = Explanation::query()->find($id);
            if (!$exp || $exp->status !== Explanation::STATUS_PENDING) {
                $skipped++;
                continue;
            }

            try {
                if ($action === 'approve') {
                    $this->approve($actor, $exp);
                } else {
                    $this->reject($actor, $exp, (string) $decisionReason);
                }
                $processed++;
            } catch (ValidationException) {
                $skipped++;
            }
        }

        return ['processed' => $processed, 'skipped' => $skipped];
    }

    /**
     * HR/Admin sua truc tiep 1 o ca (bat buoc ghi ly do, khong sua original_code, ghi nhan change_source = hr_direct).
     */
    public function directEdit(
        User $actor,
        ShiftRecord $record,
        string $newCode,
        string $reason,
        ?int $expectedVersion = null
    ): ShiftRecord {
        if (!$actor->isHrOrAdmin()) {
            abort(403, 'Chỉ HR hoặc Admin có quyền sửa trực tiếp ô ca.');
        }

        $newCode = trim($newCode);
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Bắt buộc nhập lý do khi HR sửa trực tiếp ca làm việc.']);
        }

        if (!ShiftCode::query()->where('code', $newCode)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['new_code' => "Mã ca \"{$newCode}\" không hợp lệ trong danh mục."]);
        }

        return DB::transaction(function () use ($actor, $record, $newCode, $reason, $expectedVersion) {
            $lockedRecord = ShiftRecord::query()->lockForUpdate()->findOrFail($record->id);

            if ($lockedRecord->isEmptyCell()) {
                throw ValidationException::withMessages(['new_code' => 'Không thể sửa trực tiếp ô trống.']);
            }

            if ($expectedVersion !== null && (int) $lockedRecord->version !== $expectedVersion) {
                throw ValidationException::withMessages(['version' => 'Dữ liệu ô ca đã thay đổi ở phiên khác. Vui lòng tải lại.']);
            }

            if ($newCode === (string) $lockedRecord->current_code) {
                throw ValidationException::withMessages(['new_code' => "Mã ca mới ({$newCode}) phải khác ca hiện tại."]);
            }

            $old = [
                'current_code' => $lockedRecord->current_code,
                'status' => $lockedRecord->status,
                'change_source' => $lockedRecord->change_source,
            ];

            // Neu o dang co giai trinh mo -> dong sach de tranh lech trang thai
            $openExp = Explanation::query()
                ->where('shift_record_id', $lockedRecord->id)
                ->whereNotNull('open_lock_key')
                ->lockForUpdate()
                ->first();

            if ($openExp) {
                $openExp->update([
                    'status' => Explanation::STATUS_APPROVED,
                    'open_lock_key' => null,
                    'hr_internal_note' => trim(($openExp->hr_internal_note ? $openExp->hr_internal_note . "\n" : '') . "HR sửa trực tiếp sang {$newCode}: {$reason}"),
                ]);
                $latestRound = ExplanationRound::query()
                    ->where('explanation_id', $openExp->id)
                    ->where('round_no', $openExp->current_round)
                    ->first();
                if ($latestRound && $latestRound->decision === ExplanationRound::DECISION_PENDING) {
                    $latestRound->update([
                        'decision' => ExplanationRound::DECISION_APPROVED,
                        'decision_reason' => "HR điều chỉnh trực tiếp sang {$newCode}: {$reason}",
                        'decided_by' => $actor->id,
                        'decided_at' => now(),
                    ]);
                }
            }

            $lockedRecord->update([
                'current_code' => $newCode,
                'status' => ShiftRecord::STATUS_APPROVED,
                'change_source' => ShiftRecord::SOURCE_HR_DIRECT,
                'version' => $lockedRecord->version + 1,
            ]);

            AuditLogger::log('roster.direct_edit', 'ShiftRecord', $lockedRecord->id, $old, [
                'original_code' => $lockedRecord->original_code,
                'current_code' => $newCode,
                'status' => ShiftRecord::STATUS_APPROVED,
                'change_source' => ShiftRecord::SOURCE_HR_DIRECT,
                'reason' => $reason,
            ], $actor->id);

            return $lockedRecord->fresh();
        });
    }
}
