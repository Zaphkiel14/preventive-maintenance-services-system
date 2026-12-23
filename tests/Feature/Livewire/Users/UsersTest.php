<?php

use App\Livewire\Users\Deactivate;
use App\Livewire\Users\Index;
use App\Livewire\Users\UserEdit;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Ada Admin', 'email' => 'ada@example.com']);
    $this->actingAs($this->admin);
});

/** @param  array<string, mixed>  $set */
function userForm(?User $user, array $set = []): Testable
{
    $form = Livewire::test(UserEdit::class)->call('open', $user?->id);

    foreach ($set as $property => $value) {
        $form->set("form.{$property}", $value);
    }

    return $form;
}

/** @return array<string, mixed> */
function newAccount(array $overrides = []): array
{
    return [
        'name' => 'Nina New',
        'email' => 'nina@example.com',
        'position' => ' IT Officer ',
        'password' => 'temporary-pass-1',
        'password_confirmation' => 'temporary-pass-1',
        ...$overrides,
    ];
}

/** @return list<int> */
function listedUserIds(Testable $page): array
{
    return collect($page->instance()->users->items())->pluck('id')->all();
}

describe('access', function () {
    it('shows the users page to an active administrator', function () {
        $this->get(route('users.index'))->assertOk();
    });

    it('sends a guest to the login page', function () {
        auth()->logout();

        $this->get(route('users.index'))->assertRedirect(route('login'));
    });

    it('forbids staff from the page and from every user action', function () {
        $staff = User::factory()->create();
        $other = User::factory()->create(['name' => 'Otto']);
        $gone = User::factory()->deactivated()->create();
        $this->actingAs($staff);

        $this->get(route('users.index'))->assertForbidden();
        Livewire::test(Index::class)->call('reactivate', $gone->id)->assertForbidden();
        Livewire::test(UserEdit::class)->call('open', $other->id)->assertForbidden();
        Livewire::test(UserEdit::class)->call('save')->assertForbidden();
        Livewire::test(Deactivate::class)->call('open', $other->id)->assertForbidden();
        Livewire::test(Deactivate::class)->call('deactivate')->assertForbidden();

        expect($gone->fresh()->isActive())->toBeFalse()
            ->and($other->fresh()->isActive())->toBeTrue()
            ->and(User::count())->toBe(4);
    });

    it('stops an administrator who was demoted while the modal was open', function (string $component) {
        $other = User::factory()->create(['name' => 'Otto']);
        $modal = Livewire::test($component)->call('open', $other->id);
        User::factory()->admin()->create();
        $this->admin->forceFill(['is_admin' => false])->save();

        $modal->call($component === UserEdit::class ? 'save' : 'deactivate')->assertForbidden();

        expect($other->fresh())->name->toBe('Otto')->deactivated_at->toBeNull();
    })->with([UserEdit::class, Deactivate::class]);

    it('keeps the edited account id out of the browser\'s reach', function (string $component) {
        $other = User::factory()->create();

        Livewire::test($component)->set('form.userId', $other->id);
    })->with([UserEdit::class, Deactivate::class])->throws(CannotUpdateLockedPropertyException::class);
});

