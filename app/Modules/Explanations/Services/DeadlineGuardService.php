<?php

namespace App\Modules\Explanations\Services;

use App\Models\Explanation;
use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\ShiftRecord;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Notifications\Services\ShiftNotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DeadlineGuardService
{
    /**
     * Kiem tra nha hang co dang trong han gui / gui lai giai trinh cho ky hay khong.
     *
     * @return array{allowed: bool, reason: ?string, deadline: ?Carbon}
     */
    public function check(Period $period, int $restaurantId): array
    {
        if ($period->status !== Period::STATUS_OPEN) {
            return [
                'allowed' => false,
                'reason' => "Kỳ \"{$period->name}\" hiện đang ở trạng thái \"{$period->statusLabel()}\", không thể gửi giải trình.",
                'deadline' => $period->default_deadline,
            ];
        }

        $pr = PeriodRestaurant::query()
            ->where('period_id', $period->id)
            ->where('restaurant_id', $restaurantId)
            ->first();

        if ($pr && in_array($pr->status, [PeriodRestaurant::STATUS_LOCKED, PeriodRestaurant::STATUS_COMPLETED], true)) {
            return [
                'allowed' => false,
                'reason' => 'Nhà hàng của bạn đã bị khóa gửi giải trình trong kỳ này. Liên hệ HR để được gia hạn/mở lại.',
                'deadline' => $pr->deadline ?? $period->default_deadline,
            ];
        }

        $effectiveDeadline = $pr?->deadline ?? $period->default_deadline;
        if ($effectiveDeadline && now()->gt($effectiveDeadline)) {
            return [
                'allowed' => false,
                'reason' => 'Đã quá hạn giải trình (' . $effectiveDeadline->format('d/m/Y H:i') . '). Vui lòng liên hệ HR nếu cần gia hạn.',
                'deadline' => $effectiveDeadline,
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
            'deadline' => $effectiveDeadline,
        ];
    }

    /**
     * Tac vu dinh ky (Scheduler): chuyen cac giai trinh pending/rejected qua han sang expired & khoa nha hang qua han.
     *
     * @return array{expired_explanations: int, locked_restaurants: int}
     */
    public function expireOverdue(): array
    {
        $now = now();
        $expiredCount = 0;
        $lockedRestaurants = 0;

        $openPeriods = Period::query()
            ->where('status', Period::STATUS_OPEN)
            ->with('periodRestaurants')
            ->get();

        foreach ($openPeriods as $period) {
            foreach ($period->periodRestaurants as $pr) {
                if (in_array($pr->status, [PeriodRestaurant::STATUS_LOCKED, PeriodRestaurant::STATUS_COMPLETED], true)) {
                    continue;
                }

                $deadline = $pr->deadline ?? $period->default_deadline;
                if (!$deadline || $now->lte($deadline)) {
                    continue;
                }

                DB::transaction(function () use ($period, $pr, &$expiredCount, &$lockedRestaurants) {
                    $openExplanations = Explanation::query()
                        ->whereIn('status', [Explanation::STATUS_PENDING, Explanation::STATUS_REJECTED])
                        ->whereHas('shiftRecord', function ($q) use ($period, $pr) {
                            $q->where('period_id', $period->id)
                                ->where('restaurant_id', $pr->restaurant_id);
                        })
                        ->lockForUpdate()
                        ->get();

                    foreach ($openExplanations as $exp) {
                        $oldStatus = $exp->status;
                        $exp->update([
                            'status' => Explanation::STATUS_EXPIRED,
                            'open_lock_key' => null,
                        ]);

                        $record = ShiftRecord::query()->lockForUpdate()->find($exp->shift_record_id);
                        if ($record && in_array($record->status, [ShiftRecord::STATUS_PENDING, ShiftRecord::STATUS_REJECTED], true)) {
                            $record->update([
                                'status' => ShiftRecord::STATUS_EXPIRED,
                                'version' => $record->version + 1,
                            ]);
                        }

                        AuditLogger::log('explanation.expired', 'Explanation', $exp->id, ['status' => $oldStatus], [
                            'status' => Explanation::STATUS_EXPIRED,
                        ], null);

                        $expiredCount++;
                    }

                    $pr->update(['status' => PeriodRestaurant::STATUS_LOCKED]);
                    $lockedRestaurants++;

                    AuditLogger::log('period_restaurant.auto_locked', 'PeriodRestaurant', $pr->id, null, [
                        'period_id' => $period->id,
                        'restaurant_id' => $pr->restaurant_id,
                    ], null);
                });

                app(ShiftNotificationService::class)->notifyRestaurantDeadlineChanged(
                    $period,
                    (int) $pr->restaurant_id,
                    "Kỳ \"{$period->name}\" đã hết hạn giải trình và tự động khóa. Liên hệ HR nếu cần gia hạn.",
                    "Đã hết hạn giải trình — {$period->name}"
                );
            }
        }

        return [
            'expired_explanations' => $expiredCount,
            'locked_restaurants' => $lockedRestaurants,
        ];
    }
}
