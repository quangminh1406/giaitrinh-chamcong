<?php

namespace App\Modules\Notifications\Services;

use App\Models\Explanation;
use App\Models\NotificationDigest;
use App\Models\Period;
use App\Models\PeriodRestaurant;
use App\Models\User;
use App\Modules\Notifications\Mail\DigestSummaryMail;
use App\Modules\Notifications\Notifications\ShiftEventNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class ShiftNotificationService
{
    /**
     * Gui thong bao toi 1 user, ton trong tuyet doi cai dat notify_inapp / notify_email / notify_email_digest.
     */
    public function notifyUser(
        User $user,
        string $eventType,
        string $title,
        string $body,
        ?string $url = null,
        array $meta = []
    ): void {
        if (!$user->is_active) {
            return;
        }

        // Neu tat ca 2 kenh -> khong gui gi (dung quyet dinh "khong nhan")
        if (!$user->notify_inapp && !$user->notify_email) {
            return;
        }

        // Neu user bat email + digest -> luu vao hang cho digest de gui gop
        if ($user->notify_email && $user->notify_email_digest) {
            NotificationDigest::query()->create([
                'user_id' => $user->id,
                'event_type' => $eventType,
                'title' => mb_substr($title, 0, 190),
                'body' => $body,
                'url' => $url,
                'created_at' => now(),
            ]);
        }

        // Neu can gui in-app hoac gui email tuc thi -> dispatch Notification
        if ($user->notify_inapp || ($user->notify_email && !$user->notify_email_digest)) {
            $user->notify(new ShiftEventNotification($eventType, $title, $body, $url, $meta));
        }
    }

    /**
     * @param iterable<User> $users
     */
    public function notifyMany(
        iterable $users,
        string $eventType,
        string $title,
        string $body,
        ?string $url = null,
        array $meta = []
    ): void {
        foreach ($users as $user) {
            $this->notifyUser($user, $eventType, $title, $body, $url, $meta);
        }
    }

    public function notifyNewExplanationToHr(Explanation $explanation): void
    {
        $explanation->loadMissing(['shiftRecord.employee', 'shiftRecord.restaurant']);
        $rec = $explanation->shiftRecord;

        $hrUsers = User::query()
            ->where('role', User::ROLE_HR)
            ->where('is_active', true)
            ->get();

        $title = "Giải trình mới (Vòng {$explanation->current_round}) — {$rec->restaurant->code}";
        $body = sprintf(
            'Nhà hàng %s vừa gửi giải trình cho %s ngày %s: đổi ca %s → %s.',
            $rec->restaurant->code,
            $rec->employee->full_name,
            $rec->work_date->format('d/m/Y'),
            $rec->current_code,
            $explanation->requested_code
        );

        $this->notifyMany(
            $hrUsers,
            'explanation.submitted',
            $title,
            $body,
            route('approvals.show', $explanation),
            ['explanation_id' => $explanation->id]
        );
    }

    public function notifyDecisionToSubmitter(Explanation $explanation, string $decision, ?string $decisionReason = null): void
    {
        $explanation->loadMissing(['shiftRecord.employee', 'shiftRecord.restaurant', 'latestRound.submitter', 'creator']);
        $recipient = $explanation->latestRound?->submitter ?? $explanation->creator;
        if (!$recipient) {
            return;
        }

        $rec = $explanation->shiftRecord;
        if ($decision === 'approved') {
            $title = "Đã duyệt giải trình — {$rec->employee->full_name} ({$rec->work_date->format('d/m/Y')})";
            $body = "HR đã ĐỒNG Ý duyệt giải trình vòng {$explanation->current_round}. Ca làm việc đã tự động cập nhật từ {$rec->original_code} → {$rec->current_code}.";
            $eventType = 'explanation.approved';
        } else {
            $title = "Giải trình bị từ chối — {$rec->employee->full_name} ({$rec->work_date->format('d/m/Y')})";
            $body = "HR đã TỪ CHỐI giải trình vòng {$explanation->current_round}. Lý do: {$decisionReason}. Vui lòng bổ sung lại trước hạn.";
            $eventType = 'explanation.rejected';
        }

        $this->notifyUser(
            $recipient,
            $eventType,
            $title,
            $body,
            route('explanations.show', $explanation),
            ['explanation_id' => $explanation->id, 'decision' => $decision]
        );
    }

    public function notifyPeriodOpened(Period $period): void
    {
        $restaurantIds = $period->periodRestaurants()->pluck('restaurant_id')->all();
        if (empty($restaurantIds)) {
            return;
        }

        $users = User::query()
            ->where('role', User::ROLE_RESTAURANT)
            ->where('is_active', true)
            ->whereHas('restaurants', fn ($q) => $q->whereIn('restaurants.id', $restaurantIds))
            ->get();

        $deadlineStr = $period->default_deadline?->format('d/m/Y H:i') ?? 'chưa đặt';
        $this->notifyMany(
            $users,
            'period.opened',
            "Kỳ mới đã mở giải trình: {$period->name}",
            "HR đã mở kỳ dữ liệu vân tay {$period->date_from->format('d/m/Y')} – {$period->date_to->format('d/m/Y')}. Hạn giải trình mặc định: {$deadlineStr}.",
            route('roster.index', ['period' => $period->id]),
            ['period_id' => $period->id]
        );
    }

    public function notifyRestaurantDeadlineChanged(Period $period, int $restaurantId, string $message, string $title): void
    {
        $users = User::query()
            ->where('role', User::ROLE_RESTAURANT)
            ->where('is_active', true)
            ->whereHas('restaurants', fn ($q) => $q->where('restaurants.id', $restaurantId))
            ->get();

        $this->notifyMany(
            $users,
            'period.deadline_changed',
            $title,
            $message,
            route('roster.index', ['period' => $period->id, 'restaurant' => $restaurantId]),
            ['period_id' => $period->id, 'restaurant_id' => $restaurantId]
        );
    }

    /**
     * Scheduler: Gui nhac han truoc 2 ngay va truoc 1 ngay cho cac nha hang chua hoan tat.
     *
     * @return array{reminded_2d: int, reminded_1d: int}
     */
    public function sendDeadlineReminders(): array
    {
        $now = now();
        $reminded2d = 0;
        $reminded1d = 0;

        $openPeriods = Period::query()
            ->where('status', Period::STATUS_OPEN)
            ->with(['periodRestaurants.restaurant'])
            ->get();

        foreach ($openPeriods as $period) {
            foreach ($period->periodRestaurants as $pr) {
                if (in_array($pr->status, [PeriodRestaurant::STATUS_LOCKED, PeriodRestaurant::STATUS_COMPLETED, PeriodRestaurant::STATUS_SUBMITTED], true)) {
                    continue;
                }

                $deadline = $pr->deadline ?? $period->default_deadline;
                if (!$deadline || $deadline->lte($now)) {
                    continue;
                }

                $hoursLeft = $now->diffInHours($deadline, false);

                if ($hoursLeft <= 24 && $pr->reminded_1d_at === null) {
                    $this->notifyRestaurantDeadlineChanged(
                        $period,
                        (int) $pr->restaurant_id,
                        "Còn dưới 24 giờ nữa sẽ hết hạn giải trình kỳ \"{$period->name}\" cho nhà hàng {$pr->restaurant->code} (hạn: {$deadline->format('d/m/Y H:i')}).",
                        "Nhắc hạn giải trình (còn 1 ngày) — {$pr->restaurant->code}"
                    );
                    $pr->update(['reminded_1d_at' => $now]);
                    $reminded1d++;
                } elseif ($hoursLeft > 24 && $hoursLeft <= 48 && $pr->reminded_2d_at === null) {
                    $this->notifyRestaurantDeadlineChanged(
                        $period,
                        (int) $pr->restaurant_id,
                        "Còn khoảng 2 ngày nữa sẽ hết hạn giải trình kỳ \"{$period->name}\" cho nhà hàng {$pr->restaurant->code} (hạn: {$deadline->format('d/m/Y H:i')}).",
                        "Nhắc hạn giải trình (còn 2 ngày) — {$pr->restaurant->code}"
                    );
                    $pr->update(['reminded_2d_at' => $now]);
                    $reminded2d++;
                }
            }
        }

        return ['reminded_2d' => $reminded2d, 'reminded_1d' => $reminded1d];
    }

    /**
     * Scheduler: Gom va gui email digest cho cac user chon che do gui gop.
     */
    public function flushDigests(): int
    {
        $unsent = NotificationDigest::query()
            ->with('user')
            ->whereNull('sent_at')
            ->orderBy('created_at')
            ->get()
            ->groupBy('user_id');

        $sentUsers = 0;

        foreach ($unsent as $items) {
            /** @var Collection<int, NotificationDigest> $items */
            $user = $items->first()?->user;
            if (!$user || !$user->is_active || !$user->notify_email) {
                NotificationDigest::query()->whereIn('id', $items->pluck('id'))->update(['sent_at' => now()]);
                continue;
            }

            Mail::to($user->email)->queue(new DigestSummaryMail($user, $items));
            NotificationDigest::query()->whereIn('id', $items->pluck('id'))->update(['sent_at' => now()]);
            $sentUsers++;
        }

        return $sentUsers;
    }
}
