<?php

use App\Models\User;
use App\Services\Exports\TableWorkbook;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Fixtures\ExportingTestPage;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->travelTo('2026-01-15 09:30:00');
});

test('an export downloads in each format', function (string $method, string $extension) {
    Livewire::test(ExportingTestPage::class)
        ->call($method)
        ->assertFileDownloaded("test-page-20260115-093000.{$extension}");
})->with([
    'PDF' => ['exportPdf', 'pdf'],
    'Excel' => ['exportXlsx', 'xlsx'],
]);

test('an export over the row limit is refused', function () {
    config(['exports.page_limits' => ['test-page' => ['pdf' => 1]]]);

    $page = Livewire::test(ExportingTestPage::class);

    expect($page->instance()->checkExport('pdf'))->toMatchArray(['allowed' => false, 'rows' => 2, 'limit' => 1])
        ->and($page->instance()->checkExport('xlsx'))->toMatchArray(['allowed' => true]);

    $page->call('exportPdf')->assertNoFileDownloaded();
});

test('text that looks like a formula is written to Excel as text', function () {
    $path = app(TableWorkbook::class)->build(
        ['title' => 'Work Log', 'subject' => 'Work Log', 'creator' => 'Tester'],
        [[
            'name' => 'Work Log',
            'reportType' => 'Work Log',
            'subtitle' => '',
            'table' => [
                'columns' => [['header' => 'Task', 'format' => TableWorkbook::TEXT]],
                'rows' => [['=1+1']],
            ],
        ]],
    );

    $cell = IOFactory::load($path)->getActiveSheet()->getCell('A'.(TableWorkbook::HEADER_ROW + 1));
    unlink($path);

    expect($cell->getDataType())->toBe(DataType::TYPE_STRING)
        ->and($cell->getValue())->toBe("'=1+1");
});
