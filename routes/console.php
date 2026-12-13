<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('stream-cache:clear')->everyMinute()->withoutOverlapping();

$onlineMinutes = max(1, min(59, (int) config('cameras.schedule_minutes', 5)));
Schedule::command('cameras:health-check', ['--only' => 'online'])
    ->cron("*/{$onlineMinutes} * * * *")
    ->withoutOverlapping(30);

$offlineSeconds = max(1, min(59, (int) config('cameras.offline_check_seconds', 25)));
$offlineTask = Schedule::command('cameras:health-check', ['--only' => 'offline'])
    ->everyMinute()
    ->withoutOverlapping(10);
$offlineTask->repeatSeconds = $offlineSeconds;

$vendorSeconds = max(1, min(59, (int) config('cameras.vendor_keepalive_seconds', 5)));
$vendorTask = Schedule::command('cameras:vendor-keepalive')
    ->everyMinute()
    ->withoutOverlapping(5);
$vendorTask->repeatSeconds = $vendorSeconds;
