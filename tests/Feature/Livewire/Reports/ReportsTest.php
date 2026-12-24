<?php

use App\Livewire\Reports\Index;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

beforeEach(function () {
    // A Monday; this quarter is April 1 to June 30.
    $this->travelTo('2026-06-15 09:00:00');
    $this->actingAs($this->user = User::factory()->create(['name' => 'Jane Clerk']));
});

/** The workbook a page just sent for download. */
function downloadedWorkbook(Testable $page): Spreadsheet
{
    $path = tempnam(sys_get_temp_dir(), 'pmss');
    file_put_contents($path, base64_decode($page->effects['download']['content']));
    $workbook = IOFactory::load($path);
    unlink($path);

    return $workbook;
}

/** The row of a sheet that starts with $label, as raw cell values. */
function sheetRow(Spreadsheet $workbook, string $sheet, string $label): array
{
    $row = collect($workbook->getSheetByName($sheet)->toArray(null, false, false))->first(fn (array $row): bool => $row[0] === $label);
    expect($row)->not->toBeNull();

    return $row;
}

/**
 * Offices with equipment, each with so many units of which so many are serviced in this quarter.
 *
 * @param  array<string, array{0: int, 1: int}>  $offices  name => [units, serviced]
 */
function officesWith(array $offices): void
{
    $type = EquipmentTypes::factory()->create();

    foreach ($offices as $office => [$units, $serviced]) {
        foreach (range(1, $units) as $i) {
            $device = serviceableDevice(['location' => $office], $type);

            if ($i <= $serviced) {
                MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id, 'performed_at' => '2026-06-02']);
            }
        }
    }
}

/** @return list<string> */
function officeNames(Testable $page): array
{
    return array_column($page->instance()->officeRows->items(), 'office');
}

dataset('report tabs', ['overview', 'offices', 'types', 'upcoming', 'technicians']);

it('is open to ordinary staff and closed to guests', function () {
    $this->get(route('reports.index'))->assertOk();
    auth()->logout();
    $this->get(route('reports.index'))->assertRedirect(route('login'));
});

it('starts on this quarter and the next 30 days', function () {
    Livewire::test(Index::class)
        ->assertSet('from', '2026-04-01')->assertSet('to', '2026-06-30')
        ->assertSet('upcomingDays', '30')->assertSet('upcomingUntil', '');
});

it('takes exact days from the address, and still reads an old month address', function (string $from, string $to, string $first, string $last) {
    Livewire::withQueryParams(['from' => $from, 'to' => $to])->test(Index::class)
        ->assertSet('from', $first)->assertSet('to', $last);
})->with([
    'days' => ['2026-05-03', '2026-05-17', '2026-05-03', '2026-05-17'],
    'months' => ['2026-02', '2026-04', '2026-02-01', '2026-04-30'],
]);

it('replaces an unusable date or type in the address', function (string $value) {
    Livewire::withQueryParams(['from' => $value, 'to' => $value, 'equipmentTypeId' => '1 or 1=1'])
        ->test(Index::class)
        ->assertSet('from', '2026-04-01')->assertSet('to', '2026-06-30')->assertSet('equipmentTypeId', '');
})->with(['nonsense', '2026-13', '2026-00', '2026-02-30', '2026-6-1', '1899-01-01', '2100-01-01', "2026-06-01\n", '<script>']);

it('puts a reversed range back in order', function () {
    Livewire::withQueryParams(['from' => '2026-05-20', 'to' => '2026-02-10'])->test(Index::class)
        ->assertSet('from', '2026-02-10')->assertSet('to', '2026-05-20');
});

it('keeps the range to twelve months, holding on to the date just chosen', function (string $property, string $chosen, string $from, string $to) {
    Livewire::test(Index::class)->set($property, $chosen)->assertSet('from', $from)->assertSet('to', $to);
})->with([
    'an early first day' => ['from', '2024-01-01', '2024-01-01', '2024-12-31'],
    'a late last day' => ['to', '2028-03-31', '2027-04-01', '2028-03-31'],
    'a last day before the first' => ['to', '2024-01-31', '2024-01-31', '2025-01-30'],
    'a first day after the last' => ['from', '2028-03-15', '2027-03-16', '2028-03-15'],
    'twelve months to the day' => ['from', '2025-07-01', '2025-07-01', '2026-06-30'],
    'a day over twelve months' => ['from', '2025-06-30', '2025-06-30', '2026-06-29'],
]);

