<?php

namespace App\Console\Commands;

use App\Modules\Notifications\Services\ShiftNotificationService;
use Illuminate\Console\Command;

class SendDeadlineReminders extends Command
{
    protected $signature = 'shift:send-deadline-reminders';
    protected $description = 'Gửi thông báo nhắc hạn giải trình (trước 2 ngày và trước 1 ngày) cho các nhà hàng chưa hoàn tất';

    public function handle(ShiftNotificationService $service): int
    {
        $res = $service->sendDeadlineReminders();
        $this->info("Đã gửi nhắc hạn: mốc 2 ngày = {$res['reminded_2d']}, mốc 1 ngày = {$res['reminded_1d']}.");

        return self::SUCCESS;
    }
}
