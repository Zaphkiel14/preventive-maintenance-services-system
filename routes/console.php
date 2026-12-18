<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// telescope:prune is registered only while Telescope is enabled (never in
// production), so schedule it only then; keep a day of entries.
if (config('telescope.enabled')) {
    Schedule::command('telescope:prune --hours=24')->daily();
}

// Pull ICT equipment from the IMS every hour; skip a run if the last is still going.
Schedule::command('pmss:sync-ims')->hourly()->withoutOverlapping();

// Send and follow IMS registration requests for equipment that is not in IMS yet.
Schedule::command('pmss:registrations')->everyFifteenMinutes()->withoutOverlapping();
