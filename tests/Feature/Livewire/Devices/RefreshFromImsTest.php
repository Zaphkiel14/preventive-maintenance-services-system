<?php

use App\Livewire\Devices\Index as DevicesIndex;
use App\Livewire\Devices\RefreshFromIms;
use App\Livewire\ImsItemMappings\Index as MappingsIndex;
use App\Models\Devices;
use App\Models\RegistrationRequests;
use App\Models\User;
use App\Services\ImsDeviceSync;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-22 10:40:00');
    $this->actingAs(User::factory()->admin()->create());
});

/** @return array{text: string, variant: string} The toast the last action showed. */
function shownToast(Testable $component): array
{
    $toast = collect($component->effects['dispatches'] ?? [])->sole(fn (array $event) => $event['name'] === 'toast-show');

    return ['text' => $toast['params']['slots']['text'], 'variant' => $toast['params']['dataset']['variant']];
}

/** Nothing the browser receives may name the server, the token or what it answered. */
function expectNoSecrets(Testable $component): void
{
    $sent = json_encode($component->effects).$component->html();

    foreach (['pmss-token', 'ims.test', 'switch.test', 'areas.test', 'SECRET-BODY'] as $secret) {
        expect($sent)->not->toContain($secret);
    }
}

it('pulls everything, checks sent registrations, reloads the offices and says so', function () {
    fakeImsApi();
    fakeAreaHierarchy();
    RegistrationRequests::factory()->submitted()->create(['ims_request_id' => 77]);
    $gone = Devices::factory()->create(['ims_property_line_id' => 900, 'last_synced_at' => now()->subDay()]);

    $component = Livewire::test(RefreshFromIms::class)
        ->call('refresh')
        ->assertDispatched('ims-refreshed');

    expect(shownToast($component))->toBe(['text' => 'Synced from IMS: 1 new, 0 updated, 1 no longer listed.', 'variant' => 'success'])
        ->and($gone->fresh()->isReadOnly())->toBeTrue()
        ->and(app(ImsDeviceSync::class)->lastSyncedAt()?->format('Y-m-d H:i'))->toBe('2026-12-22 10:40');
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/property-registration-requests/77'));
    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://areas.test/'));
});

it('keeps the sync time to itself on the list, mapping and device pages', function (bool $admin) {
    fakeImsApi();
    fakeAreaHierarchy();
    app(ImsDeviceSync::class)->run();
    expect(app(ImsDeviceSync::class)->lastSyncedAt()?->format('Y-m-d H:i'))->toBe('2026-12-22 10:40');
    // Days later, so that 22 December could only come from the sync.
    $this->travel(3)->days();
    $this->actingAs($admin ? User::factory()->admin()->create() : User::factory()->create());
    $pages = [route('devices.index'), route('devices.show', Devices::query()->sole())];

    // The mapping page is for administrators only.
    if ($admin) {
        $pages[] = route('ims-item-mappings.index');
    } else {
        $this->get(route('ims-item-mappings.index'))->assertForbidden();
    }

    foreach ($pages as $page) {
        $this->get($page)->assertOk()
            ->assertDontSee(['10:40', 'Dec 22', 'December 22', 'days ago'])
            ->assertDontSee(['Last synced', 'Not updated from IMS', 'Updated 10', 'Next automatic update']);
    }
})->with(['administrator' => true, 'ordinary user' => false]);

it('says nothing about never having synced', function () {
    fakeImsApi();
    fakeAreaHierarchy();

    Livewire::test(RefreshFromIms::class)->assertDontSee(['Not updated from IMS', 'Updated ']);
});

it('changes nothing and says so while another sync holds the lock', function () {
    fakeImsApi();
    fakeAreaHierarchy();
    Cache::lock('ims-sync.running', 1800)->get();

    $component = Livewire::test(RefreshFromIms::class)->call('refresh')->assertNotDispatched('ims-refreshed');

    expect(shownToast($component))->toBe(['text' => 'A sync is already running. Try again in a moment.', 'variant' => 'danger'])
        ->and(Devices::count())->toBe(0)
        ->and(app(ImsDeviceSync::class)->lastSyncedAt())->toBeNull();
    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/ict-'));
});

it('releases the lock after a failed sync', function () {
    $api = fakeImsApi();
    fakeAreaHierarchy();
    $api->down = true;
    Livewire::test(RefreshFromIms::class)->call('refresh');
    $api->down = false;

    $component = Livewire::test(RefreshFromIms::class)->call('refresh')->assertDispatched('ims-refreshed');

    expect(shownToast($component)['variant'])->toBe('success')
        ->and(Devices::count())->toBe(1);
});

