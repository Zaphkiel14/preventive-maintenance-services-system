<?php

use App\Enums\MaintenanceLogStatus;
use App\Livewire\MaintenanceLogs\Edit;
use App\Livewire\MaintenanceLogs\Show;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Dom\Element;
use Dom\HTMLDocument;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->user = User::factory()->create();
});

it('keeps working after the browser sends null for a cleared finish time', function () {
    $log = startDraft($this->user, desktopWithComputerChecklist());

    Livewire::test(Edit::class, ['log' => $log])
        ->set('form.performed_at', null)
        ->call('addAction')
        ->call('addAction')
        ->call('addAction')
        ->call('removeAction', 1)
        ->assertCount('form.actions', 2)
        ->set('form.answers', passingAnswers($log))
        ->set('form.condition_after', 'serviceable')
        ->call('save')
        ->assertHasNoErrors()
        ->call('complete')
        ->assertHasNoErrors();

    $log->refresh();
    expect($log->status)->toBe(MaintenanceLogStatus::Completed)
        ->and($log->performed_at->toDateTimeString())->toBe('2026-06-15 09:00:00')
        ->and($log->actions()->count())->toBe(2);
});

it('keeps working after a cleared start time, which completing still requires', function () {
    $log = startDraft($this->user, desktopWithComputerChecklist());

    Livewire::test(Edit::class, ['log' => $log])
        ->set('form.started_at', null)
        ->call('addAction')
        ->call('addAction')
        ->call('addAction')
        ->call('removeAction', 1)
        ->assertCount('form.actions', 2)
        ->set('form.answers', passingAnswers($log))
        ->set('form.condition_after', 'serviceable')
        ->call('save')
        ->assertHasNoErrors()
        ->call('complete')
        ->assertHasErrors(['form.started_at']);

    expect($log->fresh()->status)->toBe(MaintenanceLogStatus::Draft);
});

it('lists the last five closed maintenances of the same device, newest first', function (string $component) {
    $device = desktopWithComputerChecklist();
    $factory = MaintenanceLogs::factory()->for($device, 'device');
    $closed = collect(range(1, 6))->map(fn (int $month) => $factory->completed()->create(['performed_at' => "2026-0{$month}-01 08:00:00"]));
    $cancelled = $factory->cancelled()->create(['cancelled_at' => '2026-06-10 08:00:00']);
    MaintenanceLogs::factory()->completed()->create(['performed_at' => '2026-06-12 08:00:00']);
    // The log on screen: unfinished for the edit page, the newest completed one for the read-only page.
    $current = $component === Edit::class
        ? $factory->create(['performed_by' => $this->user->id])
        : $closed->last();
    $this->actingAs($this->user);

    $page = Livewire::test($component, ['log' => $current]);

    $expected = collect([$cancelled, ...$closed->reverse()])->reject(fn (MaintenanceLogs $log) => $log->is($current));
    expect(collect($page->get('history'))->pluck('id')->all())->toBe($expected->take(5)->pluck('id')->all())
        ->and($page->get('historyCount'))->toBe($expected->count());
})->with(['edit page' => Edit::class, 'read-only page' => Show::class]);

it('renders every checklist item on both pages', function () {
    $log = startDraft($this->user, desktopWithComputerChecklist());
    $labels = $log->items()->pluck('label');

    foreach ([route('maintenance-logs.edit', $log), route('maintenance-logs.show', $log)] as $url) {
        $response = $this->get($url)->assertOk();
        $labels->each(fn (string $label) => $response->assertSee($label));
    }
});

it('renders the date pickers identically a few minutes later, apart from their limit', function () {
    $log = startDraft($this->user, desktopWithComputerChecklist());
    $render = function () use ($log): array {
        $html = (string) $this->get(route('maintenance-logs.edit', $log))->assertOk()->getContent();
        preg_match_all('/x-data="(datetimePicker\(.*?)"/s', $html, $xData);
        preg_match_all('/data-max="([^"]*)"/', $html, $max);

        return [$xData[1], $max[1]];
    };

    [$xDataAtNine, $maxAtNine] = $render();
    $this->travelTo('2026-06-15 09:05:00');
    [$xDataLater, $maxLater] = $render();

    expect($xDataAtNine)->not->toBeEmpty()->toBe($xDataLater)
        ->and($maxAtNine)->not->toBeEmpty()->each->toContain('09:00')
        ->and($maxLater)->toHaveCount(count($maxAtNine))->each->toContain('09:05');
});

it('names a missing answer in words, without its item id', function () {
    $log = startDraft($this->user, desktopWithComputerChecklist());

    $errors = Livewire::test(Edit::class, ['log' => $log])
        ->set('form.condition_after', 'serviceable')
        ->call('complete')
        ->errors();

    $answerErrors = collect($errors->getMessages())->filter(fn (array $messages, string $key) => str_starts_with($key, 'form.answers.'));

    expect($answerErrors)->not->toBeEmpty()
        ->and($answerErrors->flatten()->unique()->values()->all())->toBe(['The answer field is required.']);
});

it('marks the checklist page holding what a refused completion is missing', function (string $missing) {
    $log = startDraft($this->user, desktopWithComputerChecklist());
    $item = $log->items()->get()->last(fn (MaintenanceLogItems $item): bool => passingAnswers($log)[$item->id]['response'] !== '');
    $answers = passingAnswers($log);
    $answers[$item->id]['response'] = $missing === 'answer' ? '' : $answers[$item->id]['response'];

    $page = Livewire::test(Edit::class, ['log' => $log])
        ->set('form.answers', $answers)
        ->set('form.condition_after', $missing === 'condition' ? '' : 'serviceable')
        ->call('complete')
        ->assertHasErrors();

    $document = HTMLDocument::createFromString($page->html(), LIBXML_NOERROR);
    $sections = collect(iterator_to_array($document->querySelectorAll('section[data-page]')));
    $expected = $missing === 'answer'
        ? $sections->search(fn (Element $section): bool => str_contains($section->innerHTML, "form.answers.{$item->id}."))
        : $sections->count() - 1;

    // Page 0 is the one already open, so the missing answer has to sit further on for this to mean anything.
    expect($expected)->toBeInt()->toBeGreaterThan(0)
        ->and(json_decode($document->querySelector('[data-error-pages]')->getAttribute('data-error-pages')))->toBe([$expected]);
})->with(['a checklist answer' => 'answer', 'the condition on the last page' => 'condition']);

// A query container can trap position: fixed, which would pin the phone's bottom bar to the card instead of the screen.
it('keeps the pinned checklist bar outside every query container', function (string $routeName) {
    $log = startDraft($this->user, desktopWithComputerChecklist());

    $html = (string) $this->get(route($routeName, $log))->assertOk()->getContent();

    $element = HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelector('[data-checklist-bar]');
    expect($element)->not->toBeNull();

    for (; $element !== null; $element = $element->parentElement) {
        expect($element->getAttribute('class') ?? '')->not->toContain('@container');
    }
})->with(['edit page' => 'maintenance-logs.edit', 'read-only page' => 'maintenance-logs.show']);
