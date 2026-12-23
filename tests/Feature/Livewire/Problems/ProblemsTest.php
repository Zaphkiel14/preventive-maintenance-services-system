<?php

use App\Enums\ChecklistResponseType;
use App\Enums\DeviceCondition;
use App\Livewire\Problems\Index;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceActions;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->actingAs($this->user = User::factory()->create(['name' => 'Jane Clerk']));
});

/** A completed record on the device, with one item per [type, response]. */
function servicedWith(Devices $device, array $answers = [], string $on = '2026-06-01', array $attributes = []): MaintenanceLogs
{
    $log = MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id, 'performed_at' => "{$on} 10:00:00", ...$attributes]);

    foreach ($answers as [$type, $response]) {
        MaintenanceLogItems::factory()->create(['maintenance_log_id' => $log->id, 'response_type' => $type, 'response' => $response, 'label' => "{$type->value} {$response}"]);
    }

    return $log;
}

/** @return list<int> */
function problemIds(Testable $page, string $list = 'devices'): array
{
    return collect($page->instance()->{$list}->items())->pluck('id')->all();
}

it('is open to staff and closed to guests', function () {
    $this->get(route('problems.index'))->assertOk();
    auth()->logout();
    $this->get(route('problems.index'))->assertRedirect(route('login'));
});

it('lists equipment whose latest completed maintenance found a problem', function (ChecklistResponseType $type, ?string $response, bool $listed) {
    $device = serviceableDevice();
    servicedWith($device, [[$type, $response]]);

    expect(problemIds(Livewire::test(Index::class)))->toBe($listed ? [$device->id] : []);
})->with([
    'failed' => [ChecklistResponseType::PassFail, 'fail', true],
    'answered no' => [ChecklistResponseType::YesNo, 'no', true],
    'non-functional' => [ChecklistResponseType::ComponentStatus, 'non_functional', true],
    'needs replacement' => [ChecklistResponseType::ComponentStatus, 'needs_replacement', true],
    'passed' => [ChecklistResponseType::PassFail, 'pass', false],
    'not applicable' => [ChecklistResponseType::ComponentStatus, 'not_applicable', false],
    'a task not done' => [ChecklistResponseType::TaskDone, 'not_done', false],
    'unanswered' => [ChecklistResponseType::PassFail, null, false],
    'typed "no"' => [ChecklistResponseType::Text, 'no', false],
    'typed "fail"' => [ChecklistResponseType::Number, 'fail', false],
]);

it('clears a problem once a later completed maintenance has none', function () {
    $device = serviceableDevice();
    servicedWith($device, [[ChecklistResponseType::PassFail, 'fail']], '2026-05-01');
    servicedWith($device, [[ChecklistResponseType::PassFail, 'pass']], '2026-06-01');

    expect(problemIds(Livewire::test(Index::class)))->toBe([]);
});

it('judges by the date the work was done, not the order it was recorded', function () {
    $device = serviceableDevice();
    servicedWith($device, [[ChecklistResponseType::PassFail, 'fail']], '2026-06-01');
    servicedWith($device, [[ChecklistResponseType::PassFail, 'pass']], '2026-05-01');

    expect(problemIds(Livewire::test(Index::class)))->toBe([$device->id]);
});

it('keeps the problem while the next maintenance is unfinished, and offers no follow-up then', function () {
    $device = serviceableDevice();
    servicedWith($device, [[ChecklistResponseType::PassFail, 'fail']]);
    $page = Livewire::test(Index::class)->instance();
    expect($page->canFollowUp($page->devices->items()[0]))->toBeTrue();

    MaintenanceLogs::factory()->create(['device_id' => $device->id]);

    $page = Livewire::test(Index::class)->instance();
    expect($page->devices->items())->toHaveCount(1)
        ->and($page->canFollowUp($page->devices->items()[0]))->toBeFalse();
});

it('leaves out equipment that can no longer be serviced', function () {
    $returned = Devices::factory()->returned()->mapped()->create();
    $deleted = serviceableDevice();
    servicedWith($returned, [[ChecklistResponseType::PassFail, 'fail']]);
    servicedWith($deleted, [[ChecklistResponseType::PassFail, 'fail']], attributes: ['condition_after' => DeviceCondition::Unserviceable]);
    $deleted->delete();

    $page = Livewire::test(Index::class);
    expect(problemIds($page))->toBe([])
        ->and(problemIds($page->set('tab', 'unserviceable')))->toBe([]);
});