it('refuses a non-admin who calls refresh directly, without sending anything', function () {
    fakeImsApi();
    fakeAreaHierarchy();
    $this->actingAs(User::factory()->create());

    Livewire::test(RefreshFromIms::class)
        ->assertDontSee('Refresh from IMS')
        ->call('refresh')
        ->assertForbidden();

    Http::assertNothingSent();
    expect(Devices::count())->toBe(0);
});

it('allows three refreshes a minute for each user', function () {
    fakeImsApi();
    fakeAreaHierarchy();
    $component = Livewire::test(RefreshFromIms::class);

    foreach (range(1, 3) as $attempt) {
        $component->call('refresh')->assertDispatched('ims-refreshed');
    }

    $sent = Http::recorded()->count();
    $component->call('refresh')->assertNotDispatched('ims-refreshed');

    expect(shownToast($component))->toBe(['text' => 'Too many refreshes. Try again in 60 seconds.', 'variant' => 'warning'])
        ->and(Http::recorded()->count())->toBe($sent);

    Livewire::actingAs(User::factory()->admin()->create())->test(RefreshFromIms::class)
        ->call('refresh')->assertDispatched('ims-refreshed');

    $this->travel(61)->seconds();
    $this->actingAs(User::query()->oldest('id')->first());
    Livewire::test(RefreshFromIms::class)->call('refresh')->assertDispatched('ims-refreshed');
});

it('reports a synced list with an office list that could not be refreshed', function (bool $hasEarlierList, string $outage) {
    fakeImsApi();
    $areas = fakeSwitchableAreasApi();

    if ($hasEarlierList) {
        Livewire::test(RefreshFromIms::class)->call('refresh');
    }

    $areas->down = $outage;
    $component = Livewire::test(RefreshFromIms::class)->call('refresh')->assertDispatched('ims-refreshed');

    expect(shownToast($component)['variant'])->toBe('warning')
        ->and(shownToast($component)['text'])->toStartWith('Synced from IMS:')
        ->toEndWith('The office list could not be refreshed.')
        ->not->toContain('registration');
    expectNoSecrets($component);
})->with(['with an earlier list' => true, 'with none' => false])->with('area outages');

it('reports a failed sync without claiming the office list failed too', function () {
    fakeImsApi()->down = true;
    fakeAreaHierarchy();

    $component = Livewire::test(RefreshFromIms::class)->call('refresh')->assertNotDispatched('ims-refreshed');

    expect(shownToast($component))->toBe(['text' => 'The IMS sync failed.', 'variant' => 'danger'])
        ->and(app(ImsDeviceSync::class)->lastSyncedAt())->toBeNull();
    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://areas.test/'));
    expectNoSecrets($component);
});

it('reports every part that failed', function () {
    $api = fakeImsApi();
    $api->down = true;
    $api->requestsDown = true;
    fakeSwitchableAreasApi()->down = 'unreachable';
    RegistrationRequests::factory()->submitted()->create(['ims_request_id' => 77]);

    $component = Livewire::test(RefreshFromIms::class)->call('refresh');

    expect(shownToast($component)['text'])->toBe('The IMS sync failed. Some registration requests could not be checked. The office list could not be refreshed.');
    expectNoSecrets($component);
});

it('warns when only the registration check failed', function () {
    fakeImsApi()->requestsDown = true;
    fakeAreaHierarchy();
    RegistrationRequests::factory()->submitted()->create(['ims_request_id' => 77]);

    $component = Livewire::test(RefreshFromIms::class)->call('refresh')->assertDispatched('ims-refreshed');

    expect(shownToast($component)['variant'])->toBe('warning')
        ->and(shownToast($component)['text'])->toEndWith('Some registration requests could not be checked.')
        ->not->toContain('office list');
    expectNoSecrets($component);
});

it('offers the refresh on both list pages', function (string $route) {
    fakeImsApi();
    fakeAreaHierarchy();

    $this->get(route($route))->assertOk()->assertSeeLivewire(RefreshFromIms::class)->assertSee('Refresh from IMS');
})->with(['devices.index', 'ims-item-mappings.index']);

it('reloads both list pages when a refresh finishes', function (string $page) {
    fakeImsApi();
    fakeAreaHierarchy();

    Livewire::test($page)->dispatch('ims-refreshed')->assertOk();
})->with([DevicesIndex::class, MappingsIndex::class]);

it('shows the synced equipment on the list after a refresh', function () {
    fakeImsApi();
    fakeAreaHierarchy();
    $page = Livewire::test(DevicesIndex::class)->assertDontSee('PAR-2026-0001');

    app(ImsDeviceSync::class)->run();

    $page->dispatch('ims-refreshed')->assertSee('PAR-2026-0001');
});
