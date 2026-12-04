<?php

use Illuminate\Support\Facades\Schedule;

// 1. Moi 5 phut: tu dong dong nha hang qua han va chuyen giai trinh qua han sang EXPIRED
Schedule::command('shift:expire-overdue')->everyFiveMinutes()->withoutOverlapping();

// 2. Moi gio: gui nhac han truoc 2 ngay va 1 ngay (chong gui trung bang reminded_2d_at / reminded_1d_at)
Schedule::command('shift:send-deadline-reminders')->hourly()->withoutOverlapping();

// 3. Moi gio: gui gop email digest cho user da bat che do gui gop
Schedule::command('shift:send-email-digests')->hourly()->withoutOverlapping();

// 4. Hang tuan (Chu Nhat 02:30): don dep batch bo do va file xuat cu qua han
Schedule::command('shift:cleanup-storage')->weeklyOn(0, '02:30')->withoutOverlapping();
