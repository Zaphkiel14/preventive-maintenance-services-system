<?php

use App\Enums\MaintenanceKind;
use App\Livewire\MaintenanceLogs\Index;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->actingAs($this->user = User::factory()->create(['name' => 'Jane Clerk']));
});

/** @return list<int> */
function recordIds(Testable $page): array
{
    return collect($page->instance()->records->items())->pluck('id')->all();
}

function recordDone(string $on, array $attributes = []): MaintenanceLogs
{
    return MaintenanceLogs::factory()->completed()->create(['performed_at' => $on, ...$attributes]);
}

it('is open to staff and closed to guests', function () {
    $this->get(route('maintenance-logs.index'))->assertOk();
    auth()->logout();
    $this->get(route('maintenance-logs.index'))->assertRedirect(route('login'));
});

it('dates each record by its status', function () {
    $completed = recordDone('2026-06-01 10:00:00', ['started_at' => '2026-05-01']);
    $cancelled = MaintenanceLogs::factory()->cancelled()->create(['cancelled_at' => '2026-06-02 10:00:00', 'performed_at' => '2026-05-01']);
    $pending = MaintenanceLogs::factory()->pending()->create(['pending_at' => '2026-06-03 10:00:00', 'started_at' => '2026-05-01']);
    $draft = MaintenanceLogs::factory()->create(['started_at' => '2026-06-04 10:00:00', 'pending_at' => '2026-05-01']);

    $page = Livewire::test(Index::class);
    expect(recordIds($page))->toBe([$draft->id, $pending->id, $cancelled->id, $completed->id]);

    $page->set('from', '2026-06-01')->set('to', '2026-06-30');
    expect(recordIds($page))->toHaveCount(4);

    foreach ([$completed, $cancelled, $pending, $draft] as $day => $log) {
        $date = '2026-06-0'.($day + 1);
        expect(recordIds($page->set('from', $date)->set('to', $date)))->toBe([$log->id])
            ->and($log->fresh()->recordedAt()->toDateString())->toBe($date);
    }
});

it('includes the whole first and last day', function () {
    $first = recordDone('2026-05-01 00:00:00');
    $last = recordDone('2026-05-31 23:59:59');
    recordDone('2026-04-30 23:59:59');
    recordDone('2026-06-01 00:00:00');

    $page = Livewire::test(Index::class)->set('from', '2026-05-01')->set('to', '2026-05-31');

    expect(recordIds($page))->toBe([$last->id, $first->id]);
});

it('filters by status, kind, technician, office and type', function () {
    $type = EquipmentTypes::factory()->create();
    $ben = User::factory()->deactivated()->create(['name' => 'Ben']);
    $target = recordDone('2026-06-01', [
        'device_id' => serviceableDevice(['location' => 'Room 1'], $type)->id, 'performed_by' => $ben->id, 'kind' => MaintenanceKind::FollowUp,
    ]);
    $other = MaintenanceLogs::factory()->pending()->create(['device_id' => serviceableDevice(['location' => 'Room 2'])->id]);

    foreach (['status' => 'completed', 'kind' => 'follow_up', 'technician' => (string) $ben->id, 'location' => 'Room 1', 'equipmentTypeId' => (string) $type->id] as $filter => $value) {
        $page = Livewire::test(Index::class)->set($filter, $value);
        expect(recordIds($page))->toBe([$target->id]);
        expect(recordIds($page->call('clearFilters')))->toHaveCount(2);
    }

    $page = Livewire::test(Index::class)->instance();
    expect($page->technicians)->toHaveKey($ben->id)->toHaveKey($other->performed_by)->not->toHaveKey($this->user->id)
        ->and($page->locations)->toBe(['Room 1', 'Room 2']);
});

it('searches by record number and by device, retired units included', function () {
    $device = serviceableDevice(['property_number' => 'PN-FIND-ME']);
    $found = recordDone('2026-06-01', ['device_id' => $device->id]);
    $other = recordDone('2026-06-02');
    $device->delete();

    $page = Livewire::test(Index::class);

    expect(recordIds($page->set('search', 'FIND-ME')))->toBe([$found->id])
        ->and(recordIds($page->set('search', $other->fresh()->number)))->toBe([$other->id])
        ->and(recordIds($page->set('search', '%')))->toBe([]);
});

