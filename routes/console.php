<?php

use App\Jobs\Health\DetectOverdueScheduledTasksJob;
use App\Jobs\Health\RecomputeProviderHealthStatesJob;
use App\Jobs\Health\RecomputeQueueHealthJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(DetectOverdueScheduledTasksJob::class)->everyFiveMinutes();
Schedule::job(RecomputeProviderHealthStatesJob::class)->everyMinute();
Schedule::job(RecomputeQueueHealthJob::class)->everyMinute();
