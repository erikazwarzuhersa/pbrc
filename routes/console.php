<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('orders:expire')->everyMinute()->withoutOverlapping(5);
Schedule::command('pbrc:anonymize-participants')->daily()->withoutOverlapping(60);
Schedule::command('orders:reconcile')->everyTenMinutes()->withoutOverlapping(10);
Schedule::call(fn () => DB::table('system_heartbeats')->updateOrInsert(['name' => 'scheduler'], ['last_seen_at' => now()]))
    ->name('scheduler-heartbeat')->everyMinute()->withoutOverlapping(2);
