<?php

use App\Enums\MaintenanceWorkFilter;
use App\Livewire\Dashboard;
use App\Livewire\Maintenance\Index as MaintenanceIndex;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->actingAs($this->user = User::factory()->create());
});

function filterType(): EquipmentTypes
{
    $type = EquipmentTypes::factory()->create();
    ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id, 'is_active' => true]);

    return $type;
}

/**
 * One office and type's worth of work: an overdue unit serviced this month, one due today and planned for tomorrow, one
 * in progress and one pending. When $override is given, the units are mapped to $type but typed as $override.
 */
function officeWork(string $office, EquipmentTypes $type, ?EquipmentTypes $override = null): void
{
    $device = fn (string $due) => serviceableDevice([
        'location' => $office,
        'maintenance_cycle_started_on' => '2025-01-01',
        'next_maintenance_due_on' => $due,
        ...($override === null ? [] : ['equipment_type_id' => $override->id]),
    ], $type);

    $overdue = $device('2026-06-01');
    MaintenanceLogs::factory()->for($overdue, 'device')->completed()->create(['performed_at' => '2026-06-10 10:00:00']);
    MaintenanceVisits::factory()->withDevices($device('2026-06-15'))->create(['visit_on' => '2026-06-16', 'location' => $office]);
    MaintenanceLogs::factory()->for($device('2026-11-01'), 'device')->create();
    MaintenanceLogs::factory()->for($device('2026-11-01'), 'device')->pending()->create();
}

/**
 * The same work for two offices and two types. The second type's units only have it as an override.
 *
 * @return array{0: EquipmentTypes, 1: EquipmentTypes}
 */
function twoOfficesTwoTypes(): array
{
    [$first, $second] = [filterType(), filterType()];

    foreach (['Records Office', 'Accounting'] as $office) {
        officeWork($office, $first);
        officeWork($office, $first, $second);
    }

    return [$first, $second];
}

/** @return array<string, mixed> the query string of a link, sorted */
function linkQuery(string $url): array
{
    parse_str((string) parse_url(html_entity_decode($url), PHP_URL_QUERY), $query);
    ksort($query);

    return $query;
}

/** Everything the last response would put on the page: the component's own markup and the islands sent with it. */
function sentMarkup(Testable $page): string
{
    return $page->html().implode('', $page->effects['islandFragments'] ?? []);
}

function sentText(Testable $page): string
{
    return trim((string) preg_replace('/\s+/', ' ', strip_tags(sentMarkup($page))));
}

dataset('filters', [
    'office' => [['location'], 2],
    'type' => [['equipmentTypeId'], 2],
    'both' => [['location', 'equipmentTypeId'], 1],
]);

/** @param  list<string>  $filters */
function filteredDashboard(array $filters, EquipmentTypes $type): Testable
{
    $page = Livewire::test(Dashboard::class);

    foreach ($filters as $filter) {
        $page->set($filter, $filter === 'location' ? 'Records Office' : (string) $type->id);
    }

    return $page;
}

it('narrows every figure', function (array $filters, int $groups) {
    [, $second] = twoOfficesTwoTypes();

    $page = filteredDashboard($filters, $second);

    expect(array_column($page->get('tiles'), 'value'))->toBe([$groups, $groups, $groups, $groups])
        ->and($page->get('needsAttention'))->toHaveCount($groups)
        ->and(array_column($page->get('nextSevenDays'), 'due'))->toBe([$groups, 0, 0, 0, 0, 0, 0])
        ->and(array_column($page->get('nextSevenDays'), 'planned'))->toBe([0, $groups, 0, 0, 0, 0, 0])
        ->and(array_column($page->get('scheduleStatus'), 'value'))->toBe([$groups, $groups, 2 * $groups])
        ->and($page->get('completedPerMonth')[11]['completed'])->toBe($groups)
        ->and(array_sum(array_column($page->get('overdueByOffice'), 'count')))->toBe($groups)
        ->and($page->get('overdueByOffice'))->toHaveCount(in_array('location', $filters, true) ? 1 : 2)
        ->and($page->get('hasFilters'))->toBeTrue();
})->with('filters');

