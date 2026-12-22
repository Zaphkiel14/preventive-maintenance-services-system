<?php

use App\Livewire\Devices\RefreshFromIms;
use App\Models\User;
use App\Services\ImsDeviceSync;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/** The scheduled event whose command ends with the given signature. */
function scheduledEvent(string $command): Event
{
    return collect(app(Schedule::class)->events())
        ->sole(fn (Event $event) => str_ends_with((string) $event->command, $command));
}

/** Whether the scheduler would start the hourly sync right now: its cron expression and its real filter. */
function hourlySyncWouldRun(): bool
{
    $event = scheduledEvent('pmss:sync-ims');

    return $event->isDue(app()) && $event->filtersPass(app());
}

beforeEach(function () {
    fakeAreaHierarchy();
});

it('is due when no sync has ever succeeded', function () {
    $this->travelTo('2026-12-22 10:00:00');
    $sync = app(ImsDeviceSync::class);

    expect($sync->lastSyncedAt())->toBeNull()
        ->and($sync->nextSyncAt())->toBeNull()
        ->and($sync->isDue())->toBeTrue()
        ->and(hourlySyncWouldRun())->toBeTrue();
});

it('restarts the hourly timer after a manual refresh', function () {
    fakeImsApi();
    $this->travelTo('2026-12-22 10:40:00');

    Livewire::actingAs(User::factory()->admin()->create())->test(RefreshFromIms::class)->call('refresh');

    expect(app(ImsDeviceSync::class)->nextSyncAt()->format('Y-m-d H:i'))->toBe('2026-12-22 11:40');

    $this->travelTo('2026-12-22 11:00:00');
    expect(app(ImsDeviceSync::class)->isDue())->toBeFalse()
        ->and(hourlySyncWouldRun())->toBeFalse();

    $this->travelTo('2026-12-22 11:35:00');
    expect(hourlySyncWouldRun())->toBeFalse();

    $this->travelTo('2026-12-22 11:40:00');
    expect(hourlySyncWouldRun())->toBeTrue();
});

it('restarts the timer after a scheduled run', function (string $command) {
    fakeImsApi();
    $this->travelTo('2026-12-22 01:40:00');

    $this->artisan($command)->assertSuccessful();

    expect(app(ImsDeviceSync::class)->lastSyncedAt()->format('H:i'))->toBe('01:40')
        ->and(app(ImsDeviceSync::class)->isDue())->toBeFalse();
})->with(['pmss:sync-ims', 'pmss:sync-ims --full']);

it('counts from the minute a run started, not the second it started or finished', function () {
    config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token']);
    Http::fake([
        'https://ims.test/api/v1/ict-items*' => function () {
            $this->travel(4)->minutes(); // a slow run

            return Http::response(['data' => []]);
        },
        'https://ims.test/api/v1/ict-properties*' => Http::response(['data' => []]),
    ]);
    $this->travelTo('2026-12-22 10:00:03');

    app(ImsDeviceSync::class)->run();

    $this->travelTo('2026-12-22 10:59:59');
    expect(app(ImsDeviceSync::class)->isDue())->toBeFalse();

    $this->travelTo('2026-12-22 11:00:00');
    expect(app(ImsDeviceSync::class)->isDue())->toBeTrue();
});

it('leaves the timer alone when a run fails, so it is retried', function () {
    $api = fakeImsApi();
    $this->travelTo('2026-12-22 10:00:00');
    $this->artisan('pmss:sync-ims')->assertSuccessful();
    $api->down = true;
    $this->travelTo('2026-12-22 11:00:00');

    $this->artisan('pmss:sync-ims')->assertFailed();

    expect(app(ImsDeviceSync::class)->lastSyncedAt()->format('H:i'))->toBe('10:00');
    $this->travelTo('2026-12-22 11:05:00');
    expect(hourlySyncWouldRun())->toBeTrue();
});

it('keeps the nightly full sync and the registration check on their own schedules', function () {
    expect(scheduledEvent('pmss:sync-ims')->expression)->toBe('*/5 * * * *')
        ->and(scheduledEvent('pmss:sync-ims --full')->expression)->toBe('40 1 * * *')
        ->and(scheduledEvent('pmss:registrations')->expression)->toBe('*/15 * * * *');
});

it('runs the nightly full sync even right after another sync', function () {
    fakeImsApi();
    $this->travelTo('2026-12-22 01:40:00');
    app(ImsDeviceSync::class)->run();

    expect(scheduledEvent('pmss:sync-ims --full')->filtersPass(app()))->toBeTrue();
});