it('sorts by each column in both directions', function (string $column) {
    $amy = User::factory()->create(['name' => 'Amy']);
    $zed = User::factory()->create(['name' => 'Zed']);
    $first = recordDone('2026-06-01', ['performed_by' => $amy->id]);
    $second = MaintenanceLogs::factory()->pending()->create(['performed_by' => $zed->id, 'pending_at' => '2026-06-02']);

    $page = Livewire::test(Index::class)->call('sort', $column);
    expect(recordIds($page))->toBe([$first->id, $second->id]);
    expect(recordIds($page->call('sort', $column)))->toBe([$second->id, $first->id]);
})->with(['date', 'number', 'status', 'technician']);

it('goes back to page one when a filter changes', function () {
    MaintenanceLogs::factory()->count(21)->completed()->create();

    Livewire::test(Index::class)->call('setPage', 2)->set('status', 'completed')->assertSet('paginators.page', 1);
});

it('treats unusable values in the address as no filter', function () {
    $log = recordDone('2026-06-01');

    $page = Livewire::withQueryParams([
        'from' => '2026-02-30', 'to' => 'tomorrow', 'status' => 'bogus', 'kind' => "' or 1=1", 'technician' => 'abc',
        'equipmentTypeId' => '-1', 'sortBy' => 'password', 'sortDirection' => 'sideways',
    ])->test(Index::class);

    $page->assertSet('from', '')->assertSet('to', '')->assertSet('status', '')->assertSet('kind', '')
        ->assertSet('technician', '')->assertSet('equipmentTypeId', '');
    expect(recordIds($page))->toBe([$log->id]);
});

it('downloads the records in each format', function (string $method, string $extension) {
    recordDone('2026-06-01');

    Livewire::test(Index::class)->call($method)->assertFileDownloaded("maintenance-records-20260615-090000.{$extension}");
})->with([['exportPdf', 'pdf'], ['exportXlsx', 'xlsx']]);

it('exports only the filtered records, keeping formula-like text as text', function () {
    $shown = recordDone('2026-06-01', ['device_id' => serviceableDevice(['description' => '=HYPERLINK("x")'])->id]);
    $hidden = MaintenanceLogs::factory()->pending()->create();

    $page = Livewire::test(Index::class)->set('status', 'completed')->call('exportXlsx');

    $path = tempnam(sys_get_temp_dir(), 'pmss');
    file_put_contents($path, base64_decode($page->effects['download']['content']));
    $cells = collect(IOFactory::load($path)->getActiveSheet()->toArray(null, false, false))->flatten();
    unlink($path);

    expect($cells)->toContain($shown->fresh()->number)->toContain("'=HYPERLINK(\"x\")")
        ->not->toContain($hidden->fresh()->number);
});

it('refuses an export over the row limit', function () {
    config(['exports.page_limits' => ['maintenance-records' => ['xlsx' => 1]]]);
    MaintenanceLogs::factory()->count(2)->completed()->create();
    $page = Livewire::test(Index::class);

    expect($page->instance()->checkExport('xlsx'))->toMatchArray(['allowed' => false, 'rows' => 2, 'limit' => 1]);
    $page->call('exportXlsx')->assertNoFileDownloaded();
});

it('shows each record with a link to its page', function () {
    $log = recordDone('2026-06-01', [
        'device_id' => serviceableDevice(['description' => 'Front desk printer', 'location' => 'Room 7'])->id,
        'performed_by' => $this->user->id,
    ]);

    Livewire::test(Index::class)
        ->assertSee([$log->fresh()->number, 'Jun 1, 2026', 'Front desk printer', 'Room 7', 'Jane Clerk', 'Completed'])
        ->assertSeeHtml('href="'.route('maintenance-logs.show', $log).'"');
});

it('tells an empty page from a filter that matches nothing', function () {
    Livewire::test(Index::class)->assertSee('No maintenance has been recorded yet.')
        ->set('search', 'zzz')->assertSee('No records match your search or filters.');
});

it('links to records and reports in the sidebar', function () {
    $this->get(route('dashboard'))
        ->assertSee('href="'.route('maintenance-logs.index').'"', false)
        ->assertSee('href="'.route('reports.index').'"', false);
});
