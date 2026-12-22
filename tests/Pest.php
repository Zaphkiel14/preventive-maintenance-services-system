<?php

use App\Models\Devices;
use App\Models\EquipmentTypes;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // No test may reach a real external system, whatever .env holds.
        Http::preventStrayRequests();
        config(['services.administrative_areas.url' => 'https://areas.invalid/api/administrative-areas']);
    })
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Fakes the administrative areas API:
 * Finance Office (6) → Accounting Section (48) → Billing Unit (70), Allied Office (3) → Admitting Unit (65),
 * and Lost Unit (99), whose parent the API does not list.
 */
function fakeAreaHierarchy(): void
{
    config(['services.administrative_areas.url' => 'https://areas.test/api/administrative-areas']);

    Http::fake([
        'areas.test/*' => Http::response(['data' => [
            ['id' => 48, 'name' => 'Accounting Section', 'abbreviation' => 'AS', 'type' => 'section', 'parent_id' => 6],
            ['id' => 6, 'name' => 'Finance Office', 'abbreviation' => 'FO', 'type' => 'office', 'parent_id' => null],
            ['id' => 70, 'name' => 'Billing Unit', 'abbreviation' => null, 'type' => 'unit', 'parent_id' => 48],
            ['id' => 3, 'name' => 'Allied Office', 'abbreviation' => 'ALLIED', 'type' => 'office', 'parent_id' => null],
            ['id' => 65, 'name' => 'Admitting Unit', 'abbreviation' => 'AU', 'type' => 'unit', 'parent_id' => 3],
            ['id' => 99, 'name' => 'Lost Unit', 'abbreviation' => null, 'type' => 'unit', 'parent_id' => 12345],
        ]]),
    ]);
}

/**
 * An areas API that can be taken down and brought back mid-test. Set ->down to an 'area outages' dataset value;
 * null answers with one office named ->office.
 */
function fakeSwitchableAreasApi(): stdClass
{
    $api = (object) ['down' => null, 'office' => 'Records Office'];
    config(['services.administrative_areas.url' => 'https://switch.test/api/administrative-areas']);

    Http::fake([
        'switch.test/*' => fn ($request) => match ($api->down) {
            'server error' => Http::response([], 500),
            'unreachable' => Http::failedConnection()($request),
            'no data' => Http::response(['message' => 'Maintenance']),
            default => Http::response(['data' => [
                ['id' => 1, 'name' => $api->office, 'abbreviation' => null, 'type' => 'office', 'parent_id' => null],
            ]]),
        },
    ]);

    return $api;
}

dataset('area outages', ['server error', 'unreachable', 'no data']);

/**
 * A configured IMS listing one unit. Set ->down to true to answer every call with a 500 whose body must never reach
 * a user, and ->requestsDown to fail only the registration status checks.
 */
function fakeImsApi(): stdClass
{
    $api = (object) ['down' => false, 'requestsDown' => false];
    config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token']);
    $answer = fn (array $body, bool $down) => $down ? Http::response(['message' => 'SECRET-BODY'], 500) : Http::response($body);

    Http::fake([
        'https://ims.test/api/v1/ict-items*' => fn () => $answer(['data' => [], 'next_page_url' => null], $api->down),
        'https://ims.test/api/v1/ict-properties*' => fn () => $answer(['data' => [[
            'id' => 501, 'item_name' => 'Desktop Computer Set', 'property_number' => 'PAR-2026-0001',
            'document_status' => 'active', 'updated_at' => '2026-12-18T08:00:00+08:00',
        ]], 'next_page_url' => null], $api->down),
        'https://ims.test/api/v1/property-registration-requests/*' => fn () => $answer(['data' => ['status' => 'pending']], $api->requestsDown),
    ]);

    return $api;
}

/** The scheduled event whose command ends with the given signature. */
function scheduledEvent(string $command): Event
{
    return collect(app(Schedule::class)->events())
        ->sole(fn (Event $event) => str_ends_with((string) $event->command, $command));
}

/** A paper-only unit that is ready to be sent to IMS for registration. */
function deviceWaitingToBeSent(): Devices
{
    return Devices::factory()->unregistered()->ofType(EquipmentTypes::factory()->create())->create([
        'description' => 'PRIVATE-DESCRIPTION', 'serial_number' => null,
    ]);
}
