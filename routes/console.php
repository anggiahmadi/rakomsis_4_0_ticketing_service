<?php

use App\Jobs\CloseResolvedTicketings;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(CloseResolvedTicketings::class)->everyFiveMinutes()->withoutOverlapping();
