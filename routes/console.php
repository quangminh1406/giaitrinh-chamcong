<?php

use Illuminate\Support\Facades\Schedule;

// Chay dinh ky moi 5 phut: tu dong dong nha hang qua han va chuyen giai trinh chua duyet qua han sang EXPIRED
Schedule::command('shift:expire-overdue')->everyFiveMinutes()->withoutOverlapping();