it('applies a preset', function (string $preset, string $from, string $to) {
    $page = Livewire::test(Index::class)->set('from', '2026-05-05')->call('applyPreset', $preset)
        ->assertSet('from', $from)->assertSet('to', $to);

    expect($page->instance()->activePreset())->toBe($preset);
})->with([
    ['this_month', '2026-06-01', '2026-06-30'],
    ['this_quarter', '2026-04-01', '2026-06-30'],
    ['this_year', '2026-01-01', '2026-12-31'],
    ['last_12_months', '2025-06-16', '2026-06-15'],
]);

it('ignores a preset it does not know', function () {
    $page = Livewire::test(Index::class)->set('from', '2026-05-05')->call('applyPreset', 'all_time')
        ->assertSet('from', '2026-05-05')->assertSet('to', '2026-06-30');

    expect($page->instance()->activePreset())->toBeNull();
});

it('corrects how far ahead to look', function (string $days, string $until, string $expectedDays, string $expectedUntil, string $last) {
    $page = Livewire::withQueryParams(['upcomingDays' => $days, 'upcomingUntil' => $until])->test(Index::class)
        ->assertSet('upcomingDays', $expectedDays)->assertSet('upcomingUntil', $expectedUntil);

    expect($page->instance()->upcoming['until'])->toBe($last);
})->with([
    '60 days' => ['60', '', '60', '', '2026-08-14'],
    '90 days' => ['90', '', '90', '', '2026-09-13'],
    'an unknown number' => ['45', '', '30', '', '2026-07-15'],
    'a date without custom' => ['60', '2026-12-01', '60', '', '2026-08-14'],
    'custom without a date' => ['custom', '', 'custom', '2026-07-15', '2026-07-15'],
    'custom up to today' => ['custom', '2026-06-15', 'custom', '2026-06-15', '2026-06-15'],
    'custom in the past' => ['custom', '2026-06-14', '30', '', '2026-07-15'],
    'custom nonsense' => ['custom', 'soon', '30', '', '2026-07-15'],
    'custom over twelve months ahead' => ['custom', '2030-01-01', 'custom', '2027-06-15', '2027-06-15'],
]);

it('looks ahead from today whatever the report dates say', function () {
    serviceableDevice(['next_maintenance_due_on' => '2026-06-20']);
    $page = Livewire::test(Index::class)->set('from', '2024-01-01')->set('to', '2024-01-31');

    expect($page->instance()->upcoming['total'])->toBe(1)
        ->and($page->instance()->upcoming['until'])->toBe('2026-07-15');
});

it('rebuilds the figures when a filter changes, and clears them', function () {
    MaintenanceLogs::factory()->completed()->create(['device_id' => serviceableDevice()->id, 'scheduled_on' => '2026-05-10', 'performed_at' => '2026-05-10']);
    $page = Livewire::test(Index::class);
    $figures = fn (): array => [$page->instance()->report['totals']['due'], $page->instance()->coverage['totals']['serviced']];

    expect($figures())->toBe([1, 1]);

    $page->set('from', '2026-06-01');
    expect($figures())->toBe([0, 0]);

    $page->call('applyPreset', 'this_year');
    expect($figures())->toBe([1, 1]);

    $page->set('location', 'Nowhere');
    expect($figures())->toBe([0, 0]);

    $page->set('officeSearch', 'x')->set('upcomingDays', '90')->call('sort', 'total')->call('clearFilters')
        ->assertSet('location', '')->assertSet('from', '2026-04-01')->assertSet('to', '2026-06-30')
        ->assertSet('upcomingDays', '30')->assertSet('officeSearch', '')->assertSet('sortBy', '');
    expect($figures())->toBe([1, 1]);
});

it('lists units only for a chosen office, never serviced first, then soonest due', function () {
    $type = EquipmentTypes::factory()->create();
    $later = serviceableDevice(['location' => 'Room 1', 'maintenance_cycle_started_on' => '2026-01-01', 'next_maintenance_due_on' => '2026-09-01'], $type);
    $sooner = serviceableDevice(['location' => 'Room 1', 'maintenance_cycle_started_on' => '2026-01-01', 'next_maintenance_due_on' => '2026-07-01'], $type);
    $never = serviceableDevice(['location' => 'Room 1'], $type);
    MaintenanceLogs::factory()->completed()->create(['device_id' => $sooner->id, 'performed_at' => '2026-06-02']);
    serviceableDevice(['location' => 'Room 2'], $type);
    Devices::factory()->returned()->mapped($type)->create(['location' => 'Room 1']);

    $page = Livewire::test(Index::class);
    expect($page->instance()->units->total())->toBe(0);

    $page->set('location', 'Room 1');
    $units = collect($page->instance()->units->items());

    expect($units->pluck('id')->all())->toBe([$never->id, $sooner->id, $later->id])
        ->and($units->map(fn (Devices $device) => $page->instance()->coverageStatus($device)->value)->all())
        ->toBe(['never_serviced', 'serviced', 'serviced_other_time']);
});

