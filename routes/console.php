<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every minute: expire timed-out pending checkouts & auto-refund late gateway deductions
Schedule::command('payments:reconcile-expired')
    ->everyMinute()
    ->withoutOverlapping();