it('lists equipment left unserviceable by its latest maintenance only', function () {
    $broken = serviceableDevice();
    $fixed = serviceableDevice();
    servicedWith($broken, attributes: ['condition_after' => DeviceCondition::Unserviceable]);
    servicedWith($fixed, on: '2026-05-01', attributes: ['condition_after' => DeviceCondition::Unserviceable]);
    servicedWith($fixed, on: '2026-06-01');

    expect(problemIds(Livewire::test(Index::class)->set('tab', 'unserviceable')))->toBe([$broken->id]);
});

it('lists pending work, longest waiting first, with retired units kept', function () {
    $newer = MaintenanceLogs::factory()->pending()->create(['device_id' => serviceableDevice()->id, 'pending_at' => '2026-06-10']);
    $device = serviceableDevice();
    $older = MaintenanceLogs::factory()->pending()->create(['device_id' => $device->id, 'pending_at' => '2026-06-01']);
    $device->delete();
    MaintenanceLogs::factory()->create();
    MaintenanceLogs::factory()->cancelled()->create();

    expect(problemIds(Livewire::test(Index::class)->set('tab', 'pending'), 'pendingLogs'))->toBe([$older->id, $newer->id]);
});

it('lists parts used on completed maintenance, newest first, within the dates', function () {
    $part = fn (MaintenanceLogs $log, ?string $parts) => MaintenanceActions::factory()->create(['maintenance_log_id' => $log->id, 'parts_used' => $parts]);
    $may = $part(servicedWith(serviceableDevice(), on: '2026-05-31'), 'Toner');
    $june = $part(servicedWith(serviceableDevice(), on: '2026-06-01'), 'Fuser');
    $part(servicedWith(serviceableDevice(), on: '2026-06-02'), null);
    $part(servicedWith(serviceableDevice(), on: '2026-06-02'), '');
    $part(MaintenanceLogs::factory()->create(), 'Draft part');

    $page = Livewire::test(Index::class)->set('tab', 'parts_used');
    expect(problemIds($page, 'actions'))->toBe([$june->id, $may->id])
        ->and(problemIds($page->set('from', '2026-06-01'), 'actions'))->toBe([$june->id])
        ->and(problemIds($page->set('from', '')->set('to', '2026-05-31'), 'actions'))->toBe([$may->id]);
});

it('counts every tab under the search, office and type filters', function (string $filter) {
    $type = EquipmentTypes::factory()->create();

    foreach ([['Room 1', $type, 'PN-KEEP'], ['Room 2', EquipmentTypes::factory()->create(), 'PN-DROP']] as [$office, $deviceType, $number]) {
        $device = serviceableDevice(['location' => $office, 'property_number' => $number], $deviceType);
        $log = servicedWith($device, [[ChecklistResponseType::PassFail, 'fail']], attributes: ['condition_after' => DeviceCondition::Unserviceable]);
        MaintenanceActions::factory()->partReplaced()->create(['maintenance_log_id' => $log->id]);
        MaintenanceLogs::factory()->pending()->create(['device_id' => $device->id]);
    }

    $page = Livewire::test(Index::class);
    expect(array_values($page->instance()->counts))->toBe([2, 2, 2, 2]);

    match ($filter) {
        'search' => $page->set('search', 'PN-KEEP'),
        'office' => $page->set('location', 'Room 1'),
        'type' => $page->set('equipmentTypeId', (string) $type->id),
    };

    expect(array_values($page->instance()->counts))->toBe([1, 1, 1, 1]);

    $page->call('clearFilters');
    expect(array_values($page->instance()->counts))->toBe([2, 2, 2, 2]);
})->with(['search', 'office', 'type']);

it('treats unusable values in the address as no filter', function () {
    Livewire::withQueryParams(['tab' => 'bogus', 'from' => '2026-02-30', 'to' => 'x', 'equipmentTypeId' => '1 or 1'])
        ->test(Index::class)
        ->assertSet('tab', 'parts')->assertSet('from', '')->assertSet('to', '')->assertSet('equipmentTypeId', '');
});

