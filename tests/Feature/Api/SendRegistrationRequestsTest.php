<?php

use App\Enums\ApiAbility;
use App\Enums\RegistrationStatus;
use App\Jobs\SubmitRegistrationRequest;
use App\Models\Devices;
use App\Models\RegistrationRequests;
use App\Models\User;
use App\Services\RegistrationOutbox;
use Illuminate\Bus\UniqueLock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token']);
});

/** POSTs to the send endpoint as IMS would, with a fresh guard as a new request has. */
function callSend(): TestResponse
{
    $token = User::factory()->create()->createToken('ims', [ApiAbility::SendRegistrationRequests->value])->plainTextToken;
    app('auth')->forgetGuards();

    return test()->withToken($token)->postJson(route('api.v1.registration-requests.send'));
}

it('queues exactly the devices that are waiting to be sent', function () {
    Queue::fake();
    $waiting = [deviceWaitingToBeSent(), deviceWaitingToBeSent()];
    Devices::factory()->unregistered()->create(); // no equipment type
    Devices::factory()->mapped()->create(); // already in IMS
    deviceWaitingToBeSent()->update(['registration_status' => RegistrationStatus::Submitted]);
    deviceWaitingToBeSent()->update(['registration_status' => RegistrationStatus::Rejected]);
    RegistrationRequests::factory()->for(deviceWaitingToBeSent(), 'device')->create(['status' => RegistrationStatus::Failed]);

    callSend()->assertStatus(202)->assertExactJson(['data' => ['queued' => 2]]);

    Queue::assertPushed(SubmitRegistrationRequest::class, 2);
    expect(Queue::pushed(SubmitRegistrationRequest::class)->pluck('deviceId')->sort()->values()->all())
        ->toBe([$waiting[0]->id, $waiting[1]->id]);
});

it('only queues: nothing is sent to IMS inside the request', function () {
    config(['queue.default' => 'database']);
    deviceWaitingToBeSent();

    callSend()->assertStatus(202)->assertExactJson(['data' => ['queued' => 1]]);

    Http::assertNothingSent();
    expect(DB::table('jobs')->count())->toBe(1)
        ->and(RegistrationRequests::count())->toBe(0);
});

it('does not count a device whose job is already waiting', function () {
    Queue::fake();
    $held = deviceWaitingToBeSent();
    (new UniqueLock(Cache::store()))->acquire(new SubmitRegistrationRequest($held->id));
    deviceWaitingToBeSent();

    callSend()->assertExactJson(['data' => ['queued' => 1]]);
    callSend()->assertExactJson(['data' => ['queued' => 0]]);

    Queue::assertPushed(SubmitRegistrationRequest::class, 1);
});

it('counts a device again only once its job is finished', function (int $status, int $queuedAgain) {
    config(['queue.default' => 'database']);
    Http::fake(['https://ims.test/*' => Http::response(['data' => ['id' => 77]], $status)]);
    $device = deviceWaitingToBeSent();
    callSend();

    $this->artisan('queue:work --once')->assertSuccessful();
    $device->fresh()->update(['registration_status' => RegistrationStatus::Pending]);
    RegistrationRequests::query()->update(['status' => RegistrationStatus::Pending]);

    callSend()->assertExactJson(['data' => ['queued' => $queuedAgain]]);
})->with([
    'sent, so its job is gone' => [201, 1],
    'waiting to retry after a server error' => [500, 0],
]);

it('reports zero when nothing is waiting', function () {
    Queue::fake();

    callSend()->assertStatus(202)->assertExactJson(['data' => ['queued' => 0]]);
    Queue::assertNothingPushed();
});

it('reports zero and keeps the timer unset while IMS is not configured', function () {
    Queue::fake();
    config(['services.ims.token' => null]);
    deviceWaitingToBeSent();

    callSend()->assertStatus(202)->assertExactJson(['data' => ['queued' => 0]]);

    Queue::assertNothingPushed();
    expect(app(RegistrationOutbox::class)->lastSentAt())->toBeNull();
});

/** Whether the scheduler would start this command right now: its cron expression and its real filters. */
function scheduleWouldRun(string $command): bool
{
    $event = scheduledEvent($command);

    return $event->isDue(app()) && $event->filtersPass(app());
}

it('sends automatically when nothing was ever sent', function () {
    $this->travelTo('2026-12-22 10:00:00');

    expect(scheduleWouldRun('pmss:registrations --send'))->toBeTrue();
});

it('waits 15 minutes after a send asked for through the API', function () {
    Queue::fake();
    $this->travelTo('2026-12-22 10:10:03');

    callSend()->assertStatus(202);

    expect(app(RegistrationOutbox::class)->nextSendAt()->format('H:i'))->toBe('10:25');

    foreach (['10:15', '10:20'] as $time) {
        $this->travelTo("2026-12-22 {$time}:00");
        expect(scheduleWouldRun('pmss:registrations --send'))->toBeFalse();
    }

    $this->travelTo('2026-12-22 10:25:00');
    expect(scheduleWouldRun('pmss:registrations --send'))->toBeTrue();
});

it('never postpones the status check, however often the API is called', function () {
    Queue::fake();

    foreach (['10:05', '10:10', '10:14'] as $time) {
        $this->travelTo("2026-12-22 {$time}:00");
        callSend()->assertStatus(202);
    }

    $this->travelTo('2026-12-22 10:15:00');
    expect(scheduleWouldRun('pmss:registrations --poll'))->toBeTrue()
        ->and(scheduleWouldRun('pmss:registrations --send'))->toBeFalse();
    Http::assertNothingSent();
});

it('sends, checks or does both depending on the option', function (string $command, bool $sends, bool $polls) {
    Queue::fake();
    Http::fake(['https://ims.test/*' => Http::response(['data' => ['status' => 'pending']])]);
    deviceWaitingToBeSent();
    RegistrationRequests::factory()->submitted()->create(['ims_request_id' => 77]);

    $this->artisan($command)->assertSuccessful();

    Queue::assertPushed(SubmitRegistrationRequest::class, $sends ? 1 : 0);
    Http::assertSentCount($polls ? 1 : 0);
    expect(app(RegistrationOutbox::class)->lastSentAt() !== null)->toBe($sends);
})->with([
    'send' => ['pmss:registrations --send', true, false],
    'poll' => ['pmss:registrations --poll', false, true],
    'neither option' => ['pmss:registrations', true, true],
]);
