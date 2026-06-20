<?php

namespace App\Console;

use App\Services\PlatformSchedulerService;
use Illuminate\Console\Scheduling\Schedule;

class ScheduleRegistrar
{
    public static function register(Schedule $schedule): void
    {
        app(PlatformSchedulerService::class)->registerSchedule($schedule);
    }
}
