<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled publishing
|--------------------------------------------------------------------------
|
| Production requires the Laravel scheduler to run every minute:
|
|   * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
|
| `withoutOverlapping` prevents two publishers from racing; each record is
| also re-checked under a row lock, so the task is safe to run repeatedly.
|
*/

Schedule::command('publishing:publish-due')
    ->everyMinute()
    ->withoutOverlapping(10)
    ->description('Publish scheduled pages and projects.');