it('counts a unit under its own type, not the one its IMS item maps to', function () {
    [$mapped, $own] = [filterType(), filterType()];
    serviceableDevice(['equipment_type_id' => $own->id, 'next_maintenance_due_on' => '2026-06-01'], $mapped);

    $page = Livewire::test(Dashboard::class)->set('equipmentTypeId', (string) $mapped->id);
    expect($page->get('tiles')[0]['value'])->toBe(0);

    $page->set('equipmentTypeId', (string) $own->id);
    expect($page->get('tiles')[0]['value'])->toBe(1);
});

it('shows the same numbers as the maintenance tabs under the same filters', function (array $filters) {
    [, $second] = twoOfficesTwoTypes();

    $page = filteredDashboard($filters, $second);
    $list = Livewire::test(MaintenanceIndex::class);
    foreach ($filters as $filter) {
        $list->set($filter, $page->get($filter));
    }
    $counts = $list->get('counts');

    expect(array_column($page->get('tiles'), 'value'))
        ->toBe([$counts['overdue'], $counts['due_soon'], $counts['in_progress'], $counts['pending']]);
})->with('filters');

it('leaves my own work and the setup gaps alone', function () {
    $this->actingAs($this->user = User::factory()->admin()->create());
    [, $second] = twoOfficesTwoTypes();
    MaintenanceLogs::query()->open()->update(['performed_by' => $this->user->id]);
    MaintenanceVisits::query()->update(['assigned_to' => $this->user->id, 'visit_on' => '2026-06-15']);
    Devices::factory()->create(['location' => 'Elsewhere']);

    $page = Livewire::test(Dashboard::class);
    $mine = fn () => [$page->get('myLogs')->modelKeys(), $page->get('myVisits')->modelKeys(), $page->get('setupIssues')];
    $before = $mine();

    $page->set('location', 'Records Office')->set('equipmentTypeId', (string) $second->id);

    expect($before[0])->toHaveCount(8)
        ->and($before[1])->toHaveCount(4)
        ->and($before[2])->not->toBe([])
        ->and($mine())->toBe($before);
});

it('carries the filters in its links', function () {
    [, $second] = twoOfficesTwoTypes();
    $filters = ['equipmentTypeId' => (string) $second->id, 'location' => 'Records Office'];

    $page = filteredDashboard(['location', 'equipmentTypeId'], $second);

    foreach (['overdue', 'due_soon', 'in_progress', 'pending'] as $index => $status) {
        expect(linkQuery($page->get('tiles')[$index]['href']))->toBe([...$filters, 'status' => $status]);
    }

    $viewAll = $page->instance()->maintenanceUrl(MaintenanceWorkFilter::Overdue);
    expect(linkQuery($viewAll))->toBe([...$filters, 'status' => 'overdue'])
        ->and(sentMarkup($page))->toContain(e($viewAll))
        ->and(linkQuery($page->get('nextSevenDays')[1]['href']))->toBe(['day' => '2026-06-16', ...$filters])
        ->and(linkQuery($page->get('overdueByOffice')[0]['href']))->toBe([...$filters, 'status' => 'overdue']);
});

it('links each office row to that office under the type filter', function () {
    [, $second] = twoOfficesTwoTypes();

    $rows = Livewire::test(Dashboard::class)->set('equipmentTypeId', (string) $second->id)->get('overdueByOffice');

    expect(array_map(fn (array $row) => linkQuery($row['href']), $rows))->toBe(array_map(fn (string $office) => [
        'equipmentTypeId' => (string) $second->id, 'location' => $office, 'status' => 'overdue',
    ], ['Accounting', 'Records Office']));
});

it('has plain links and no filters to begin with', function () {
    twoOfficesTwoTypes();

    $page = Livewire::test(Dashboard::class);

    expect($page->get('hasFilters'))->toBeFalse()
        ->and(linkQuery($page->get('tiles')[0]['href']))->toBe(['status' => 'overdue'])
        ->and(linkQuery($page->get('nextSevenDays')[0]['href']))->toBe(['day' => '2026-06-15'])
        ->and(collect($page->get('locations'))->all())->toBe(['Accounting', 'Records Office'])
        ->and(collect($page->get('equipmentTypes'))->pluck('id'))->not->toBeEmpty();
});

