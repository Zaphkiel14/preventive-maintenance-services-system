<?php

use App\Enums\RegistrationStatus;
use App\Livewire\Devices\Index as DevicesIndex;
use App\Livewire\Maintenance\Index as MaintenanceIndex;
use App\Livewire\Schedule\Index as ScheduleIndex;
use App\Models\Devices;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Models\User;
use App\Notifications\DailySummary;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-06-15 07:00:00');
    $this->user = User::factory()->create();
});

function reminderVisit(User $user, string $date, string $office): MaintenanceVisits
{
    return MaintenanceVisits::factory()->withDevices(serviceableDevice())
        ->create(['assigned_to' => $user->id, 'visit_on' => $date, 'location' => $office]);
}

function summaryBody(User $user): string
{
    return $user->notifications()->sole()->data['body'];
}

it('summarises today, tomorrow and missed visits, not later ones', function () {
    reminderVisit($this->user, '2026-06-15', 'Today Office');
    reminderVisit($this->user, '2026-06-16', 'Tomorrow Office');
    reminderVisit($this->user, '2026-06-01', 'Missed Office');
    reminderVisit($this->user, '2026-06-17', 'Later Office');
    MaintenanceVisits::factory()->create(['assigned_to' => $this->user->id, 'visit_on' => '2026-06-15', 'location' => 'Empty Office']);

    $this->artisan('pmss:send-reminders')->expectsOutputToContain('Summaries sent: 1')->assertSuccessful();

    $notice = $this->user->notifications()->sole();
    expect($notice->data['title'])->toBe('Your summary for Jun 15')
        ->and($notice->data['body'])->toBe(implode("\n", [
            'Visits today: 1 – Today Office (Jun 15)',
            'Visits tomorrow: 1 – Tomorrow Office (Jun 16)',
            'Missed visits: 1 – Missed Office (Jun 1)',
        ]));
});

it('names three visits and counts the rest', function () {
    foreach (['A', 'B', 'C', 'D', 'E'] as $office) {
        reminderVisit($this->user, '2026-06-15', $office);
    }

    $this->artisan('pmss:send-reminders')->assertSuccessful();

    expect(summaryBody($this->user))->toBe('Visits today: 5 – A (Jun 15), B (Jun 15), C (Jun 15) and 2 more');
});

it('tells administrators only about overdue equipment and rejected registrations', function () {
    $admin = User::factory()->admin()->create();
    serviceableDevice(['next_maintenance_due_on' => '2026-06-14']);
    serviceableDevice(['next_maintenance_due_on' => '2026-06-15']);
    Devices::factory()->unregistered()->create(['registration_status' => RegistrationStatus::Rejected]);

    $this->artisan('pmss:send-reminders')->assertSuccessful();

    expect(summaryBody($admin))->toBe("Overdue equipment: 1\nRegistrations rejected by IMS: 1")
        ->and($this->user->notifications()->count())->toBe(0);
});

it('leaves out deactivated and service accounts', function () {
    $gone = User::factory()->admin()->deactivated()->create();
    $service = User::factory()->admin()->create(['email' => User::serviceEmail('ims')]);
    serviceableDevice(['next_maintenance_due_on' => '2026-06-01']);
    Notification::fake();

    $this->artisan('pmss:send-reminders')->assertSuccessful();

    Notification::assertNotSentTo([$gone, $service], DailySummary::class);
});

it('sends one summary a day however often it runs, and a new one the next day', function (bool $mail) {
    config(['pmss.mail_reminders' => $mail]);
    reminderVisit($this->user, '2026-06-16', 'Office');

    $this->artisan('pmss:send-reminders')->assertSuccessful();
    $this->artisan('pmss:send-reminders')->expectsOutputToContain('Summaries sent: 0; failed: 0')->assertSuccessful();

    expect($this->user->notifications()->count())->toBe(1)
        ->and(app('mail.manager')->mailer()->getSymfonyTransport()->messages())->toHaveCount($mail ? 1 : 0);

    $this->travelTo('2026-06-16 07:00:00');
    $this->artisan('pmss:send-reminders')->assertSuccessful();

    expect($this->user->notifications()->count())->toBe(2);
})->with([false, true]);

