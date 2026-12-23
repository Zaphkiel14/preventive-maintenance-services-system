<?php

use App\Enums\DeviceSource;
use App\Enums\ImsDocumentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Devices;
use App\Models\ImsItemTypeMappings;
use App\Models\MaintenanceLogs;
use App\Models\User;
use App\Services\ImsDeviceSync;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token']);
    Http::preventStrayRequests();
});

/**
 * One IMS ict-properties row, in the shape the IMS orchestrator agreed.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function imsUnit(array $overrides = []): array
{
    return array_merge([
        'id' => 501,
        'inventory_item_id' => 12,
        'item_name' => 'Desktop Computer Set',
        'property_number' => 'PAR-2026-0001',
        'serial_number' => ' ABC123 ',
        'brand' => 'Dell',
        'model' => 'OptiPlex 7010',
        'date_acquired' => '2025-03-01',
        'document_id' => 40,
        'document_number' => 'PAR-0040',
        'document_type' => 'par',
        'document_status' => 'active',
        'to_name' => 'Juan Dela Cruz',
        'to_position' => 'IT Officer',
        'location' => 'Main Building',
        'location_detail' => 'Server Room',
        'updated_at' => '2026-12-18T08:00:00+08:00',
    ], $overrides);
}

/**
 * @param  list<array<string, mixed>>  $units
 * @param  list<array<string, mixed>>  $items
 */
function fakeIms(array $units, array $items = []): void
{
    Http::fake([
        'https://ims.test/api/v1/ict-items*' => Http::response(['data' => $items, 'next_page_url' => null]),
        'https://ims.test/api/v1/ict-properties*' => Http::response(['data' => $units, 'next_page_url' => null]),
    ]);
}

it('creates a device for a new IMS unit with its cached fields', function () {
    fakeIms([imsUnit()]);

    $result = app(ImsDeviceSync::class)->run();

    expect($result)->toMatchArray(['created' => 1, 'updated' => 0, 'linked' => 0]);

    $device = Devices::sole();
    expect($device->source)->toBe(DeviceSource::Ims)
        ->and($device->ims_property_line_id)->toBe(501)
        ->and($device->ims_inventory_item_id)->toBe(12)
        ->and($device->ims_document_status)->toBe(ImsDocumentStatus::Active)
        ->and($device->property_number)->toBe('PAR-2026-0001')
        ->and($device->serial_number_normalized)->toBe('abc123')
        ->and($device->custodian_name)->toBe('Juan Dela Cruz')
        ->and($device->registration_status)->toBe(RegistrationStatus::NotRequired);
});

it('updates the existing device by IMS line id when the property number changes', function () {
    $device = Devices::factory()->create(['ims_property_line_id' => 501, 'property_number' => 'OLD-1']);
    fakeIms([imsUnit(['property_number' => 'PAR-2026-0099', 'document_status' => 'disposed'])]);

    $result = app(ImsDeviceSync::class)->run();

    expect($result)->toMatchArray(['created' => 0, 'updated' => 1])
        ->and(Devices::count())->toBe(1)
        ->and($device->fresh()->property_number)->toBe('PAR-2026-0099')
        ->and($device->fresh()->ims_document_status)->toBe(ImsDocumentStatus::Disposed)
        ->and($device->fresh()->isLoggable())->toBeFalse();
});

it('links a paper-only device once IMS registers its property number and keeps its history', function () {
    $device = Devices::factory()->unregistered()->create(['property_number' => 'PAR-2026-0001']);
    $log = MaintenanceLogs::factory()->for($device, 'device')->completed()->create();
    fakeIms([imsUnit()]);

    $result = app(ImsDeviceSync::class)->run();

    $device->refresh();
    expect($result['linked'])->toBe(1)
        ->and(Devices::count())->toBe(1)
        ->and($device->source)->toBe(DeviceSource::Ims)
        ->and($device->ims_property_line_id)->toBe(501)
        ->and($device->registration_status)->toBe(RegistrationStatus::Linked)
        ->and($device->maintenanceLogs()->pluck('id')->all())->toBe([$log->id]);
});

it('moves a property number to the IMS line that now holds it', function () {
    $previousHolder = Devices::factory()->create(['ims_property_line_id' => 500, 'property_number' => 'PAR-2026-0001']);
    $newHolder = Devices::factory()->create(['ims_property_line_id' => 501, 'property_number' => 'PAR-2026-0002']);
    fakeIms([imsUnit(['id' => 501, 'property_number' => 'PAR-2026-0001'])]);

    app(ImsDeviceSync::class)->run();

    expect($newHolder->fresh()->property_number)->toBe('PAR-2026-0001')
        ->and($previousHolder->fresh()->property_number)->toBeNull();
});

