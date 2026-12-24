<?php

use App\Enums\ChecklistResponseType;
use App\Enums\DeviceCondition;
use App\Livewire\ChecklistTemplates\Index as ChecklistTemplatesIndex;
use App\Livewire\Devices\Index as DevicesIndex;
use App\Livewire\Devices\Show as DeviceShow;
use App\Livewire\DocumentSettings\Index as DocumentSettingsIndex;
use App\Livewire\EquipmentTypes\Index as EquipmentTypesIndex;
use App\Livewire\ImsItemMappings\Index as ImsItemMappingsIndex;
use App\Livewire\Maintenance\Index as MaintenanceIndex;
use App\Livewire\MaintenanceLogs\Index as RecordsIndex;
use App\Livewire\Problems\Index as ProblemsIndex;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Livewire\Schedule\Index as ScheduleIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\DocumentTemplates;
use App\Models\EquipmentTypes;
use App\Models\ImsItemTypeMappings;
use App\Models\MaintenanceActions;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    config(['services.ims.token' => null]);
    Http::preventStrayRequests();
    $this->actingAs($this->admin = User::factory()->admin()->create(['name' => 'Aaa Admin']));
});

/** Eleven devices of one type, with whatever each needs besides. */
function elevenDevices(array $attributes = [], ?Closure $then = null): void
{
    $type = EquipmentTypes::factory()->create();
    ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id]);

    foreach (range(1, 11) as $i) {
        $device = serviceableDevice($attributes, $type);
        $then === null ?: $then($device);
    }
}

/**
 * A list holding exactly eleven rows: how to open the page, the computed property with its rows, the page name, and the changes
 * that must bring it back to page one.
 *
 * @return array{0: Closure(): Testable, 1: string, 2: string, 3: list<Closure(Testable): mixed>}
 */
function elevenRows(string $list): array
{
    $search = fn (Testable $page) => $page->set('search', 'a');
    $office = fn (Testable $page) => $page->set('location', 'Records Office');
    $sort = fn (string $column) => fn (Testable $page) => $page->call('sort', $column);
    $failed = fn (Devices $device) => MaintenanceLogItems::factory()->failed()->create([
        'maintenance_log_id' => MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id, 'condition_after' => DeviceCondition::Unserviceable])->id,
        'response_type' => ChecklistResponseType::PassFail,
    ]);
    $problems = fn (string $tab) => Livewire::test(ProblemsIndex::class)->set('tab', $tab);
    $problemChanges = [$search, $office, fn (Testable $page) => $page->set('equipmentTypeId', (string) EquipmentTypes::query()->value('id'))];

    switch ($list) {
        case 'devices':
            elevenDevices();

            return [fn () => Livewire::test(DevicesIndex::class), 'devices', 'page', [$search, $office, $sort('device')]];
        case 'maintenance':
            elevenDevices();

            return [fn () => Livewire::test(MaintenanceIndex::class), 'devices', 'page', [$search, $office, fn (Testable $page) => $page->set('status', 'all')->set('status', 'due_soon'), $sort('next_due')]];
        case 'records':
            MaintenanceLogs::factory()->count(11)->completed()->create();

            return [fn () => Livewire::test(RecordsIndex::class), 'records', 'page', [$search, fn (Testable $page) => $page->set('from', '2026-06-01'), $sort('number')]];
        case 'problems: parts':
            elevenDevices(then: $failed);

            return [fn () => $problems('parts'), 'devices', 'page', $problemChanges];
        case 'problems: unserviceable':
            elevenDevices(then: $failed);

            return [fn () => $problems('unserviceable'), 'devices', 'page', $problemChanges];
        case 'problems: pending':
            elevenDevices(then: fn (Devices $device) => MaintenanceLogs::factory()->pending()->create(['device_id' => $device->id]));

            return [fn () => $problems('pending'), 'pendingLogs', 'page', $problemChanges];
        case 'problems: parts used':
            elevenDevices(then: fn (Devices $device) => MaintenanceActions::factory()->partReplaced()->create([
                'maintenance_log_id' => MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id])->id,
            ]));

            return [fn () => $problems('parts_used'), 'actions', 'page', [...$problemChanges, fn (Testable $page) => $page->set('from', '2026-06-01')]];
        case 'schedule day':
            elevenDevices(['next_maintenance_due_on' => '2026-06-20']);

            return [fn () => Livewire::test(ScheduleIndex::class)->call('openDay', '2026-06-20'), 'dayDevices', 'dayPage', [
                $office,
                fn (Testable $page) => $page->call('openDay', '2026-06-21')->call('openDay', '2026-06-20'),
                fn (Testable $page) => $page->call('nextMonth'),
            ]];
        case 'users':
            User::factory()->count(10)->create();

            return [fn () => Livewire::test(UsersIndex::class), 'users', 'page', [$search, fn (Testable $page) => $page->set('status', 'active'), $sort('email')]];
        case 'checklists':
            $type = EquipmentTypes::factory()->create();
            foreach (range(1, 11) as $version) {
                ChecklistTemplates::factory()->version($version)->create(['equipment_type_id' => $type->id]);
            }

            return [fn () => Livewire::test(ChecklistTemplatesIndex::class), 'templates', 'page', [fn (Testable $page) => $page->set('equipmentTypeId', $type->id), $sort('version')]];
        case 'equipment types':
            EquipmentTypes::factory()->count(11)->create();

            return [fn () => Livewire::test(EquipmentTypesIndex::class), 'types', 'page', [$search, $sort('name'), $sort('default_frequency')]];
        case 'item mappings':
            ImsItemTypeMappings::factory()->count(11)->create();

            return [fn () => Livewire::test(ImsItemMappingsIndex::class), 'rows', 'page', [$search, fn (Testable $page) => $page->set('filter', 'unmapped'), $sort('name')]];
        case 'device history':
            $device = serviceableDevice();
            MaintenanceLogs::factory()->count(11)->completed()->create(['device_id' => $device->id]);

            return [fn () => Livewire::test(DeviceShow::class, ['device' => $device]), 'logs', 'history', []];
        case 'document templates':
            DocumentTemplates::query()->delete();
            DocumentTemplates::factory()->count(11)->create();

            return [fn () => Livewire::test(DocumentSettingsIndex::class), 'templates', 'page', []];
    }

    throw new InvalidArgumentException($list);
}

