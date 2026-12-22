<?php

use App\Models\Devices;
use App\Models\User;
use App\Support\Breadcrumbs;

it('names the device in the breadcrumbs of its page, escaped', function () {
    $device = Devices::factory()->create(['description' => 'Front desk <b>printer</b>']);

    $response = $this->actingAs(User::factory()->create())->get(route('devices.show', $device))->assertOk();

    // The name appears in the heading and again in the breadcrumb trail.
    expect(substr_count($response->getContent(), 'Front desk &lt;b&gt;printer&lt;/b&gt;'))->toBeGreaterThanOrEqual(2)
        ->and($response->getContent())->not->toContain('Front desk <b>printer</b>');
});

it('uses fixed labels for detail pages without a named model', function () {
    expect(array_column(Breadcrumbs::for('maintenance-logs.show'), 'label'))->toBe(['Dashboard', 'Devices', 'Maintenance log']);
});

it('lists the maintenance setup pages in the dropdown only for administrators', function () {
    $pages = fn () => collect(Breadcrumbs::for('equipment-types.index'))->firstWhere('label', 'Maintenance setup')['pages'];

    $this->actingAs(User::factory()->admin()->create());
    expect($pages())->toHaveCount(4);

    $this->actingAs(User::factory()->create());
    expect($pages())->toBeEmpty();
});
