<?php

use App\Livewire\Schedule\VisitEdit;
use App\Livewire\Users\Deactivate;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Models\User;
use App\Services\Users\UserAccessGuard;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->actingAs($this->admin = User::factory()->admin()->create(['name' => 'Ada Admin']));
    $this->leaving = User::factory()->create(['name' => 'Leo Leaving']);
});

function deactivating(User $user): Testable
{
    return Livewire::test(Deactivate::class)->call('open', $user->id);
}

function visitFor(User $user, string $date): MaintenanceVisits
{
    return MaintenanceVisits::factory()->withDevices(serviceableDevice())
        ->create(['assigned_to' => $user->id, 'location' => 'Records Office', 'visit_on' => $date]);
}

it('deactivates an account with nothing open', function () {
    deactivating($this->leaving)->call('deactivate')
        ->assertHasNoErrors()
        ->assertDispatched('user-saved')
        ->assertDispatched('modal-close', name: 'user-deactivate');

    expect($this->leaving->fresh()->isActive())->toBeFalse();
});

it('shows the open visits, unfinished maintenance and who can take over', function () {
    $later = visitFor($this->leaving, '2026-06-20');
    $missed = visitFor($this->leaving, '2026-06-01');
    MaintenanceVisits::factory()->create(['assigned_to' => $this->leaving->id]); // nothing waiting
    $draft = MaintenanceLogs::factory()->create(['performed_by' => $this->leaving->id]);
    MaintenanceLogs::factory()->completed()->create(['performed_by' => $this->leaving->id]);
    User::factory()->deactivated()->create();
    User::factory()->create(['email' => User::serviceEmail('ims')]);
    $colleague = User::factory()->create(['name' => 'Cora']);

    $modal = deactivating($this->leaving)->instance();

    expect($modal->visits->modelKeys())->toBe([$missed->id, $later->id])
        ->and($modal->logs->modelKeys())->toBe([$draft->id])
        ->and($modal->candidates)->toBe([$this->admin->id => 'Ada Admin', $colleague->id => 'Cora']);
});

it('hands planned and missed visits to the chosen person and leaves the rest', function () {
    $colleague = User::factory()->create();
    $planned = visitFor($this->leaving, '2026-06-20');
    $missed = visitFor($this->leaving, '2026-06-01');
    $finished = MaintenanceVisits::factory()->create(['assigned_to' => $this->leaving->id]);
    $draft = MaintenanceLogs::factory()->create(['performed_by' => $this->leaving->id]);

    deactivating($this->leaving)->set('form.hand_over_to', (string) $colleague->id)->call('deactivate')->assertHasNoErrors();

    expect($planned->fresh()->assigned_to)->toBe($colleague->id)
        ->and($missed->fresh()->assigned_to)->toBe($colleague->id)
        ->and($finished->fresh()->assigned_to)->toBe($this->leaving->id)
        ->and($draft->fresh()->performed_by)->toBe($this->leaving->id)
        ->and($this->leaving->fresh()->isActive())->toBeFalse();
});

it('changes nothing without a valid person to take over the visits', function (Closure $receiver) {
    $visit = visitFor($this->leaving, '2026-06-20');

    deactivating($this->leaving)->set('form.hand_over_to', $receiver($this->leaving))->call('deactivate')
        ->assertHasErrors(['form.hand_over_to']);

    expect($this->leaving->fresh()->isActive())->toBeTrue()
        ->and($visit->fresh()->assigned_to)->toBe($this->leaving->id);
})->with([
    'nobody' => [fn (User $leaving): string => ''],
    'the person leaving' => [fn (User $leaving): string => (string) $leaving->id],
    'a deactivated account' => [fn (User $leaving): string => (string) User::factory()->deactivated()->create()->id],
    'a service account' => [fn (User $leaving): string => (string) User::factory()->create(['email' => User::serviceEmail('ims')])->id],
    'an account that does not exist' => [fn (User $leaving): string => '999999'],
]);

it('clears the message once a valid person is chosen', function () {
    visitFor($this->leaving, '2026-06-20');
    $colleague = User::factory()->create();

    deactivating($this->leaving)->call('deactivate')->assertHasErrors(['form.hand_over_to'])
        ->set('form.hand_over_to', (string) $colleague->id)->call('deactivate')->assertHasNoErrors();
});

it('will not let you deactivate yourself', function () {
    User::factory()->admin()->create();

    deactivating($this->admin)->assertForbidden();

    expect($this->admin->fresh()->isActive())->toBeTrue();
});

it('deactivates another administrator while one remains', function () {
    $other = User::factory()->admin()->create();

    deactivating($other)->call('deactivate')->assertHasNoErrors();

    expect($other->fresh()->isActive())->toBeFalse();
});

it('does not count a service account as the other administrator', function (bool $isAdmin, bool $isActive, string $field) {
    // From the screens the actor is always a second administrator, so ask the guard directly.
    $this->admin->forceFill(['email' => User::serviceEmail('actor')])->save();
    $last = User::factory()->admin()->create();
    $guard = app(UserAccessGuard::class);

    $violations = DB::transaction(fn (): array => $guard->violations($guard->lock([$this->admin->id, $last->id]), $this->admin, $last, $isAdmin, $isActive));

    expect($violations)->toHaveKey($field);
})->with([
    'demoting the last one' => [false, true, 'is_admin'],
    'deactivating the last one' => [true, false, 'deactivated_at'],
]);

it('leaves a deactivated person out of the visit technicians', function () {
    $gone = User::factory()->deactivated()->create();

    $technicians = Livewire::test(VisitEdit::class)->call('open')->instance()->technicians();

    expect($technicians)->toHaveKey($this->leaving->id)->not->toHaveKey($gone->id);
});

it('refuses to assign a visit to a deactivated person', function () {
    $gone = User::factory()->deactivated()->create();
    $device = serviceableDevice();

    Livewire::test(VisitEdit::class)->call('open')
        ->set('form.location', 'Records Office')
        ->set('form.visit_on', '2026-06-20')
        ->set('form.device_ids', [$device->id])
        ->set('form.assigned_to', (string) $gone->id)
        ->call('save')
        ->assertHasErrors(['form.assigned_to']);

    expect(MaintenanceVisits::count())->toBe(0);
});

it('asks for another technician when editing a visit still assigned to a deactivated one', function () {
    $gone = User::factory()->deactivated()->create();
    $visit = visitFor($gone, '2026-06-20');

    Livewire::test(VisitEdit::class)->call('open', $visit->id)
        ->assertSet('form.assigned_to', '')
        ->call('save')
        ->assertHasErrors(['form.assigned_to']);

    expect($visit->fresh()->assigned_to)->toBe($gone->id);
});

it('shows what is still open before deactivating', function () {
    visitFor($this->leaving, '2026-06-20');
    $draft = MaintenanceLogs::factory()->create(['performed_by' => $this->leaving->id]);

    deactivating($this->leaving)->assertSee([
        'Deactivate Leo Leaving?',
        'Hand their open visits to',
        'Records Office',
        'Jun 20, 2026',
        '0 of 1 done',
        'Unfinished maintenance',
        $draft->number,
    ]);
});

it('asks for nobody to take over when there are no open visits', function () {
    deactivating($this->leaving)
        ->assertSee('Deactivate Leo Leaving?')
        ->assertDontSee('Hand their open visits to')
        ->assertDontSee('Unfinished maintenance');
});