function rowCount(Testable $page, string $computed): int
{
    return count($page->instance()->{$computed}->items());
}

dataset('lists', [
    'devices', 'maintenance', 'records', 'problems: parts', 'problems: unserviceable', 'problems: pending', 'problems: parts used',
    'schedule day', 'users', 'checklists', 'equipment types', 'item mappings', 'document templates', 'device history',
]);

it('shows ten rows, then the rest', function (string $list) {
    [$open, $computed, $pageName] = elevenRows($list);
    $page = $open();

    expect(rowCount($page, $computed))->toBe(10)
        ->and($page->instance()->{$computed}->total())->toBe(11);

    $page->call('setPage', 2, $pageName);

    expect(rowCount($page, $computed))->toBe(1);
})->with('lists');

it('goes back to page one when what is listed changes', function (string $list) {
    [$open, , $pageName, $changes] = elevenRows($list);

    foreach ($changes as $change) {
        $page = $open()->call('setPage', 2, $pageName)->assertSet("paginators.{$pageName}", 2);
        $change($page);
        $page->assertSet("paginators.{$pageName}", 1);
    }
})->with(['devices', 'maintenance', 'records', 'problems: parts', 'problems: unserviceable', 'problems: pending', 'problems: parts used', 'schedule day', 'users', 'checklists', 'equipment types', 'item mappings']);

it('shows rows rather than an empty table for a page past the end', function (string $list) {
    [$open, $computed, $pageName] = elevenRows($list);
    $page = $open();

    $page->call('setPage', 99, $pageName);

    expect(rowCount($page, $computed))->toBeGreaterThan(0);
})->with('lists');

