<?php

use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['name' => 'Jane Clerk']));
});

test('the app header shows breadcrumbs, theme toggle and profile menu', function () {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-flux-breadcrumbs', false)
        ->assertSee('Toggle light / dark mode')
        ->assertSee('data-test="header-menu-button"', false)
        ->assertSee('Jane Clerk')
        ->assertSee('action="'.route('logout').'"', false)
        ->assertDontSee('data-test="menu-home-link"', false)
        ->assertDontSee('data-test="sidebar-menu-button"', false)
        ->assertDontSee('github.com/laravel', false)
        ->assertDontSee('laravel.com/docs/starter-kits', false);
});

test('a skip link leads to the main content', function () {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['href="#main-content"', 'id="main-content"'], false);
});

test('the sidebar lists the dashboard, then the configuration pages', function () {
    $content = $this->get(route('dashboard'))->assertOk()->getContent();

    $sidebar = HTMLDocument::createFromString($content, LIBXML_NOERROR)->querySelector('[data-flux-sidebar]');

    expect($sidebar)->not->toBeNull();

    TestResponse::fromBaseResponse(response($sidebar->innerHTML))->assertSeeInOrder([
        'href="'.route('dashboard').'"',
        'Dashboard',
        'Configurations',
    ], false);

    expect(Str::after($sidebar->innerHTML, 'Configurations'))
        ->toContain('href="'.route('profile.edit').'"')
        ->toContain('href="'.route('security.edit').'"')
        ->toContain('href="'.route('appearance.edit').'"');
});

test('every route in the navigation map exists', function () {
    $routes = collect(config('navigation.sections'))
        ->flatMap(fn (array $section): array => array_keys($section['pages']))
        ->push(config('navigation.home.route'));

    expect($routes->reject(fn (string $route): bool => Route::has($route))->all())->toBeEmpty();
});