describe('the list', function () {
    it('never opens or reactivates a service account', function (string $component, string $action) {
        $service = User::factory()->create(['email' => User::serviceEmail('ims')]);

        try {
            Livewire::test($component)->call($action, $service->id)->assertNotFound();
        } catch (ModelNotFoundException) {
            // Outside the list's scope: a 404 in the browser.
            expect(true)->toBeTrue();
        }
    })->with([
        'edit' => [UserEdit::class, 'open'],
        'deactivate' => [Deactivate::class, 'open'],
        'reactivate' => [Index::class, 'reactivate'],
    ]);

    it('never lists a service account', function () {
        User::factory()->create(['email' => User::serviceEmail('ims')]);

        expect(listedUserIds(Livewire::test(Index::class)))->toBe([$this->admin->id]);
    });

    it('filters by search, role and status, and clears them', function () {
        $staff = User::factory()->create(['name' => 'Ben', 'email' => 'ben@example.com', 'position' => 'Encoder']);
        $gone = User::factory()->deactivated()->create(['name' => 'Cara', 'email' => 'cara@office.test']);
        $page = Livewire::test(Index::class);

        expect(listedUserIds($page->set('search', 'encod')))->toBe([$staff->id])
            ->and(listedUserIds($page->set('search', 'office.test')))->toBe([$gone->id])
            ->and(listedUserIds($page->set('search', '%')))->toBe([]);
        $page->set('search', '');
        expect(listedUserIds($page->set('role', 'admin')))->toBe([$this->admin->id])
            ->and(listedUserIds($page->set('role', 'staff')))->toBe([$staff->id, $gone->id])
            ->and(listedUserIds($page->set('status', 'deactivated')))->toBe([$gone->id])
            ->and(listedUserIds($page->set('status', 'active')))->toBe([$staff->id]);

        $page->call('clearFilters');
        expect(listedUserIds($page))->toBe([$this->admin->id, $staff->id, $gone->id]);
    });

    it('goes back to page one when a filter changes', function () {
        User::factory()->count(25)->create();

        Livewire::test(Index::class)->call('setPage', 2)->set('role', 'staff')->assertSet('paginators.page', 1);
    });

    it('counts each account\'s open visits and unfinished maintenance', function () {
        $staff = User::factory()->create(['name' => 'Ben']);
        MaintenanceVisits::factory()->withDevices(serviceableDevice())->create(['assigned_to' => $staff->id]);
        MaintenanceVisits::factory()->past()->withDevices(serviceableDevice())->create(['assigned_to' => $staff->id]);
        MaintenanceVisits::factory()->create(['assigned_to' => $staff->id]); // nothing waiting
        MaintenanceLogs::factory()->create(['performed_by' => $staff->id]);
        MaintenanceLogs::factory()->pending()->create(['performed_by' => $staff->id]);
        MaintenanceLogs::factory()->completed()->create(['performed_by' => $staff->id]);
        MaintenanceLogs::factory()->cancelled()->create(['performed_by' => $staff->id]);

        $row = collect(Livewire::test(Index::class)->instance()->users->items())->firstWhere('id', $staff->id);

        expect($row)->open_visits_count->toEqual(2)->unfinished_logs_count->toEqual(2);
    });

    it('sorts by every column, both ways', function (string $column) {
        User::factory()->create(['name' => 'Zed']);
        User::factory()->deactivated()->create(['name' => 'Bob', 'position' => 'Encoder']);
        $page = Livewire::test(Index::class)->call('sort', $column);

        expect(listedUserIds($page))->toHaveCount(3);
        expect(listedUserIds($page->call('sort', $column)))->toHaveCount(3);
    })->with(['name', 'email', 'position', 'role', 'status', 'open_visits', 'unfinished']);

    it('lets a deactivated person back in', function () {
        $gone = User::factory()->deactivated()->create();

        Livewire::test(Index::class)->call('reactivate', $gone->id);

        expect($gone->fresh()->isActive())->toBeTrue();
    });
});