it('marks a submitted device as linked when IMS returns its line', function () {
    $device = Devices::factory()->create([
        'ims_property_line_id' => 501,
        'registration_status' => RegistrationStatus::Submitted,
    ]);
    fakeIms([imsUnit()]);

    app(ImsDeviceSync::class)->run();

    expect($device->fresh()->registration_status)->toBe(RegistrationStatus::Linked);
});

it('stores an unknown IMS document status as empty so the device cannot be logged', function () {
    fakeIms([imsUnit(['document_status' => 'archived'])]);

    app(ImsDeviceSync::class)->run();

    expect(Devices::sole()->ims_document_status)->toBeNull();
});

it('asks IMS only for units changed since the newest stored IMS timestamp', function () {
    Devices::factory()->create(['ims_updated_at' => '2026-12-18 09:30:00']);
    Devices::factory()->create(['ims_updated_at' => '2026-12-17 09:30:00']);
    fakeIms([]);

    app(ImsDeviceSync::class)->run();

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/api/v1/ict-properties')
        && str_starts_with((string) ($request->data()['updated_since'] ?? ''), '2026-12-18T09:30:00'));
});

it('pulls every unit without a cursor on a full sync', function () {
    Devices::factory()->create(['ims_updated_at' => '2026-12-18 09:30:00']);
    fakeIms([]);

    app(ImsDeviceSync::class)->run(full: true);

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/api/v1/ict-properties')
        && ! array_key_exists('updated_since', $request->data()));
});

it('refreshes the item name on existing mappings without creating new ones', function () {
    $mapping = ImsItemTypeMappings::factory()->create(['ims_inventory_item_id' => 12, 'ims_item_name' => 'Old name']);
    fakeIms([], [
        ['id' => 12, 'item_code' => 'ICT-012', 'name' => 'Desktop Computer Set'],
        ['id' => 13, 'item_code' => 'ICT-013', 'name' => 'Laser Printer'],
    ]);

    $result = app(ImsDeviceSync::class)->run();

    expect($result['mappings'])->toBe(1)
        ->and(ImsItemTypeMappings::count())->toBe(1)
        ->and($mapping->fresh()->ims_item_name)->toBe('Desktop Computer Set')
        ->and($mapping->fresh()->ims_item_code)->toBe('ICT-012');
});

it('fails the sync command when the IMS is not configured', function () {
    config(['services.ims.url' => null]);

    $this->artisan('pmss:sync-ims')
        ->expectsOutputToContain('not configured')
        ->assertFailed();
});

it('reports the sync counts from the command', function () {
    fakeIms([imsUnit()]);

    $this->artisan('pmss:sync-ims')
        ->expectsOutputToContain('1 created')
        ->assertSuccessful();
});

it('makes a unit read-only when a full sync no longer lists it, and restores it when it returns', function () {
    $gone = Devices::factory()->create(['ims_property_line_id' => 900, 'last_synced_at' => now()->subDay()]);
    $paperOnly = Devices::factory()->unregistered()->create();
    $log = MaintenanceLogs::factory()->for($gone, 'device')->completed()->create();
    fakeIms([imsUnit()]);

    $result = app(ImsDeviceSync::class)->run(full: true);

    expect($result)->toMatchArray(['created' => 1, 'retired' => 1])
        ->and($gone->fresh()->isReadOnly())->toBeTrue()
        ->and($gone->fresh()->isLoggable())->toBeFalse()
        ->and(Devices::readOnly()->pluck('id')->all())->toBe([$gone->id])
        ->and($gone->maintenanceLogs()->pluck('id')->all())->toBe([$log->id])
        ->and($paperOnly->fresh()->isReadOnly())->toBeFalse();

    Http::swap(new Factory);
    fakeIms([imsUnit(), imsUnit(['id' => 900, 'property_number' => 'PAR-2026-0900'])]);
    app(ImsDeviceSync::class)->run(full: true);

    expect($gone->fresh()->ims_document_status)->toBe(ImsDocumentStatus::Active);
});

it('retires nothing when the listing cannot be trusted as complete', function (bool $full, array $units) {
    $device = Devices::factory()->create(['ims_property_line_id' => 900, 'last_synced_at' => now()->subDay()]);
    fakeIms($units);

    $result = app(ImsDeviceSync::class)->run(full: $full);

    expect($result['retired'])->toBe(0)
        ->and($device->fresh()->ims_document_status)->toBe(ImsDocumentStatus::Active);
})->with([
    'incremental sync' => [false, fn () => [imsUnit()]],
    'empty full listing' => [true, []],
    'unit repeated across pages' => [true, fn () => [imsUnit(), imsUnit()]],
]);

