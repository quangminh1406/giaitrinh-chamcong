<?php

namespace App\Console\Commands;

use App\Modules\Explanations\Services\DeadlineGuardService;
use Illuminate\Console\Command;

class ExpireOverdueExplanations extends Command
{
    protected $signature = 'shift:expire-overdue';
    protected $description = 'Chuyển các giải trình quá hạn sang expired và khóa các nhà hàng quá hạn trong kỳ mở';

    public function handle(DeadlineGuardService $guard): int
    {
        $result = $guard->expireOverdue();
        $this->info("Đã đóng {$result['locked_restaurants']} nhà hàng quá hạn và chuyển {$result['expired_explanations']} giải trình sang EXPIRED.");

        return self::SUCCESS;
    }
}