it('opens each tab with as many queries for many units as for one', function (string $tab) {
    $type = EquipmentTypes::factory()->create();
    $add = function () use ($type): void {
        $device = serviceableDevice(['next_maintenance_due_on' => '2026-06-01'], $type);
        MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id, 'performed_by' => $this->user->id, 'performed_at' => '2026-06-02', 'scheduled_on' => '2026-06-01']);
    };
    $count = function () use ($tab): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::withQueryParams(['tab' => $tab, 'location' => 'Records Office'])->test(Index::class);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    $add();
    $one = $count();

    foreach (range(1, 6) as $i) {
        $add();
    }

    expect($count())->toBe($one);
})->with('report tabs');

it('lists the least serviced offices first', function () {
    officesWith(['Room 1' => [1, 1], 'Room 10' => [2, 1], 'Room 2' => [2, 1], 'Room 3' => [1, 0], 'Room 4' => [4, 2]]);

    // Lowest percent first, then the most equipment, then the name read as a number.
    expect(officeNames(Livewire::test(Index::class)))->toBe(['Room 3', 'Room 4', 'Room 2', 'Room 10', 'Room 1']);
});

it('searches and sorts the office table', function () {
    officesWith(['Annex' => [1, 1], 'Billing' => [3, 0], 'Cashier' => [2, 1]]);
    $page = Livewire::test(Index::class);

    $page->call('sort', 'office');
    expect(officeNames($page))->toBe(['Annex', 'Billing', 'Cashier']);

    $page->call('sort', 'office');
    expect(officeNames($page))->toBe(['Cashier', 'Billing', 'Annex']);

    foreach (['total' => ['Annex', 'Cashier', 'Billing'], 'serviced' => ['Billing', 'Annex', 'Cashier'], 'never_serviced' => ['Annex', 'Cashier', 'Billing'], 'percent' => ['Billing', 'Cashier', 'Annex']] as $column => $names) {
        $page->call('sort', $column);
        expect(officeNames($page))->toBe($names);
    }

    $page->set('officeSearch', '  BILL ');
    expect(officeNames($page))->toBe(['Billing'])
        ->and($page->instance()->coverage['offices'])->toHaveCount(3);
});

it('ignores a sort column it does not know', function () {
    officesWith(['Annex' => [1, 1], 'Billing' => [1, 0]]);

    $page = Livewire::test(Index::class)->call('sort', 'password')->assertSet('sortBy', '');
    expect(officeNames($page))->toBe(['Billing', 'Annex']);

    $page->set('sortBy', 'password')->set('sortDirection', 'desc');
    expect(officeNames($page))->toBe(['Billing', 'Annex']);
});

it('links a figure to the units or records behind it', function () {
    $page = Livewire::test(Index::class)->set('from', '2026-02-10')->set('location', 'Room 1')->instance();
    $query = function (string $url): array {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $parameters);

        return $parameters;
    };
    $shared = ['from' => '2026-02-10', 'to' => '2026-06-30', 'status' => 'completed', 'location' => 'Room 1'];

    expect($query($page->followUpsUrl()))->toEqual([...$shared, 'kind' => 'follow_up'])
        ->and($query($page->technicianUrl(7)))->toEqual([...$shared, 'technician' => '7'])
        ->and($query($page->unitsUrl('overdue')))->toEqual(['status' => 'overdue', 'location' => 'Room 1'])
        ->and($query($page->unitsUrl('never_serviced', 'Room 2', 3)))->toEqual(['status' => 'never_serviced', 'location' => 'Room 2', 'equipmentTypeId' => '3'])
        ->and($page->unitsUrl('overdue', ''))->toBeNull()
        ->and($page->unitsUrl('serviced'))->toBeNull();
});

it('downloads the report in each format', function (string $method, string $extension) {
    serviceableDevice();

    Livewire::test(Index::class)->set('location', 'Records Office')->call($method)
        ->assertFileDownloaded("maintenance-report-20260615-090000.{$extension}");
})->with([['exportPdf', 'pdf'], ['exportXlsx', 'xlsx']]);

