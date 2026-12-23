<?php

use App\Services\ImsDeviceSync;
use App\Services\RegistrationOutbox;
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

// Pull ICT equipment from the IMS an hour after the last successful sync, so a manual refresh restarts the timer and a
// failed run is retried five minutes later.
Schedule::command('pmss:sync-ims')->everyFiveMinutes()->when(fn (): bool => app(ImsDeviceSync::class)->isDue())->withoutOverlapping();

// Once a night pull every unit: IMS does not flag units whose item moved into or out of the ICT category as changed.
Schedule::command('pmss:sync-ims --full')->dailyAt('01:40')->withoutOverlapping();

// Equipment that was never serviced is due one interval after it was recorded.
Schedule::command('pmss:refresh-due-dates')->dailyAt('02:00')->withoutOverlapping();

// Send IMS registration requests for equipment that is not in IMS yet, 15 minutes after the last send (IMS can also
// ask for one through the API). Checking the sent ones keeps its own timer, so those calls never postpone it.
Schedule::command('pmss:registrations --send')->everyFiveMinutes()->when(fn (): bool => app(RegistrationOutbox::class)->isSendDue())->withoutOverlapping();
Schedule::command('pmss:registrations --poll')->everyFifteenMinutes()->withoutOverlapping();

// The morning summary of visits and, for administrators, what has slipped. Also prunes old notices.
Schedule::command('pmss:send-reminders')->dailyAt('07:00')->withoutOverlapping();
