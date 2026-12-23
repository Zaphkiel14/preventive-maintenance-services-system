<?php

use App\Livewire\NotificationBell;
use App\Models\User;
use App\Notifications\VisitAssigned;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->actingAs($this->user = User::factory()->create());
});

function noticeFor(User $user, string $from = 'Ada'): string
{
    $user->notify(new VisitAssigned($from, 1, '2026-06-20', 'Records Office'));

    return $user->notifications()->latest()->first()->id;
}

it('shows only your own notices, the latest ten, newest first', function () {
    foreach (range(1, 11) as $minute) {
        $this->travelTo("2026-06-15 09:{$minute}:00");
        noticeFor($this->user, "Sender {$minute}");
    }
    noticeFor(User::factory()->create(), 'Somebody else');

    $bell = Livewire::test(NotificationBell::class)->instance();

    expect($bell->unreadCount)->toBe(11)
        ->and($bell->notices)->toHaveCount(10)
        ->and($bell->notices[0]['body'])->toContain('Sender 11')
        ->and($bell->notices[9]['body'])->toContain('Sender 2')
        ->and($bell->notices[0]['url'])->toBe(route('schedule.index', ['mine' => '1', 'day' => '2026-06-20'], false));
});

it('marks a notice read and goes where it leads', function () {
    $id = noticeFor($this->user);

    Livewire::test(NotificationBell::class)
        ->call('open', $id)
        ->assertRedirect(route('schedule.index', ['mine' => '1', 'day' => '2026-06-20'], false));

    expect($this->user->unreadNotifications()->count())->toBe(0);
});

it('does not open or mark somebody else\'s notice', function () {
    $other = User::factory()->create();
    $id = noticeFor($other);

    try {
        Livewire::test(NotificationBell::class)->call('open', $id)->assertNotFound();
    } catch (ModelNotFoundException) {
        // A 404 in the browser.
    }

    expect($other->unreadNotifications()->count())->toBe(1);
});

it('marks only your own notices read', function () {
    $other = User::factory()->create();
    noticeFor($this->user);
    noticeFor($other);

    Livewire::test(NotificationBell::class)->call('markAllRead');

    expect($this->user->unreadNotifications()->count())->toBe(0)
        ->and($other->unreadNotifications()->count())->toBe(1);
});

it('never leads anywhere a stored notice should not', function (array $data) {
    $id = noticeFor($this->user);
    $this->user->notifications()->first()->update(['data' => $data]);

    $page = Livewire::test(NotificationBell::class);
    expect($page->instance()->notices[0]['url'])->toBeNull();

    $page->call('open', $id)->assertNoRedirect();
})->with([
    'nothing' => [[]],
    'an address' => [['title' => 'x', 'route' => 'https://evil.test']],
    'another route' => [['title' => 'x', 'route' => 'logout']],
    'wrong types' => [['title' => ['x'], 'body' => 5, 'route' => 'schedule.index', 'params' => 'x']],
]);

it('stays empty while the table is missing', function () {
    Schema::drop('notifications');

    $bell = Livewire::test(NotificationBell::class)->assertOk()->instance();

    expect($bell->unreadCount)->toBe(0)->and($bell->notices)->toBe([]);
});

it('shows the bell in the header of every signed-in page, with the unread count', function () {
    noticeFor($this->user);

    foreach (['dashboard', 'schedule.index', 'devices.index', 'profile.edit'] as $route) {
        $this->get(route($route))->assertOk()
            ->assertSee('data-test="notification-bell"', false)
            ->assertSee('Notifications, 1 unread');
    }
});

it('keeps pages working with a malformed or unknown stored notice', function () {
    noticeFor($this->user);
    $this->user->notifications()->first()->update(['type' => 'App\\Notifications\\Gone', 'data' => ['title' => ['x'], 'route' => 'https://evil.test', 'params' => [['y']]]]);

    $this->get(route('dashboard'))->assertOk()->assertSee('Notification')->assertDontSee('evil.test');
});

it('keeps pages working while the table is missing', function () {
    Schema::drop('notifications');

    $this->get(route('dashboard'))->assertOk()->assertSee('No notifications yet.');
});

it('shows the text of a notice, escaped', function () {
    noticeFor($this->user, '<script>alert(1)</script>');

    Livewire::test(NotificationBell::class)
        ->assertSee('A visit was assigned to you')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertSee('Mark all as read')
        ->call('markAllRead')
        ->assertDontSee('Mark all as read');
});