it('goes back to page one when the tab changes', function () {
    Livewire::test(Index::class)->call('setPage', 2)->set('tab', 'pending')->assertSet('paginators.page', 1);
});

it('exports each tab in each format', function (string $tab, string $method, string $extension) {
    $log = servicedWith(serviceableDevice(), [[ChecklistResponseType::PassFail, 'fail']], attributes: ['condition_after' => DeviceCondition::Unserviceable]);
    MaintenanceActions::factory()->partReplaced()->create(['maintenance_log_id' => $log->id]);
    MaintenanceLogs::factory()->pending()->create(['device_id' => serviceableDevice()->id]);

    Livewire::test(Index::class)->set('tab', $tab)->call($method)->assertFileDownloaded("problems-20260615-090000.{$extension}");
})->with(['parts', 'pending', 'unserviceable', 'parts_used'])->with([['exportPdf', 'pdf'], ['exportXlsx', 'xlsx']]);

it('keeps formula-like parts text as text in the export', function () {
    $log = servicedWith(serviceableDevice());
    MaintenanceActions::factory()->create(['maintenance_log_id' => $log->id, 'parts_used' => '=1+1']);

    $page = Livewire::test(Index::class)->set('tab', 'parts_used')->call('exportXlsx');

    $path = tempnam(sys_get_temp_dir(), 'pmss');
    file_put_contents($path, base64_decode($page->effects['download']['content']));
    $cells = collect(IOFactory::load($path)->getActiveSheet()->toArray(null, false, false))->flatten();
    unlink($path);

    expect($cells)->toContain("'=1+1")->not->toContain('=1+1');
});

it('refuses an export over the row limit', function () {
    config(['exports.page_limits' => ['problems' => ['pdf' => 0]]]);
    servicedWith(serviceableDevice(), [[ChecklistResponseType::PassFail, 'fail']]);

    Livewire::test(Index::class)->call('exportPdf')->assertNoFileDownloaded();
});

it('shows what was found, with a follow-up link', function () {
    $device = serviceableDevice(['description' => 'Front desk printer']);
    $log = servicedWith($device, [[ChecklistResponseType::ComponentStatus, 'needs_replacement']]);

    Livewire::test(Index::class)
        ->assertSee(['Front desk printer', 'component_status needs_replacement', 'Needs replacement', 'Jun 1, 2026', 'Follow up'])
        ->assertSeeHtml('href="'.e(route('maintenance-logs.create', ['device' => $device, 'followUp' => $log->id])).'"')
        ->assertDontSee('Continue');
});

it('offers to continue unfinished work to its own performer only', function (bool $mine) {
    $device = serviceableDevice();
    servicedWith($device, [[ChecklistResponseType::PassFail, 'fail']]);
    $open = MaintenanceLogs::factory()->create(['device_id' => $device->id, 'performed_by' => $mine ? $this->user->id : User::factory()]);
    $link = 'href="'.route('maintenance-logs.edit', $open).'"';

    $page = Livewire::test(Index::class)->assertDontSee('Follow up');

    $mine ? $page->assertSeeHtml($link) : $page->assertDontSeeHtml($link);
})->with([true, false]);

it('tells an empty tab from a filter that matches nothing', function () {
    Livewire::test(Index::class)->assertSee('Nothing failed')
        ->set('tab', 'pending')->assertSee('Nothing is waiting')
        ->set('tab', 'unserviceable')->assertSee('No unserviceable equipment')
        ->set('tab', 'parts_used')->assertSee('No parts used')
        ->set('search', 'zzz')->assertSee('No matches');
});

it('shows the reason on the pending tab and the part on the parts used tab', function () {
    MaintenanceLogs::factory()->pending('Waiting for a key.')->create(['device_id' => serviceableDevice()->id]);
    MaintenanceActions::factory()->create(['maintenance_log_id' => servicedWith(serviceableDevice())->id, 'parts_used' => 'Fuser unit']);

    Livewire::test(Index::class)
        ->set('tab', 'pending')->assertSee('Waiting for a key.')
        ->set('tab', 'parts_used')->assertSee('Fuser unit');
});

it('links to the page in the sidebar', function () {
    $this->get(route('dashboard'))->assertSee('href="'.route('problems.index').'"', false);
});