it('still shows rows after the only row of the last page goes', function (string $list, Closure $remove) {
    [$open, $computed, $pageName] = elevenRows($list);
    $page = $open();
    $page->call('setPage', 2, $pageName);

    $remove($page, $page->instance()->{$computed}->items()[0]);

    expect(rowCount($page, $computed))->toBe(10);
})->with([
    'an equipment type deleted' => ['equipment types', function (Testable $page, EquipmentTypes $type): void {
        ChecklistTemplates::query()->where('equipment_type_id', $type->id)->delete();
        $page->call('delete', $type->id);
    }],
    'a checklist deleted' => ['checklists', fn (Testable $page, ChecklistTemplates $checklist) => $page->call('delete', $checklist->id)],
    'a document template deleted' => ['document templates', fn (Testable $page, DocumentTemplates $template) => $page->call('delete', $template->id)],
    'a mapping removed' => ['item mappings', fn (Testable $page, array $row) => $page->call('unmap', $row['ims_inventory_item_id'])],
]);

it('sorts equipment types by device count across pages', function () {
    // Created out of order, so the id order can't pass for the count order.
    $counts = [3, 11, 0, 7, 1, 9, 5, 2, 10, 4, 8, 6];
    $ids = [];

    foreach ($counts as $count) {
        $type = EquipmentTypes::factory()->create();
        Devices::factory()->count($count)->ofType($type)->create();
        $ids[$count] = $type->id;
    }

    ksort($ids);
    $ids = array_values($ids);
    $page = Livewire::test(EquipmentTypesIndex::class)->call('sort', 'devices_count');
    $shown = fn (): array => collect($page->instance()->types->items())->pluck('id')->all();

    expect($shown())->toBe(array_slice($ids, 0, 10));
    expect($page->call('setPage', 2) ? $shown() : [])->toBe(array_slice($ids, 10));

    $page->call('sort', 'devices_count');
    expect($shown())->toBe(array_slice(array_reverse($ids), 0, 10));
});

it('counts unmapped items across every page', function () {
    config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token']);
    Http::fake([
        'https://ims.test/api/v1/ict-items*' => Http::response([
            'data' => array_map(fn (int $id): array => ['id' => $id, 'item_code' => "ICT-{$id}", 'name' => "Item {$id}"], range(1, 23)),
            'next_page_url' => null,
        ]),
    ]);

    $page = Livewire::test(ImsItemMappingsIndex::class);

    expect($page->instance()->unmappedCount)->toBe(23)
        ->and(rowCount($page, 'rows'))->toBe(10);
    $page->assertSee('23 items need classification');
});

it('exports every row, not only the page shown', function (string $list) {
    [$open, , $pageName] = elevenRows($list);
    $page = $open();
    $page->call('setPage', 2, $pageName);

    expect($page->instance()->checkExport('xlsx')['rows'])->toBe(11);
})->with(['records', 'problems: parts', 'problems: unserviceable', 'problems: pending', 'problems: parts used']);

/** A report with eleven offices, types and technicians, all of it in one month. */
function elevenRowReport(): Testable
{
    foreach (range(10, 20) as $i) {
        $type = EquipmentTypes::factory()->create(['name' => "Type {$i}"]);
        ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id]);
        MaintenanceLogs::factory()->completed()->create([
            'device_id' => serviceableDevice(['location' => "Office {$i}"], $type)->id,
            'performed_by' => User::factory()->create(['name' => "Tech {$i}"]),
            'scheduled_on' => '2026-06-10',
            'performed_at' => '2026-06-09',
        ]);
    }

    return Livewire::test(ReportsIndex::class);
}

/** A report narrowed to an office with eleven units. */
function elevenUnitReport(): Testable
{
    elevenDevices();

    return Livewire::test(ReportsIndex::class)->set('location', 'Records Office');
}

it('pages each report table on its own, by ten', function (string $computed, string $pageName) {
    $page = elevenRowReport();
    $other = $computed === 'officeRows' ? 'technicianRows' : 'officeRows';

    expect(rowCount($page, $computed))->toBe(10);
    $page->call('setPage', 2, $pageName);

    expect(rowCount($page, $computed))->toBe(1)
        ->and($page->instance()->{$other}->currentPage())->toBe(1)
        ->and(rowCount($page, $other))->toBe(10);

    // The whole report is still there for the totals and the export. Types are not paged.
    expect($page->instance()->report['totals']['due'])->toBe(11)
        ->and($page->instance()->coverage['offices'])->toHaveCount(11)
        ->and($page->instance()->typeRows)->toHaveCount(11)
        ->and($page->instance()->report['technicians'])->toHaveCount(11)
        // Two overviews, three months of the quarter, and offices and types twice over plus technicians.
        ->and($page->instance()->checkExport('xlsx')['rows'])->toBe(2 + 3 + 11 * 5);
})->with([['officeRows', 'officePage'], ['technicianRows', 'technicianPage']]);