it('exports the figures the page shows', function () {
    $type = EquipmentTypes::factory()->create(['name' => 'Desktop']);
    $done = serviceableDevice(['location' => 'Room 1'], $type);
    MaintenanceLogs::factory()->completed()->create(['device_id' => $done->id, 'performed_by' => $this->user->id, 'scheduled_on' => '2026-05-10', 'performed_at' => '2026-05-11']);
    serviceableDevice(['location' => 'Room 1', 'next_maintenance_due_on' => '2026-06-01'], $type);
    serviceableDevice(['location' => 'Room 2', 'next_maintenance_due_on' => '2026-06-20'], $type);

    $page = Livewire::test(Index::class)->call('exportXlsx');
    $workbook = downloadedWorkbook($page);
    $totals = $page->instance()->coverage['totals'];

    expect($workbook->getSheetNames())->toBe(['Overview', 'Equipment by type', 'Equipment by office', 'Coming up by week', 'Scheduled work', 'By month', 'By office', 'By equipment type', 'By technician'])
        ->and(array_slice(sheetRow($workbook, 'Overview', 'All equipment'), 1, 6))->toEqual([3, 1, 0, 2, 1, 33.3])
        ->and([$totals['total'], $totals['serviced'], $totals['other_time'], $totals['never_serviced'], $totals['overdue'], $totals['percent']])->toEqual([3, 1, 0, 2, 1, 33.3])
        ->and(array_slice(sheetRow($workbook, 'Equipment by type', 'Desktop'), 1, 6))->toEqual([3, 1, 0, 2, 1, 33.3])
        ->and(array_slice(sheetRow($workbook, 'Equipment by office', 'Room 2'), 1, 2))->toEqual([1, 0])
        ->and(array_slice(sheetRow($workbook, 'Scheduled work', 'All'), 1, 5))->toEqual([3, 0, 1, 1, 1])
        ->and(array_slice(sheetRow($workbook, 'By technician', 'Jane Clerk'), 1, 3))->toEqual([0, 1, 0])
        ->and(sheetRow($workbook, 'Coming up by week', 'Jun 14, 2026')[2])->toEqual(1);
});

it('adds the chosen office\'s units to the export, keeping formula-like text as text', function () {
    $type = EquipmentTypes::factory()->create(['name' => 'Desktop']);
    $device = serviceableDevice([
        'location' => '=1+1', 'description' => '=2+2', 'custodian_name' => '=3+3', 'property_number' => 'PN-1', 'serial_number' => 'SN-1',
        'maintenance_cycle_started_on' => '2026-05-11', 'next_maintenance_due_on' => '2026-08-11',
    ], $type);
    MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id, 'performed_at' => '2026-05-11 10:00:00']);
    serviceableDevice(['location' => 'Room 2', 'description' => 'Elsewhere'], $type);

    $workbook = downloadedWorkbook(Livewire::test(Index::class)->set('location', '=1+1')->call('exportXlsx'));

    expect($workbook->getSheetNames())->toContain('Units');
    $row = sheetRow($workbook, 'Units', "'=2+2");

    expect(array_slice($row, 0, 6))->toBe(["'=2+2", 'PN-1', 'SN-1', "'=3+3", 'Desktop', 'Serviced in these dates'])
        ->and(Date::excelToDateTimeObject($row[6])->format('Y-m-d'))->toBe('2026-05-11')
        ->and(Date::excelToDateTimeObject($row[7])->format('Y-m-d'))->toBe('2026-08-11')
        ->and(collect($workbook->getSheetByName('Units')->toArray(null, false, false))->flatten())->not->toContain('Elsewhere')
        ->and(sheetRow($workbook, 'Equipment by office', "'=1+1")[1])->toEqual(1);
});

it('counts every row of an export, the units included only with an office', function () {
    expect(Livewire::test(Index::class)->instance()->checkExport('xlsx')['rows'])->toBe(2 + 3);

    officesWith(['Room 1' => [3, 0], 'Room 2' => [1, 0]]);
    $page = Livewire::test(Index::class);

    // Two overviews, one type, two offices and three months of the quarter.
    expect($page->instance()->checkExport('xlsx')['rows'])->toBe(2 + 1 + 2 + 3);

    // The same less one office, plus its three units.
    $page->set('location', 'Room 1');
    expect($page->instance()->checkExport('xlsx')['rows'])->toBe(2 + 1 + 1 + 3 + 3);
});

it('refuses an export over the row limit', function () {
    config(['exports.page_limits' => ['maintenance-report' => ['pdf' => 4]]]);
    $page = Livewire::test(Index::class);

    expect($page->instance()->checkExport('pdf'))->toMatchArray(['allowed' => false, 'rows' => 5, 'limit' => 4]);
    $page->call('exportPdf')->assertNoFileDownloaded();
});

