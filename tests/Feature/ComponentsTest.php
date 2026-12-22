<?php

use App\Support\Breadcrumbs;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Livewire\Component;
use Livewire\Livewire;

class PickerTestPage extends Component
{
    public ?int $location = null;

    /** @var list<int> */
    public array $tags = [];

    public function render(): string
    {
        return <<<'BLADE'
            <div>
                <x-searchable-select wire:model="location" label="Location" :options="[1 => 'Ward']" />
                <x-searchable-grouped-select wire:model="location" label="Area" :groups="[['label' => 'Main', 'options' => [1 => 'Ward']]]" />
                <x-pillbox wire:model="tags" label="Tags" :options="[1 => 'Urgent']" />
            </div>
            BLADE;
    }
}

test('breadcrumbs follow the navigation map', function () {
    expect(array_column(Breadcrumbs::for('dashboard'), 'label'))->toBe(['Dashboard'])
        ->and(array_column(Breadcrumbs::for('profile.edit'), 'label'))->toBe(['Dashboard', 'Settings', 'Profile'])
        ->and(array_column(Breadcrumbs::for('work-orders.index'), 'label'))->toBe(['Dashboard', 'Index']);
});

test('the pickers render', function () {
    Livewire::test(PickerTestPage::class)->assertSee('Location')->assertSee('Area')->assertSee('Tags');
});

test('the shared components render', function (string $template) {
    view()->share('errors', new ViewErrorBag);

    expect(Blade::render($template))->not->toBeEmpty();
})->with([
    'breadcrumbs' => '<x-app-breadcrumbs />',
    'result count' => '<x-result-count :total="2" />',
    'theme toggle' => '<x-theme-toggle />',
    'export menu' => '<x-export-menu />',
    'skeletons' => '<x-skeleton.chart /><x-skeleton.chart donut /><x-skeleton.list-card /><x-skeleton.modal :table="2" /><x-skeleton.stat-tiles /><x-skeleton.table />',
    'cartesian chart' => '<x-chart :value="[1, 2]" :columns="[\'value\' => \'Total\']"><x-chart.line /><x-chart.area /><x-chart.bar /><x-chart.point /><x-chart.axis /><x-chart.cursor /><x-chart.tooltip /><x-chart.legend /></x-chart>',
    'round charts' => '<x-chart :value="[\'Done\' => 1]"><x-chart.pie /><x-chart.donut>1</x-chart.donut><x-chart.ring /></x-chart>',
]);

test('a picker keeps the same x-data when its limits change', function () {
    // A different x-data string makes Alpine rebuild the picker, which wipes the chosen date.
    $render = fn (string $min, string $max): string => Blade::render(
        '<x-datetime-picker label="Finished" :min="$min" :max="$max" />', compact('min', 'max'),
    );
    $xData = fn (string $html): string => preg_match('/x-data="(datetimePicker\(.*?)"/s', $html, $match) === 1 ? $match[1] : '';

    $first = $render('2026-01-01T00:00', '2026-06-15T09:00');
    $later = $render('2026-02-01T00:00', '2026-06-15T09:05');

    expect($xData($first))->not->toBe('')->toBe($xData($later))
        ->and($first)->toContain('data-min="2026-01-01T00:00"', 'data-max="2026-06-15T09:00"')
        ->and($later)->toContain('data-min="2026-02-01T00:00"', 'data-max="2026-06-15T09:05"');
});