it('pages the units of an office by ten', function () {
    $page = elevenUnitReport();

    expect(rowCount($page, 'units'))->toBe(10)
        ->and($page->instance()->units->total())->toBe(11);

    $page->call('setPage', 2, 'unitPage');

    expect(rowCount($page, 'units'))->toBe(1);
});

/** @return array<string, array{0: Closure}> */
function reportChanges(): array
{
    return [
        'from' => [fn (Testable $page) => $page->set('from', '2026-05-01')],
        'to' => [fn (Testable $page) => $page->set('to', '2026-07-31')],
        'type' => [fn (Testable $page) => $page->set('equipmentTypeId', (string) EquipmentTypes::query()->value('id'))],
        'how far ahead' => [fn (Testable $page) => $page->set('upcomingDays', '60')],
        'office search' => [fn (Testable $page) => $page->set('officeSearch', 'o')],
        'preset' => [fn (Testable $page) => $page->call('applyPreset', 'this_year')],
        'clear' => [fn (Testable $page) => $page->call('clearFilters')],
    ];
}

dataset('report changes', reportChanges());

it('goes back to page one of the office and technician tables when the period or a filter changes', function (Closure $change) {
    $page = elevenRowReport()->call('setPage', 2, 'officePage')->call('setPage', 2, 'technicianPage')
        ->assertSet('paginators.officePage', 2)->assertSet('paginators.technicianPage', 2);

    $change($page);

    $page->assertSet('paginators.officePage', 1)->assertSet('paginators.technicianPage', 1);
})->with('report changes');

it('goes back to page one of the units when the period or a filter changes', function (Closure $change) {
    $page = elevenUnitReport()->call('setPage', 2, 'unitPage')->assertSet('paginators.unitPage', 2);

    $change($page);

    $page->assertSet('paginators.unitPage', 1);
})->with('report changes');

it('goes back to page one of the units when another office is chosen', function () {
    elevenDevices(['location' => 'Room 2']);
    $page = elevenUnitReport()->call('setPage', 2, 'unitPage')->assertSet('paginators.unitPage', 2);

    $page->set('location', 'Room 2')->assertSet('paginators.unitPage', 1);
});

it('goes back to page one of the office table only when it is sorted', function () {
    $page = elevenRowReport()->call('setPage', 2, 'officePage')->call('setPage', 2, 'technicianPage');

    $page->call('sort', 'total')->assertSet('paginators.officePage', 1)->assertSet('paginators.technicianPage', 2);
});

it('shows report rows for a page past the end', function (string $computed, string $pageName) {
    $page = elevenRowReport()->call('setPage', 99, $pageName);

    expect(rowCount($page, $computed))->toBe(1);
})->with([['officeRows', 'officePage'], ['technicianRows', 'technicianPage']]);

it('keeps the by-month table whole', function () {
    $page = elevenRowReport()->set('from', '2025-07-01');

    expect($page->instance()->report['months'])->toHaveCount(12);
    $page->assertSee(['July 2025', 'June 2026']);
});

it('offers the next page under the list', function (string $list) {
    [$open, , $pageName] = elevenRows($list);

    $open()->assertSeeHtml("nextPage('{$pageName}')");
})->with('lists');

it('offers no next page for ten rows or fewer', function () {
    EquipmentTypes::factory()->count(10)->create();

    Livewire::test(EquipmentTypesIndex::class)->assertDontSeeHtml("nextPage('page')");
});

it('shows each report table its own page controls and rows', function () {
    $page = elevenRowReport()->set('tab', 'technicians')->assertSeeHtml("nextPage('technicianPage')");

    $page->set('tab', 'offices')->assertSeeHtml("nextPage('officePage')");

    // Office 20 is last by name: only on the second page of the office table. The filter list names it too.
    $rows = fn (): int => substr_count($page->html(), 'Office 20');
    $before = $rows();
    $page->call('setPage', 2, 'officePage');

    expect($rows())->toBeGreaterThan($before);
});