it('shows the rates and breakdowns on their tabs, with a month table only for a range', function () {
    $device = serviceableDevice(['location' => 'Room 7']);
    MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id, 'performed_by' => $this->user->id, 'scheduled_on' => '2026-06-10', 'performed_at' => '2026-06-09']);
    serviceableDevice(['location' => 'Room 7', 'next_maintenance_due_on' => '2026-06-01']);

    $page = Livewire::test(Index::class)->call('applyPreset', 'this_month')
        ->assertSee(['50%', '100%'])
        ->assertDontSee('June 2026');

    $page->set('from', '2026-05-01')->assertSee(['May 2026', 'June 2026']);
    $page->set('tab', 'offices')->assertSee(['Search offices', 'Room 7'])->assertDontSee('Equipment in this office');
    $page->set('location', 'Room 7')->assertSee('Equipment in this office');
    $page->set('tab', 'upcoming')->assertSee(['Needs attention', '14 days']);
    $page->set('tab', 'technicians')->assertSee('See records of Jane Clerk');
});

it('says when there is nothing to show, without inventing a rate', function (string $tab, array $messages) {
    Livewire::withQueryParams(['tab' => $tab])->test(Index::class)
        ->assertSee($messages)
        ->assertDontSee(['0.0%', 'NaN']);
})->with([
    ['overview', ['No equipment matches these filters.', 'Nothing fell due in these dates for these filters.']],
    ['offices', ['No equipment matches these filters.']],
    ['types', ['No equipment matches these filters.']],
    ['upcoming', ['Nothing is overdue.']],
    ['technicians', ['By technician', 'No maintenance was completed for these dates and filters.']],
]);

it('says there is nothing to compare for dates that have not started', function () {
    Livewire::test(Index::class)->set('to', '2026-07-31')->set('from', '2026-07-01')
        ->assertSee('No comparison: these dates have not started yet.');
});

it('offers the five tabs and starts on the overview', function () {
    $page = Livewire::test(Index::class)->assertSet('tab', 'overview');

    expect(array_keys($page->instance()->tabs()))->toBe(['overview', 'offices', 'types', 'upcoming', 'technicians']);
});

it('takes the tab from the address', function (string $tab) {
    Livewire::withQueryParams(['tab' => $tab])->test(Index::class)->assertSet('tab', $tab);
})->with('report tabs');

it('falls back to the overview for a tab it does not know', function (string $tab) {
    Livewire::withQueryParams(['tab' => $tab])->test(Index::class)->assertSet('tab', 'overview')->assertSee('Progress over time');

    Livewire::test(Index::class)->set('tab', 'types')->set('tab', $tab)->assertSet('tab', 'overview')->assertSee('Progress over time');
})->with(['nonsense', 'Offices', '', '<script>']);

it('shows only the chosen tab\'s sections', function (string $tab) {
    $device = serviceableDevice(['location' => 'Room 7']);
    MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id, 'performed_by' => $this->user->id, 'scheduled_on' => '2026-06-01', 'performed_at' => '2026-06-02']);

    // Something only that tab's content says.
    $content = [
        'overview' => 'Progress over time',
        'offices' => 'Search offices',
        'types' => 'Equipment of each type by service status',
        'upcoming' => 'The longest overdue equipment',
        'technicians' => 'See records of Jane Clerk',
    ];

    Livewire::test(Index::class)->set('tab', $tab)
        ->assertSee($content[$tab])
        ->assertDontSee(array_values(array_diff_key($content, [$tab => null])));
})->with('report tabs');

it('keeps the filters when the tab changes, and the tab when the filters are cleared', function () {
    $type = EquipmentTypes::factory()->create();

    Livewire::test(Index::class)
        ->set('from', '2026-05-01')->set('location', 'Room 1')->set('equipmentTypeId', (string) $type->id)->set('upcomingDays', '60')
        ->set('tab', 'offices')
        ->assertSet('from', '2026-05-01')->assertSet('location', 'Room 1')->assertSet('equipmentTypeId', (string) $type->id)->assertSet('upcomingDays', '60')
        ->call('clearFilters')
        ->assertSet('tab', 'offices')->assertSet('location', '')->assertSet('from', '2026-04-01');
});

it('exports every section whatever the tab', function (string $tab) {
    officesWith(['Room 1' => [1, 1]]);

    $workbook = downloadedWorkbook(Livewire::test(Index::class)->set('tab', $tab)->set('location', 'Room 1')->call('exportXlsx'));

    expect($workbook->getSheetNames())->toBe(['Overview', 'Equipment by type', 'Equipment by office', 'Coming up by week', 'Scheduled work', 'By month', 'By office', 'By equipment type', 'By technician', 'Units']);
})->with('report tabs');