it('deletes notices older than 90 days', function () {
    $write = function (string $when): void {
        $this->travelTo($when);
        reminderVisit($this->user, substr($when, 0, 10), 'Office');
        $this->artisan('pmss:send-reminders');
        MaintenanceVisits::query()->delete();
    };
    $write('2026-03-16 07:00:00');
    $write('2026-03-18 07:00:00');
    $this->travelTo('2026-06-15 07:00:00');

    $this->artisan('pmss:send-reminders')->assertSuccessful();

    expect($this->user->notifications()->pluck('created_at')->map->toDateString()->all())->toBe(['2026-03-18']);
});

it('runs every day at seven', function () {
    expect(scheduledEvent('pmss:send-reminders')->expression)->toBe('0 7 * * *');
});

it('leads to a page that shows what it reports', function () {
    $this->actingAs($this->user);
    $summary = fn (array $visits, int $overdue = 0, int $rejected = 0) => (new DailySummary('2026-06-15', $visits, $overdue, $rejected))->link();

    $visits = [['date' => '2026-06-01', 'office' => 'A'], ['date' => '2026-06-16', 'office' => 'B']];
    $link = $summary($visits);
    Livewire::withQueryParams($link['params'])->test(ScheduleIndex::class)->assertSet('day', '2026-06-16')->assertSet('mine', true);
    expect($summary([$visits[0]])['params']['day'])->toBe('2026-06-01');

    $overdue = $summary([], 2);
    expect($overdue['route'])->toBe('maintenance.index');
    Livewire::withQueryParams($overdue['params'])->test(MaintenanceIndex::class)->assertSet('status', 'overdue');

    $rejected = $summary([], 0, 1);
    expect($rejected['route'])->toBe('devices.index');
    Livewire::withQueryParams($rejected['params'])->test(DevicesIndex::class)->assertSet('source', 'unregistered');
});

it('leaves out visits already serviced', function () {
    $visit = reminderVisit($this->user, '2026-06-15', 'Done Office');
    $device = $visit->devices()->first();
    $visit->visitDevices()->update(['maintenance_log_id' => MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id])->id]);

    $this->artisan('pmss:send-reminders')->expectsOutputToContain('Summaries sent: 0')->assertSuccessful();

    expect($this->user->notifications()->count())->toBe(0);
});

it('carries on when one person\'s summary fails, and reports it', function () {
    $other = User::factory()->create();
    reminderVisit($this->user, '2026-06-15', 'A');
    reminderVisit($other, '2026-06-15', 'B');
    DatabaseNotification::creating(function (DatabaseNotification $notice): void {
        if ($notice->notifiable_id === $this->user->id) {
            throw new RuntimeException('Broken.');
        }
    });
    Exceptions::fake();

    $this->artisan('pmss:send-reminders')->expectsOutputToContain('Summaries sent: 1; failed: 1')->assertFailed();

    Exceptions::assertReported(RuntimeException::class);
    expect($other->notifications()->count())->toBe(1);
});

it('queues one email a day, and sends none to someone deactivated before the queue runs', function (bool $deactivated) {
    config(['pmss.mail_reminders' => true, 'queue.default' => 'database']);
    reminderVisit($this->user, '2026-06-16', 'Office');

    $this->artisan('pmss:send-reminders')->assertSuccessful();
    $this->artisan('pmss:send-reminders')->assertSuccessful();

    $sent = fn () => app('mail.manager')->mailer()->getSymfonyTransport()->messages();
    expect($this->user->notifications()->count())->toBe(1)
        ->and(DB::table('jobs')->count())->toBe(1)
        ->and($sent())->toHaveCount(0);

    if ($deactivated) {
        $this->user->forceFill(['deactivated_at' => now()])->save();
    }

    $this->artisan('queue:work', ['--stop-when-empty' => true, '--memory' => 2048])->assertSuccessful();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and($sent())->toHaveCount($deactivated ? 0 : 1);
})->with([false, true]);
