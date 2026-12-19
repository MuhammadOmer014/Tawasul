<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Stories vanish from the strip on their own; this clears the rows and the
// files a day later.
Schedule::command('stories:prune')->dailyAt('03:00');

// Bookers hear about confirmed appointments the day before and again within
// the hour. Each reminder is sent once, so running often only makes it timely.
Schedule::command('appointments:remind')->everyFiveMinutes()->withoutOverlapping();