it('retires nothing when a later page of a full sync fails', function () {
    $device = Devices::factory()->create(['ims_property_line_id' => 900, 'last_synced_at' => now()->subDay()]);
    Http::fake([
        'https://ims.test/api/v1/ict-items*' => Http::response(['data' => [], 'next_page_url' => null]),
        'https://ims.test/api/v1/ict-properties?page=2*' => Http::response([], 500),
        'https://ims.test/api/v1/ict-properties*' => Http::response(['data' => [imsUnit()], 'next_page_url' => 'https://ims.test/api/v1/ict-properties?page=2']),
    ]);

    expect(fn () => app(ImsDeviceSync::class)->run(full: true))->toThrow(RequestException::class)
        ->and($device->fresh()->ims_document_status)->toBe(ImsDocumentStatus::Active)
        ->and(Devices::count())->toBe(1);
    Http::assertSentCount(3);
});

it('retires nothing when a later page is not a listing at all', function () {
    $device = Devices::factory()->create(['ims_property_line_id' => 900, 'last_synced_at' => now()->subDay()]);
    Http::fake([
        'https://ims.test/api/v1/ict-items*' => Http::response(['data' => [], 'next_page_url' => null]),
        'https://ims.test/api/v1/ict-properties?page=2*' => Http::response('<html>Down for maintenance</html>'),
        'https://ims.test/api/v1/ict-properties*' => Http::response(['data' => [imsUnit()], 'next_page_url' => 'https://ims.test/api/v1/ict-properties?page=2']),
    ]);

    expect(fn () => app(ImsDeviceSync::class)->run(full: true))->toThrow(RuntimeException::class, 'not a list')
        ->and($device->fresh()->ims_document_status)->toBe(ImsDocumentStatus::Active);
});

it('gets each unit of a two-page full sync once and clears the status of units IMS no longer lists', function () {
    $stillListed = Devices::factory()->create(['ims_property_line_id' => 502, 'last_synced_at' => now()->subDay()]);
    $gone = Devices::factory()->create(['ims_property_line_id' => 900, 'last_synced_at' => now()->subDay()]);
    Http::fake([
        'https://ims.test/api/v1/ict-items*' => Http::response(['data' => [], 'next_page_url' => null]),
        'https://ims.test/api/v1/ict-properties?page=2*' => Http::response(['data' => [imsUnit(['id' => 502, 'property_number' => 'PAR-2026-0002'])], 'next_page_url' => null]),
        'https://ims.test/api/v1/ict-properties*' => Http::response(['data' => [imsUnit()], 'next_page_url' => 'https://ims.test/api/v1/ict-properties?page=2']),
    ]);

    $result = app(ImsDeviceSync::class)->run(full: true);

    expect($result)->toMatchArray(['created' => 1, 'retired' => 1])
        ->and(Devices::query()->orderBy('ims_property_line_id')->pluck('ims_property_line_id')->all())->toBe([501, 502, 900])
        ->and($stillListed->fresh()->ims_document_status)->toBe(ImsDocumentStatus::Active)
        ->and($gone->fresh()->ims_document_status)->toBeNull();
});

it('retires with the full sync command and reports how many', function () {
    Devices::factory()->create(['ims_property_line_id' => 900, 'last_synced_at' => now()->subDay()]);
    fakeIms([imsUnit()]);

    $this->artisan('pmss:sync-ims --full')
        ->expectsOutputToContain('1 no longer listed')
        ->assertSuccessful();
});

it('schedules a full sync every night', function () {
    $event = collect(app(Schedule::class)->events())
        ->sole(fn (Event $event) => str_contains((string) $event->command, 'pmss:sync-ims --full'));

    expect($event->expression)->toBe('40 1 * * *');
});

it('treats a renewed unit as read-only', function () {
    $device = Devices::factory()->create(['ims_document_status' => ImsDocumentStatus::Renewed]);

    expect($device->isReadOnly())->toBeTrue()
        ->and(Devices::readOnly()->pluck('id')->all())->toBe([$device->id]);
});

it('tells the reader on the device page that IMS no longer lists the unit', function () {
    fakeAreaHierarchy();
    $device = Devices::factory()->create(['ims_document_status' => null]);

    $this->actingAs(User::factory()->create())->get(route('devices.show', $device))
        ->assertOk()
        ->assertSee('No longer listed')
        ->assertSee('The inventory system no longer lists it, so maintenance cannot be recorded.');
});
