<?php

use App\Livewire\Schedule\Index;
use App\Models\Devices;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Models\User;
use App\Services\Documents\VisitSheet;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->user = User::factory()->create(['name' => 'Tess Tech']);
    $this->visit = MaintenanceVisits::factory()->create(['assigned_to' => $this->user->id, 'location' => 'Records Office', 'visit_on' => '2026-06-20']);
});

function onSheet(MaintenanceVisits $visit, Devices $device, ?MaintenanceLogs $log = null): void
{
    $visit->visitDevices()->create(['device_id' => $device->id, 'maintenance_log_id' => $log?->id]);
}

it('streams a PDF to the technician and to an administrator', function (bool $admin) {
    onSheet($this->visit, serviceableDevice());
    $user = $admin ? User::factory()->admin()->create() : $this->user;

    $response = $this->actingAs($user)->get(route('schedule.visit-sheet', $this->visit))->assertOk();

    expect($response->headers->get('content-type'))->toBe('application/pdf')
        ->and($response->headers->get('content-disposition'))->toContain("visit-sheet-{$this->visit->id}.pdf")
        ->and($response->getContent())->toStartWith('%PDF');
})->with([false, true]);

it('is refused to other staff, guests and for a visit that does not exist', function () {
    $this->get(route('schedule.visit-sheet', $this->visit))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('schedule.visit-sheet', $this->visit))->assertForbidden();
    $this->actingAs($this->user)->get('/schedule/visits/999999/sheet')->assertNotFound();
});

it('limits how often a sheet can be made', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 30) as $request) {
        $this->get(route('schedule.visit-sheet', $this->visit))->assertForbidden();
    }

    $this->get(route('schedule.visit-sheet', $this->visit))->assertTooManyRequests();
});

it('holds the visit and each device as plain text', function () {
    $device = serviceableDevice(['description' => 'Front desk printer', 'property_number' => null, 'serial_number' => 'SN-1', 'location_detail' => 'Room 4', 'custodian_name' => null]);
    onSheet($this->visit, $device);
    $this->visit->update(['note' => 'Bring toner']);

    $data = app(VisitSheet::class)->data($this->visit->fresh(), 'Ada');

    expect($data)->toMatchArray(['office' => 'Records Office', 'date' => 'June 20, 2026', 'technician' => 'Tess Tech', 'note' => 'Bring toner', 'generatedBy' => 'Ada'])
        ->and($data['devices'])->toBe([[
            'description' => 'Front desk printer', 'property_number' => '', 'serial_number' => 'SN-1', 'room' => 'Room 4', 'custodian' => '', 'done' => false, 'unavailable' => false,
        ]]);
});

it('marks devices done, or unavailable when they can no longer be serviced', function () {
    $done = serviceableDevice();
    $doneThenReturned = Devices::factory()->returned()->mapped()->create();
    $returned = Devices::factory()->returned()->mapped()->create();
    $deleted = serviceableDevice();
    onSheet($this->visit, $done, MaintenanceLogs::factory()->completed()->create(['device_id' => $done->id]));
    onSheet($this->visit, $doneThenReturned, MaintenanceLogs::factory()->completed()->create(['device_id' => $doneThenReturned->id]));
    onSheet($this->visit, $returned);
    onSheet($this->visit, $deleted);
    $deleted->delete();

    $devices = app(VisitSheet::class)->data($this->visit->fresh(), 'Ada')['devices'];

    expect(array_map(fn (array $row): array => [$row['done'], $row['unavailable']], $devices))
        ->toBe([[true, false], [true, false], [false, true], [false, true]]);
});

it('prints the office, technician, note and each device', function () {
    $done = serviceableDevice(['property_number' => 'PN-DONE']);
    onSheet($this->visit, $done, MaintenanceLogs::factory()->completed()->create(['device_id' => $done->id]));
    onSheet($this->visit, Devices::factory()->returned()->mapped()->create(['property_number' => 'PN-GONE']));
    onSheet($this->visit, serviceableDevice(['property_number' => 'PN-WAIT', 'custodian_name' => 'Juan Cruz']));
    $this->visit->update(['note' => 'Bring toner']);

    $text = pdfText($this->actingAs($this->user)->get(route('schedule.visit-sheet', $this->visit))->getContent());

    expect($text)->toContain('Records Office', 'June 20, 2026', 'Tess Tech', 'Bring toner', 'PN-DONE', 'Serviced', 'PN-GONE', 'Not serviceable', 'PN-WAIT', 'Juan Cruz');
});

it('prints a visit with no office and no equipment', function () {
    $this->visit->update(['location' => null]);

    $text = pdfText($this->actingAs($this->user)->get(route('schedule.visit-sheet', $this->visit))->getContent());

    expect($text)->toContain('No office recorded', 'No equipment on this visit.');
});

it('offers the sheet on the schedule only to those who may open it', function (string $who, bool $offered) {
    onSheet($this->visit, serviceableDevice());
    $user = match ($who) {
        'technician' => $this->user,
        'administrator' => User::factory()->admin()->create(),
        'other' => User::factory()->create(),
    };

    $page = Livewire\Livewire::actingAs($user)->test(Index::class)->call('openDay', '2026-06-20');

    $link = 'href="'.route('schedule.visit-sheet', $this->visit).'"';
    $offered ? $page->assertSeeHtml($link) : $page->assertDontSeeHtml($link);
})->with([['technician', true], ['administrator', true], ['other', false]]);