it('takes the filters from the address and clears both', function () {
    [, $second] = twoOfficesTwoTypes();

    $page = Livewire::withQueryParams(['location' => 'Records Office', 'equipmentTypeId' => (string) $second->id])
        ->test(Dashboard::class);
    expect($page->get('location'))->toBe('Records Office')
        ->and($page->get('equipmentTypeId'))->toBe((string) $second->id)
        ->and($page->get('tiles')[0]['value'])->toBe(1);

    $page->call('clearFilters');

    expect($page->get('location'))->toBe('')
        ->and($page->get('equipmentTypeId'))->toBe('')
        ->and($page->get('hasFilters'))->toBeFalse()
        ->and($page->get('tiles')[0]['value'])->toBe(4);
});

it('never fails on a made-up filter', function (string $property, string $value, array $allowed) {
    twoOfficesTwoTypes();

    $page = Livewire::withQueryParams([$property => $value])->test(Dashboard::class)->assertOk();

    expect($page->get('tiles')[0]['value'])->toBeIn($allowed);
    foreach (['needsAttention', 'nextSevenDays', 'scheduleStatus', 'completedPerMonth', 'overdueByOffice'] as $figure) {
        $page->get($figure);
    }
    $this->get(route('dashboard', [$property => $value]))->assertOk();
})->with([
    'unknown office' => ['location', 'Nowhere', [0]],
    'non-numeric type' => ['equipmentTypeId', 'abc', [0, 4]],
    'missing type' => ['equipmentTypeId', '999999', [0, 4]],
]);

it('sends the new figures for every section when a filter changes, and again when cleared', function () {
    $type = filterType();
    officeWork('Records Office', $type);
    officeWork('Accounting', $type);
    officeWork('Accounting', $type);

    $page = Livewire::test(Dashboard::class)->set('location', 'Records Office');

    expect(sentText($page))
        // Tiles
        ->toContain('Overdue 1 past their due date')
        // Next 7 days
        ->toContain('1 due')->not->toContain('3 due')
        // Overdue by office
        ->toContain('Records Office 1 overdue')->not->toContain('2 overdue')
        ->and(sentMarkup($page))->toContain('Monday, June 15, 1 due, 0 planned')
        ->toContain(e($page->instance()->maintenanceUrl(MaintenanceWorkFilter::Overdue)));

    $page->call('clearFilters');

    expect(sentText($page))->toContain('Overdue 3 past their due date')->toContain('Accounting 2 overdue')
        ->and(sentMarkup($page))->toContain('Monday, June 15, 3 due, 0 planned');
});

it('sends the empty charts and lists when the filter matches nothing', function () {
    officeWork('Records Office', filterType());

    $page = Livewire::test(Dashboard::class)->set('equipmentTypeId', (string) filterType()->id);

    expect(sentText($page))->toContain('Overdue 0 past their due date')
        ->toContain('Nothing is overdue for these filters.')
        ->toContain('No maintenance completed for these filters in the last 12 months.')
        ->toContain('No equipment with a due date matches these filters.')
        ->toContain('No office has overdue equipment for these filters.');
});

it('runs as many queries for a lot of filtered equipment as for a little', function () {
    $type = filterType();

    $queries = function () use ($type): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $page = filteredDashboard(['location', 'equipmentTypeId'], $type);
        sentMarkup($page);
        foreach (['tiles', 'nextSevenDays', 'scheduleStatus', 'completedPerMonth', 'overdueByOffice', 'locations', 'equipmentTypes'] as $figure) {
            $page->get($figure);
        }
        $page->get('needsAttention')->each(fn ($device) => [$device->resolvedEquipmentType(), $device->openLog?->performer->name]);

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    officeWork('Records Office', $type);
    $few = $queries();

    foreach (range(1, 4) as $i) {
        officeWork('Records Office', $type);
    }

    expect($queries())->toBe($few);
});
