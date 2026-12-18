<?php

use App\Models\User;
use Dom\HTMLDocument;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('email');

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('the login page offers the sign in fields and a password reset link', function () {
    $content = $this->get(route('login'))->assertOk()->getContent();

    $page = HTMLDocument::createFromString($content, LIBXML_NOERROR);

    expect($page->querySelector('input[name="email"]'))->not->toBeNull()
        ->and($page->querySelector('input[name="password"]'))->not->toBeNull()
        ->and($page->querySelector('[name="remember"]'))->not->toBeNull()
        ->and($page->querySelector('a[href="'.route('password.request').'"]'))->not->toBeNull();
});

test('guest pages share the header with the app name and theme toggle, without a user menu', function (string $route, array $parameters) {
    config()->set('app.name', 'Maintenance Test App');

    $content = $this->get(route($route, $parameters))
        ->assertOk()
        ->assertSee('Toggle light / dark mode')
        ->assertDontSee('data-test="header-menu-button"', false)
        ->assertDontSee('data-test="logout-button"', false)
        ->getContent();

    $header = HTMLDocument::createFromString($content, LIBXML_NOERROR)->querySelector('header');

    expect($header?->textContent)->toContain('Maintenance Test App');
})->with([
    'login' => ['login', []],
    'forgot password' => ['password.request', []],
    'reset password' => ['password.reset', ['token' => 'any-token']],
]);

test('the confirm password page has the same header for a signed in user', function () {
    config()->set('app.name', 'Maintenance Test App');

    $content = $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertSee('Toggle light / dark mode')
        ->getContent();

    $header = HTMLDocument::createFromString($content, LIBXML_NOERROR)->querySelector('header');

    expect($header?->textContent)->toContain('Maintenance Test App');
});
