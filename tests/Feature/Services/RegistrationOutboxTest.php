<?php

use App\Enums\DeviceSource;
use App\Enums\RegistrationStatus;
use App\Jobs\SubmitRegistrationRequest;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\RegistrationRequests;
use App\Services\RegistrationOutbox;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token']);
    Http::preventStrayRequests();
});

function paperOnlyPrinter(): Devices
{
    $printer = EquipmentTypes::factory()->create(['code' => 'printer']);

    return Devices::factory()->unregistered()->ofType($printer)->create([
        'description' => 'Old printer in storage', 'serial_number' => 'PR-77', 'location' => 'Storage', 'location_detail' => 'Shelf 2',
    ]);
}

/**
 * @param  array<string, mixed>  $state
 */
function fakeImsRequestStatus(int $imsId, array $state): void
{
    Http::fake([
        "https://ims.test/api/v1/property-registration-requests/{$imsId}" => Http::response(['data' => ['id' => $imsId, ...$state]]),
    ]);
}

it('submits a paper-only device to IMS and marks it submitted', function () {
    $device = paperOnlyPrinter();
    Http::fake([
        'https://ims.test/api/v1/property-registration-requests' => Http::response(['data' => ['id' => 77, 'status' => 'pending']], 201),
    ]);

    app(RegistrationOutbox::class)->submit($device->id);

    Http::assertSent(fn (Request $request) => $request['external_ref'] === "pmss-device-{$device->id}-1"
        && $request['equipment_type_code'] === 'printer'
        && $request['description'] === 'Old printer in storage'
        && $request['location_text'] === 'Storage, Shelf 2'
        && ! array_key_exists('brand', $request->data()) === blank($device->brand));
    expect($device->fresh()->registration_status)->toBe(RegistrationStatus::Submitted)
        ->and($device->latestRegistrationRequest->ims_request_id)->toBe(77);
});

it('keeps the device pending and stops retrying when IMS rejects the payload', function () {
    $device = paperOnlyPrinter();
    Http::fake([
        'https://ims.test/api/v1/property-registration-requests' => Http::response(['message' => 'The description field is required.'], 422),
    ]);

    app(RegistrationOutbox::class)->submit($device->id);

    $request = $device->latestRegistrationRequest;
    expect($device->fresh()->registration_status)->toBe(RegistrationStatus::Pending)
        ->and($request->status)->toBe(RegistrationStatus::Failed)
        ->and($request->last_error)->toContain('422')
        ->and($request->last_error)->not->toContain('pmss-token');

    Queue::fake([SubmitRegistrationRequest::class]);
    app(RegistrationOutbox::class)->dispatchPending();
    Queue::assertNothingPushed();
});

it('lets the job retry when IMS has a server error', function () {
    $device = paperOnlyPrinter();
    Http::fake([
        'https://ims.test/api/v1/property-registration-requests' => Http::response([], 500),
    ]);

    app(RegistrationOutbox::class)->submit($device->id);
})->throws(RequestException::class);

it('queues only paper-only devices that are waiting and have a type', function () {
    Queue::fake([SubmitRegistrationRequest::class]);
    $waiting = paperOnlyPrinter();
    Devices::factory()->unregistered()->create();
    Devices::factory()->mapped()->create();

    app(RegistrationOutbox::class)->dispatchPending();

    Queue::assertPushed(SubmitRegistrationRequest::class, 1);
    Queue::assertPushed(SubmitRegistrationRequest::class, fn (SubmitRegistrationRequest $job) => $job->deviceId === $waiting->id);
});

it('queues nothing while IMS is not configured', function () {
    Queue::fake([SubmitRegistrationRequest::class]);
    config(['services.ims.token' => null]);
    paperOnlyPrinter();

    app(RegistrationOutbox::class)->dispatchPending();

    Queue::assertNothingPushed();
});

it('records the reason when IMS rejects the request', function () {
    $device = paperOnlyPrinter();
    $device->update(['registration_status' => RegistrationStatus::Submitted]);
    RegistrationRequests::factory()->submitted()->for($device, 'device')->create(['ims_request_id' => 77]);
    fakeImsRequestStatus(77, ['status' => 'rejected', 'reason' => 'No paper record found']);

    app(RegistrationOutbox::class)->pollSubmitted();

    expect($device->fresh()->registration_status)->toBe(RegistrationStatus::Rejected)
        ->and($device->latestRegistrationRequest->reason)->toBe('No paper record found');
});

it('keeps waiting while IMS has accepted but not finalized the record', function (string $status) {
    $device = paperOnlyPrinter();
    $device->update(['registration_status' => RegistrationStatus::Submitted]);
    RegistrationRequests::factory()->submitted()->for($device, 'device')->create(['ims_request_id' => 77]);
    fakeImsRequestStatus(77, ['status' => $status, 'property_document_line_id' => null, 'property_number' => null]);

    app(RegistrationOutbox::class)->pollSubmitted();

    expect($device->fresh()->registration_status)->toBe(RegistrationStatus::Submitted);
})->with(['accepted', 'pending']);

it('links the original device to the finalized IMS record and keeps its history', function () {
    $device = paperOnlyPrinter();
    $device->update(['registration_status' => RegistrationStatus::Submitted]);
    $log = MaintenanceLogs::factory()->for($device, 'device')->completed()->create();
    RegistrationRequests::factory()->submitted()->for($device, 'device')->create(['ims_request_id' => 77]);
    fakeImsRequestStatus(77, ['status' => 'accepted', 'property_document_line_id' => 900, 'property_number' => 'PAR-2026-0900']);

    app(RegistrationOutbox::class)->pollSubmitted();

    $device->refresh();
    expect($device->registration_status)->toBe(RegistrationStatus::Linked)
        ->and($device->ims_property_line_id)->toBe(900)
        ->and($device->property_number)->toBe('PAR-2026-0900')
        ->and($device->maintenanceLogs()->pluck('id')->all())->toBe([$log->id]);
});

