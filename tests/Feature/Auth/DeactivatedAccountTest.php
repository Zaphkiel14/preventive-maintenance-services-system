<?php

use App\Livewire\Settings\Security;
use App\Livewire\Users\Index;
use App\Livewire\Users\UserEdit;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/** The first component snapshot on a page, as the browser would send it back. */
function pageSnapshot(string $html, string $component): string
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

    return collect($matches[1])
        ->map(fn (string $snapshot): string => html_entity_decode($snapshot, ENT_QUOTES))
        ->first(fn (string $snapshot): bool => json_decode($snapshot, true)['memo']['name'] === $component);
}

function signIn(User $user, string $password = 'password'): TestResponse
{
    return test()->post(route('login.store'), ['email' => $user->email, 'password' => $password]);
}

it('tells only someone who knows the password that the account is deactivated', function () {
    $user = User::factory()->deactivated()->create();

    signIn($user, 'wrong-password')->assertSessionHasErrors(['email' => __('auth.failed')]);
    signIn($user)->assertSessionHasErrors(['email' => 'Your account has been deactivated. Contact an administrator.']);

    $this->assertGuest();
});

it('gives the usual message for an unknown email', function () {
    $this->post(route('login.store'), ['email' => 'nobody@example.com', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

it('lets an active account sign in', function () {
    $user = User::factory()->create();

    signIn($user)->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

it('signs a deactivated person out on their next page', function () {
    $user = User::factory()->create();
    signIn($user);
    $this->get(route('dashboard'))->assertOk();
    $user->forceFill(['deactivated_at' => now()])->save();
    auth()->forgetGuards();

    $this->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email']);

    $this->assertGuest();
});

it('refuses an action from a page left open by a deactivated administrator', function () {
    $admin = User::factory()->admin()->create();
    $gone = User::factory()->deactivated()->create();
    signIn($admin);
    $snapshot = pageSnapshot($this->get(route('users.index'))->assertOk()->getContent(), app('livewire.factory')->resolveComponentName(Index::class));
    $admin->forceFill(['deactivated_at' => now()])->save();
    auth()->forgetGuards();

    $response = $this->withHeaders(['X-Livewire' => 'true'])->postJson(app('livewire')->getUpdateUri(), ['components' => [[
        'snapshot' => $snapshot,
        'updates' => [],
        'calls' => [['method' => 'reactivate', 'params' => [$gone->id], 'metadata' => []]],
    ]]]);

    expect($response->isOk())->toBeFalse()
        ->and($gone->fresh()->isActive())->toBeFalse();
    $this->assertGuest();
});

it('ends the other sessions of an account whose password changed', function () {
    $user = User::factory()->create();
    signIn($user);
    $this->get(route('dashboard'))->assertOk();
    $user->forceFill(['password' => 'changed-elsewhere-1'])->save();
    auth()->forgetGuards();

    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $this->assertGuest();
});

it('keeps your own session when you change your password', function (Closure $change) {
    $admin = User::factory()->admin()->create();
    signIn($admin);
    $this->get(route('dashboard'))->assertOk();

    $change($admin);
    auth()->forgetGuards();

    $this->get(route('dashboard'))->assertOk();
    $this->assertAuthenticatedAs($admin);
})->with([
    'on the security page' => [fn (User $admin) => Livewire::test(Security::class)
        ->set('current_password', 'password')
        ->set('password', 'my-new-password-1')
        ->set('password_confirmation', 'my-new-password-1')
        ->call('updatePassword')
        ->assertHasNoErrors()],
    'on the users page' => [fn (User $admin) => Livewire::test(UserEdit::class)
        ->call('open', $admin->id)
        ->set('form.password', 'my-new-password-1')
        ->set('form.password_confirmation', 'my-new-password-1')
        ->call('save')
        ->assertHasNoErrors()],
]);
