<?php

use App\Livewire\Schedule\VisitEdit;
use App\Livewire\Users\Deactivate;
use App\Models\MaintenanceVisitDevices;
use App\Models\MaintenanceVisits;
use App\Models\User;
use App\Notifications\VisitAssigned;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->actingAs($this->admin = User::factory()->admin()->create(['name' => 'Ada Admin']));
    $this->tech = User::factory()->create();
});

function assignVisit(User $to, ?string $note = null): Testable
{
    return Livewire::test(VisitEdit::class)->call('open')
        ->set('form.location', 'Records Office')
        ->set('form.visit_on', '2026-06-20')
        ->set('form.device_ids', [serviceableDevice()->id])
        ->set('form.assigned_to', (string) $to->id)
        ->set('form.note', (string) $note)
        ->call('save')
        ->assertHasNoErrors();
}

it('tells the technician a visit was given to them', function () {
    assignVisit($this->tech, 'Bring toner');

    $notice = $this->tech->notifications()->sole();
    expect($notice->type)->toBe(VisitAssigned::class)
        ->and($notice->read_at)->toBeNull()
        ->and($notice->data)->toMatchArray([
            'title' => 'A visit was assigned to you',
            'body' => "Records Office, Jun 20, 2026 – from Ada Admin\nNote: Bring toner",
            'route' => 'schedule.index',
            'params' => ['mine' => '1', 'day' => '2026-06-20'],
        ])
        ->and($this->admin->notifications()->count())->toBe(0);
});

it('says nothing when people plan their own visit', function () {
    assignVisit($this->admin);

    expect($this->admin->notifications()->count())->toBe(0);
});

it('tells only a newly assigned technician when a visit is edited', function () {
    Notification::fake();
    $visit = MaintenanceVisits::factory()->withDevices(serviceableDevice())
        ->create(['assigned_to' => $this->tech->id, 'location' => 'Records Office', 'visit_on' => '2026-06-20']);
    $other = User::factory()->create();

    Livewire::test(VisitEdit::class)->call('open', $visit->id)->set('form.note', 'Changed')->call('save')->assertHasNoErrors();
    Notification::assertNothingSent();

    Livewire::test(VisitEdit::class)->call('open', $visit->id)->set('form.assigned_to', (string) $other->id)->call('save')->assertHasNoErrors();
    Notification::assertSentTo($other, VisitAssigned::class);
    Notification::assertCount(1);
});

it('sends one notice for all the visits handed over at deactivation', function () {
    $receiver = User::factory()->create();
    MaintenanceVisits::factory()->count(2)->withDevices(serviceableDevice())->create(['assigned_to' => $this->tech->id]);

    Livewire::test(Deactivate::class)->call('open', $this->tech->id)->set('form.hand_over_to', (string) $receiver->id)->call('deactivate')->assertHasNoErrors();

    $notice = $receiver->notifications()->sole();
    expect($notice->data)->toMatchArray([
        'title' => '2 visits were assigned to you',
        'body' => 'Ada Admin handed them to you.',
        'params' => ['mine' => '1'],
    ]);
});

it('stays quiet when an administrator takes the visits over', function () {
    MaintenanceVisits::factory()->withDevices(serviceableDevice())->create(['assigned_to' => $this->tech->id]);

    Livewire::test(Deactivate::class)->call('open', $this->tech->id)->set('form.hand_over_to', (string) $this->admin->id)->call('deactivate')->assertHasNoErrors();

    expect($this->admin->notifications()->count())->toBe(0);
});

it('still saves the visit when the notice cannot be written', function () {
    Schema::drop('notifications');

    assignVisit($this->tech);

    expect(MaintenanceVisits::count())->toBe(1);
});

it('emails only while the setting is on', function (bool $on, array $channels) {
    config(['pmss.mail_reminders' => $on]);
    Notification::fake();

    assignVisit($this->tech);

    Notification::assertSentTo($this->tech, VisitAssigned::class, fn (VisitAssigned $notice, array $via): bool => $via === $channels);
})->with([[false, ['database']], [true, ['database', 'mail']]]);

it('never writes to deactivated or service accounts', function (Closure $account) {
    config(['pmss.mail_reminders' => true]);
    $user = $account();

    $user->notify(new VisitAssigned('Ada', 1, '2026-06-20', 'Records Office'));

    expect($user->notifications()->count())->toBe(0)
        ->and(app('mail.manager')->mailer()->getSymfonyTransport()->messages())->toHaveCount(0);
})->with([
    'deactivated' => [fn () => User::factory()->deactivated()->create()],
    'service' => [fn () => User::factory()->create(['email' => User::serviceEmail('ims')])],
]);

it('keeps names and notes from becoming links or formatting in the email', function () {
    $notice = new VisitAssigned('[Ada](https://evil.test)', 1, '2026-06-20', '**Office**', "<https://evil.test/a>\n![x](https://evil.test/i.png) <script>alert(1)</script>");

    $html = (string) $notice->toMail(User::factory()->create(['name' => '<b>Bo</b>']))->render();

    expect($html)->not->toContain('href="https://evil.test')
        ->not->toContain('src="https://evil.test')
        ->not->toContain('<strong>Office')
        ->not->toContain('<script>')
        ->not->toContain('<b>Bo</b>')
        ->toContain('href="'.e(route('schedule.index', ['mine' => '1', 'day' => '2026-06-20'])).'"');
});

it('says nothing when the visit fails to save', function () {
    Notification::fake();
    MaintenanceVisitDevices::creating(fn () => throw new RuntimeException('Broken.'));

    expect(fn () => assignVisit($this->tech))->toThrow(RuntimeException::class);

    expect(MaintenanceVisits::count())->toBe(0);
    Notification::assertNothingSent();
});

it('keeps the visit and the hand-over when writing the notice fails', function () {
    DatabaseNotification::creating(fn () => throw new RuntimeException('Broken.'));
    Exceptions::fake();
    $receiver = User::factory()->create();

    assignVisit($this->tech);
    Livewire::test(Deactivate::class)->call('open', $this->tech->id)->set('form.hand_over_to', (string) $receiver->id)->call('deactivate')->assertHasNoErrors();

    Exceptions::assertReported(RuntimeException::class);
    expect(MaintenanceVisits::query()->sole()->assigned_to)->toBe($receiver->id)
        ->and($this->tech->fresh()->isActive())->toBeFalse();
});
