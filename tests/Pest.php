<?php

use App\Enums\ChecklistAnswer;
use App\Enums\DeviceCondition;
use App\Livewire\MaintenanceLogs\Create as MaintenanceLogCreate;
use App\Livewire\MaintenanceLogs\Edit as MaintenanceLogEdit;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogFields;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Database\Seeders\ComputerMaintenanceChecklistSeeder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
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

/** Run the Computer Maintenance Checklist seeder and return the desktop checklist it added. */
function seededComputerChecklist(string $typeCode = 'desktop'): ChecklistTemplates
{
    test()->seed(ComputerMaintenanceChecklistSeeder::class);

    return ChecklistTemplates::query()
        ->whereRelation('equipmentType', 'code', $typeCode)
        ->where('name', 'Computer Maintenance Checklist')
        ->sole();
}

/** A serviceable desktop whose active checklist is the seeded computer checklist. */
function desktopWithComputerChecklist(array $attributes = []): Devices
{
    $template = seededComputerChecklist();

    return Devices::factory()->mapped($template->equipmentType)->create($attributes);
}

/** Start (or resume) a draft for the device, signed in as the user. */
function startDraft(User $user, Devices $device): MaintenanceLogs
{
    test()->actingAs($user);
    Livewire::test(MaintenanceLogCreate::class, ['device' => $device])->call('start')->assertHasNoErrors();

    return MaintenanceLogs::query()->draft()->where('device_id', $device->id)->where('performed_by', $user->id)->sole();
}

/**
 * A passing answer and no remarks for every item of the log, keyed by item id.
 *
 * @return array<int, array{response: string, remarks: string}>
 */
function passingAnswers(MaintenanceLogs $log): array
{
    return $log->items()->get()->mapWithKeys(fn (MaintenanceLogItems $item): array => [$item->id => [
        // Number and text items have no choices and are left unanswered.
        'response' => collect(ChecklistAnswer::forType($item->response_type))->first()->value ?? '',
        'remarks' => '',
    ]])->all();
}

/**
 * Complete the draft with a passing answer everywhere; $set overrides or adds Livewire properties.
 *
 * @param  array<string, mixed>  $set
 */
function completeDraft(MaintenanceLogs $log, array $set = []): MaintenanceLogs
{
    $page = Livewire::test(MaintenanceLogEdit::class, ['log' => $log])
        ->set('form.answers', passingAnswers($log))
        ->set('form.condition_after', DeviceCondition::Serviceable->value);

    foreach ($set as $property => $value) {
        $page->set($property, $value);
    }

    $page->call('complete')->assertHasNoErrors();

    return $log->refresh();
}

/** The log's header field with this label. */
function logField(MaintenanceLogs $log, string $label): MaintenanceLogFields
{
    return $log->fields()->where('label', $label)->sole();
}

/** A real PNG (or JPEG) of the given size. */
function imageBytes(int $width = 20, int $height = 20, string $type = 'png'): string
{
    $image = imagecreatetruecolor($width, $height);
    ob_start();
    $type === 'png' ? imagepng($image) : imagejpeg($image);

    return (string) ob_get_clean();
}

/**
 * The text drawn on the pages of a dompdf PDF, one space between the pieces dompdf draws.
 */
function pdfText(string $pdf): string
{
    // Exactly one newline on each side: compressed data may itself end in a carriage return.
    preg_match_all('/stream\n(.*?)\nendstream/s', $pdf, $streams);
    $text = [];

    foreach ($streams[1] as $stream) {
        $content = @gzuncompress($stream);
        $content = $content === false ? $stream : $content;
        preg_match_all('/\bBT\b.*?\bET\b/s', $content, $blocks);

        foreach ($blocks[0] as $block) {
            preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)/s', $block, $strings);

            foreach ($strings[1] as $string) {
                $string = preg_replace_callback(
                    '/\\\\(.)/s',
                    fn (array $match): string => ['n' => "\n", 'r' => "\r", 't' => "\t"][$match[1]] ?? $match[1],
                    $string,
                );
                $text[] = str_contains($string, "\0") ? mb_convert_encoding($string, 'UTF-8', 'UTF-16BE') : $string;
            }
        }
    }

    return implode(' ', $text);
}

function pdfPageCount(string $pdf): int
{
    return preg_match_all('#/Type\s*/Page\b#', $pdf);
}

/**
 * A device that can be serviced: of an active type with an active checklist. Pass the same type to share it. Give it a
 * `maintenance_cycle_started_on` to make it serviced before.
 *
 * @param  array<string, mixed>  $attributes
 */
function serviceableDevice(array $attributes = [], ?EquipmentTypes $type = null): Devices
{
    if ($type === null) {
        $type = EquipmentTypes::factory()->create();
        ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id, 'is_active' => true]);
    }

    return Devices::factory()->mapped($type)->create(['location' => 'Records Office', ...$attributes]);
}
