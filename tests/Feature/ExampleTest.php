<?php

use App\Models\User;

it('sends a signed-out visitor from the home page to the login page', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

it('sends a signed-in user from the home page to the dashboard', function () {
    $this->actingAs(User::factory()->create())->get(route('home'))->assertRedirect(route('dashboard'));
});