it('merges a copy the hourly sync already created for the same IMS record', function () {
    $device = paperOnlyPrinter();
    $device->update(['registration_status' => RegistrationStatus::Submitted]);
    $originalLog = MaintenanceLogs::factory()->for($device, 'device')->completed()->create();
    $copy = Devices::factory()->create(['ims_property_line_id' => 900, 'property_number' => 'PAR-2026-0900']);
    $copyLog = MaintenanceLogs::factory()->for($copy, 'device')->completed()->create();
    RegistrationRequests::factory()->submitted()->for($device, 'device')->create(['ims_request_id' => 77]);
    fakeImsRequestStatus(77, ['status' => 'accepted', 'property_document_line_id' => 900, 'property_number' => 'PAR-2026-0900']);

    app(RegistrationOutbox::class)->pollSubmitted();

    $device->refresh();
    expect($device->ims_property_line_id)->toBe(900)
        ->and($device->source)->toBe(DeviceSource::Ims)
        ->and($device->maintenanceLogs()->pluck('id')->sort()->values()->all())->toBe(collect([$originalLog->id, $copyLog->id])->sort()->values()->all())
        ->and(Devices::find($copy->id))->toBeNull();
});

it('resubmits a rejected device under a new reference', function () {
    $device = paperOnlyPrinter();
    $device->update(['registration_status' => RegistrationStatus::Rejected]);
    RegistrationRequests::factory()->rejected()->for($device, 'device')->create(['external_ref' => "pmss-device-{$device->id}-1"]);

    $outbox = app(RegistrationOutbox::class);
    expect($outbox->canResubmit($device->fresh()))->toBeTrue();

    $request = $outbox->resubmit($device->fresh());

    expect($request->external_ref)->toBe("pmss-device-{$device->id}-2")
        ->and($device->fresh()->registration_status)->toBe(RegistrationStatus::Pending);
});

it('keeps the location within the length IMS accepts', function () {
    $device = paperOnlyPrinter();
    $device->update(['location' => str_repeat('ñ', 200), 'location_detail' => str_repeat('é', 200)]);
    Http::fake([
        'https://ims.test/api/v1/property-registration-requests' => Http::response(['data' => ['id' => 77, 'status' => 'pending']], 201),
    ]);

    app(RegistrationOutbox::class)->submit($device->id);

    Http::assertSent(fn (Request $request) => $request['location_text'] === str_repeat('ñ', 200).', '.str_repeat('é', 53));
});

it('checks the request that has waited longest first', function () {
    $recentlyChecked = RegistrationRequests::factory()->create(['status' => RegistrationStatus::Submitted, 'ims_request_id' => 1, 'updated_at' => now()->subMinutes(15)]);
    RegistrationRequests::factory()->create(['status' => RegistrationStatus::Submitted, 'ims_request_id' => 2, 'updated_at' => now()->subHour()]);
    Http::fake([
        'https://ims.test/api/v1/property-registration-requests/2' => Http::response(['data' => ['id' => 2, 'status' => 'pending']]),
        'https://ims.test/api/v1/property-registration-requests/1' => Http::response(['message' => 'Too Many Attempts.'], 429),
    ]);

    app(RegistrationOutbox::class)->pollSubmitted();

    Http::assertSentInOrder([
        fn (Request $request) => str_ends_with($request->url(), '/2'),
        fn (Request $request) => str_ends_with($request->url(), '/1'),
    ]);
    expect($recentlyChecked->fresh()->last_error)->toContain('429');
});

it('moves a checked request to the back of the queue even when nothing changed', function () {
    $this->freezeSecond();
    $request = RegistrationRequests::factory()->submitted()->create(['ims_request_id' => 77, 'last_error' => null, 'updated_at' => now()->subHour()]);
    fakeImsRequestStatus(77, ['status' => 'pending']);

    app(RegistrationOutbox::class)->pollSubmitted();

    expect($request->fresh()->updated_at->equalTo(now()))->toBeTrue();
});

it('moves a request that keeps failing to the back of the queue so it cannot starve the others', function () {
    $this->freezeSecond();
    $request = RegistrationRequests::factory()->submitted()->create(['ims_request_id' => 77, 'last_error' => 'HTTP 404: Not found.', 'updated_at' => now()->subHour()]);
    Http::fake([
        'https://ims.test/api/v1/property-registration-requests/77' => Http::response(['message' => 'Not found.'], 404),
    ]);

    app(RegistrationOutbox::class)->pollSubmitted();

    expect($request->fresh()->updated_at->equalTo(now()))->toBeTrue();
});

it('keeps a rate-limited request in its place in the queue and records why', function () {
    $this->freezeSecond();
    $checkedAt = now()->subHour();
    $request = RegistrationRequests::factory()->submitted()->create(['ims_request_id' => 77, 'last_error' => null, 'updated_at' => $checkedAt]);
    RegistrationRequests::factory()->submitted()->create(['ims_request_id' => 78, 'updated_at' => now()->subMinute()]);
    Http::fake([
        'https://ims.test/api/v1/property-registration-requests/77' => Http::response(['message' => 'Too Many Attempts.'], 429),
    ]);

    app(RegistrationOutbox::class)->pollSubmitted();

    Http::assertSentCount(1); // polling stops at the rate limit
    expect($request->fresh()->last_error)->toContain('429')
        ->and($request->fresh()->updated_at->equalTo($checkedAt))->toBeTrue();
});