describe('adding and editing', function () {
    it('adds an account that can sign in with the temporary password', function () {
        userForm(null, newAccount(['email' => 'Nina@Example.com']))
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('user-saved')
            ->assertDispatched('modal-close', name: 'user-edit')
            ->assertSet('form.password', '');

        $user = User::query()->where('email', 'nina@example.com')->sole();
        expect($user)->name->toBe('Nina New')->position->toBe('IT Officer')->is_admin->toBeFalse()
            ->and($user->email_verified_at)->not->toBeNull()
            ->and($user->isActive())->toBeTrue()
            ->and(Hash::check('temporary-pass-1', $user->password))->toBeTrue();
    });

    it('adds an administrator', function () {
        userForm(null, newAccount(['is_admin' => true]))->call('save')->assertHasNoErrors();

        expect(User::query()->where('email', 'nina@example.com')->sole()->is_admin)->toBeTrue();
    });

    it('rejects invalid details', function (array $input, string $field) {
        userForm(null, newAccount($input))->call('save')->assertHasErrors(["form.{$field}"]);

        expect(User::count())->toBe(1);
    })->with([
        'no name' => [['name' => ''], 'name'],
        'no email' => [['email' => ''], 'email'],
        'a taken email, any case' => [['email' => 'ADA@example.com'], 'email'],
        'the service domain' => [['email' => 'sneaky@service.invalid'], 'email'],
        'the service domain in capitals' => [['email' => 'sneaky@SERVICE.INVALID'], 'email'],
        'a long position' => [['position' => str_repeat('a', 256)], 'position'],
        'no password' => [['password' => '', 'password_confirmation' => ''], 'password'],
        'an unconfirmed password' => [['password_confirmation' => 'something-else-1'], 'password'],
    ]);

    it('keeps the password when it is left blank, and replaces it when set', function () {
        $user = User::factory()->create(['name' => 'Ben']);
        $hash = $user->password;

        userForm($user)->assertSet('form.name', 'Ben')->set('form.name', 'Benjamin')->call('save')->assertHasNoErrors();
        expect($user->fresh())->name->toBe('Benjamin')->password->toBe($hash);

        userForm($user->fresh(), ['password' => 'temporary-pass-2', 'password_confirmation' => 'temporary-pass-2'])
            ->call('save')->assertHasNoErrors();
        expect(Hash::check('temporary-pass-2', $user->fresh()->password))->toBeTrue();
    });

    it('does not reactivate or verify anything when editing', function () {
        $gone = User::factory()->deactivated()->unverified()->create();

        userForm($gone, ['name' => 'Renamed'])->call('save')->assertHasNoErrors();

        expect($gone->fresh())->name->toBe('Renamed')->email_verified_at->toBeNull()
            ->and($gone->fresh()->isActive())->toBeFalse();
    });

    it('promotes and demotes others', function () {
        $user = User::factory()->create();

        userForm($user, ['is_admin' => true])->call('save')->assertHasNoErrors();
        expect($user->fresh()->is_admin)->toBeTrue();

        userForm($user->fresh(), ['is_admin' => false])->call('save')->assertHasNoErrors();
        expect($user->fresh()->is_admin)->toBeFalse();
    });

    it('will not let you remove your own administrator access', function () {
        User::factory()->admin()->create();

        userForm($this->admin, ['is_admin' => false])->call('save')->assertHasErrors(['form.is_admin']);

        expect($this->admin->fresh()->is_admin)->toBeTrue();
    });

    it('never takes the administrator flag by mass assignment', function () {
        $user = new User(['name' => 'x', 'is_admin' => true, 'deactivated_at' => now()]);

        expect($user->is_admin)->toBeNull()->and($user->deactivated_at)->toBeNull();
    });
});

describe('what the page shows', function () {
    it('lists each account with its details and actions', function () {
        $staff = User::factory()->create(['name' => 'Ben Staff', 'email' => 'ben@example.com', 'position' => 'Encoder']);
        $gone = User::factory()->deactivated()->create(['name' => 'Cara Gone']);

        Livewire::test(Index::class)
            ->assertSee(['Ben Staff', 'ben@example.com', 'Encoder', 'Cara Gone', 'Administrator', 'Deactivated'])
            ->assertSeeHtml("\$dispatch('deactivate-user', { id: {$staff->id} })")
            ->assertDontSeeHtml("\$dispatch('deactivate-user', { id: {$this->admin->id} })")
            ->assertDontSeeHtml("\$dispatch('deactivate-user', { id: {$gone->id} })")
            ->assertSeeHtml("\$wire.reactivate({$gone->id})")
            ->assertDontSeeHtml("\$wire.reactivate({$staff->id})");
    });

    it('says when nothing matches', function () {
        Livewire::test(Index::class)->set('search', 'zzz')->assertSee('No users found');
    });

    it('links to the page in the sidebar for administrators only', function () {
        $link = 'href="'.route('users.index').'"';

        $this->get(route('dashboard'))->assertSee($link, false);
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee($link, false);
    });
});
