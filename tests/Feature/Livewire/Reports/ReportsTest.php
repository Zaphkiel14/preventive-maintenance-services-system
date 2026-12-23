<?php

use App\Livewire\Reports\Index;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

beforeEach(function () {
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

it('is open to staff and closed to guests', function () {
    $this->get(route('reports.index'))->assertOk();
    auth()->logout();
    $this->get(route('reports.index'))->assertRedirect(route('login'));
});

it('starts on this month', function () {
    Livewire::test(Index::class)->assertSet('from', '2026-06')->assertSet('to', '2026-06');
});

it('replaces an unusable month or type in the address', function (string $month) {
    Livewire::withQueryParams(['from' => $month, 'to' => $month, 'equipmentTypeId' => '1 or 1=1'])
        ->test(Index::class)
        ->assertSet('from', '2026-06')->assertSet('to', '2026-06')->assertSet('equipmentTypeId', '');
})->with(['nonsense', '2026-13', '2026-00', '1899-01', '2026-06-01', '<script>']);

it('puts a reversed range back in order', function () {
    Livewire::withQueryParams(['from' => '2026-05', 'to' => '2026-02'])->test(Index::class)
        ->assertSet('from', '2026-02')->assertSet('to', '2026-05');
});

it('keeps the range to twelve months, holding on to the month just chosen', function (string $property, string $chosen, string $from, string $to) {
    Livewire::test(Index::class)->set($property, $chosen)->assertSet('from', $from)->assertSet('to', $to);
})->with([
    'an early first month' => ['from', '2024-01', '2024-01', '2024-12'],
    'a late last month' => ['to', '2028-03', '2027-04', '2028-03'],
    'a last month before the first' => ['to', '2024-01', '2024-01', '2024-12'],
    'a first month after the last' => ['from', '2028-03', '2027-04', '2028-03'],
]);

it('rebuilds the figures when a filter changes, and clears them', function () {
    MaintenanceLogs::factory()->completed()->create(['device_id' => serviceableDevice()->id, 'scheduled_on' => '2026-05-10', 'performed_at' => '2026-05-10']);

    $page = Livewire::test(Index::class);
    expect($page->instance()->report['totals']['due'])->toBe(0);

    $page->set('from', '2026-05')->set('to', '2026-05');
    expect($page->instance()->report['totals']['due'])->toBe(1);

    $page->set('location', 'Nowhere');
    expect($page->instance()->report['totals']['due'])->toBe(0);

    $page->call('clearFilters')->assertSet('location', '')->assertSet('from', '2026-06');
});

it('links to the records behind a figure with the same filters', function () {
    $page = Livewire::test(Index::class)->set('from', '2026-02')->set('location', 'Room 1')->instance();

    parse_str((string) parse_url($page->followUpsUrl(), PHP_URL_QUERY), $followUps);
    parse_str((string) parse_url($page->technicianUrl(7), PHP_URL_QUERY), $technician);

    $shared = ['from' => '2026-02-01', 'to' => '2026-06-30', 'status' => 'completed', 'location' => 'Room 1'];
    expect($followUps)->toEqual([...$shared, 'kind' => 'follow_up'])
        ->and($technician)->toEqual([...$shared, 'technician' => '7']);
});

it('downloads the report in each format', function (string $method, string $extension) {
    Livewire::test(Index::class)->call($method)->assertFileDownloaded("maintenance-report-20260615-090000.{$extension}");
})->with([['exportPdf', 'pdf'], ['exportXlsx', 'xlsx']]);

it('exports the same figures as the page, with formula-like office names kept as text', function () {
    $device = serviceableDevice(['location' => '=1+1']);
    MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id, 'scheduled_on' => '2026-05-10', 'performed_at' => '2026-05-11']);

    $workbook = downloadedWorkbook(Livewire::test(Index::class)->set('from', '2026-05')->call('exportXlsx'));

    expect($workbook->getSheetNames())->toBe(['Overview', 'By month', 'By office', 'By equipment type', 'By technician']);
    $cells = collect($workbook->getSheetByName('By office')->toArray(null, false, false))->flatten();
    expect($cells)->toContain("'=1+1")->not->toContain('=1+1');
});

it('refuses an export over the row limit', function () {
    config(['exports.page_limits' => ['maintenance-report' => ['pdf' => 0]]]);
    $page = Livewire::test(Index::class);

    expect($page->instance()->checkExport('pdf'))->toMatchArray(['allowed' => false, 'rows' => 1]);
    $page->call('exportPdf')->assertNoFileDownloaded();
});

it('shows the rates and breakdowns, with a month table only for a range', function () {
    $device = serviceableDevice(['location' => 'Room 7']);
    MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id, 'performed_by' => $this->user->id, 'scheduled_on' => '2026-06-10', 'performed_at' => '2026-06-09']);
    serviceableDevice(['location' => 'Room 7', 'next_maintenance_due_on' => '2026-06-01']);

    $page = Livewire::test(Index::class)
        ->assertSee(['50.0%', '100.0%', 'By office', 'Room 7', 'By equipment type', 'Jane Clerk', 'June 2026'])
        ->assertDontSee('By month');

    $page->set('from', '2026-05')->assertSee(['By month', 'May 2026']);
});

it('says when nothing fell due, without inventing a rate', function () {
    Livewire::test(Index::class)
        ->assertSee(['Nothing fell due in these months for these filters.', 'No maintenance was completed for these months and filters.'])
        ->assertDontSee(['0.0%', 'NaN']);
});
