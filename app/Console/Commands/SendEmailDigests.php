<?php

namespace App\Console\Commands;

use App\Modules\Notifications\Services\ShiftNotificationService;
use Illuminate\Console\Command;

class SendEmailDigests extends Command
{
    protected $signature = 'shift:send-email-digests';
    protected $description = 'Gửi gộp email thông báo (digest) cho người dùng đã bật chế độ digest';

    public function handle(ShiftNotificationService $service): int
    {
        $count = $service->flushDigests();
        $this->info("Đã đưa email digest vào hàng đợi cho {$count} người dùng.");

        return self::SUCCESS;
    }
}
