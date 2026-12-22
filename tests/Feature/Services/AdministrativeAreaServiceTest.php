<?php

use App\Services\AdministrativeAreas\AdministrativeAreaService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Reads the area list as a fresh request would: the service is bound scoped and memoises per request. */
function areaNamesInNewRequest(): array
{
    app()->forgetScopedInstances();

    return app(AdministrativeAreaService::class)->all()->pluck('name')->all();
}

test('areas are grouped under their top-level parent with descendants indented', function () {
    fakeAreaHierarchy();

    $groups = app(AdministrativeAreaService::class)->groupedOptions();

    expect($groups->pluck('label')->all())->toBe(['Allied Office (ALLIED)', 'Finance Office (FO)', 'Other'])
        ->and($groups[0]['options']->all())->toBe([3 => 'Allied Office (ALLIED)', 65 => '— Admitting Unit (AU)'])
        ->and($groups[1]['options']->all())->toBe([
            6 => 'Finance Office (FO)',
            48 => '— Accounting Section (AS)',
            70 => '— — Billing Unit',
        ])
        ->and($groups[2]['options']->all())->toBe([99 => 'Lost Unit']);
});

test('areas that share a name are told apart by their parent', function () {
    config(['services.administrative_areas.url' => 'https://dupes.test/api/administrative-areas']);
    Http::fake([
        'dupes.test/*' => Http::response(['data' => [
            ['id' => 1, 'name' => 'Medical Service Division', 'abbreviation' => 'MSD', 'parent_id' => null],
            ['id' => 2, 'name' => 'Nursing Service Division', 'abbreviation' => 'NSD', 'parent_id' => null],
            ['id' => 26, 'name' => 'Emergency Unit', 'abbreviation' => 'EU', 'parent_id' => 1],
            ['id' => 82, 'name' => 'Emergency Unit', 'abbreviation' => 'EU', 'parent_id' => 2],
        ]]),
    ]);

    $options = app(AdministrativeAreaService::class)->groupedOptions()
        ->reduce(fn (array $carry, array $group) => $carry + $group['options']->all(), []);

    expect($options[26])->toBe('— Emergency Unit (EU) · Medical Service Division')
        ->and($options[82])->toBe('— Emergency Unit (EU) · Nursing Service Division');
});

test('the area list is cached for six hours across requests, in a store that serialises', function () {
    config(['cache.stores.array.serialize' => true, 'cache.serializable_classes' => false]);
    Cache::purge('array');
    $api = fakeSwitchableAreasApi();

    areaNamesInNewRequest();
    $this->travel(5)->hours();

    expect(areaNamesInNewRequest())->toBe(['Records Office']);
    Http::assertSentCount(1);

    $this->travel(61)->minutes();
    areaNamesInNewRequest();
    Http::assertSentCount(2);
});

test('the area list is fetched once within a request even when the cache is cleared', function () {
    fakeAreaHierarchy();

    app(AdministrativeAreaService::class)->all();
    Cache::flush();
    app(AdministrativeAreaService::class)->all();

    Http::assertSentCount(1);
});

test('the last good area list is served when the cache has expired and the API is down', function (string $outage) {
    $api = fakeSwitchableAreasApi();
    areaNamesInNewRequest();
    $this->travel(7)->hours();
    $api->down = $outage;

    expect(areaNamesInNewRequest())->toBe(['Records Office']);
    Http::assertSentCount(2);
})->with('area outages');

test('a failed call is not repeated by later requests for a minute', function (string $outage) {
    $api = fakeSwitchableAreasApi();
    areaNamesInNewRequest();
    $this->travel(7)->hours();
    $api->down = $outage;
    areaNamesInNewRequest();

    $this->travel(30)->seconds();
    expect(areaNamesInNewRequest())->toBe(['Records Office']);
    Http::assertSentCount(2);

    $api->down = null;
    $api->office = 'Renamed Office';
    $this->travel(31)->seconds();

    expect(areaNamesInNewRequest())->toBe(['Renamed Office']);
    Http::assertSentCount(3);
})->with('area outages');

test('with no last good list an outage throws, and the API is not called again while it lasts', function (string $outage) {
    $api = fakeSwitchableAreasApi();
    $api->down = $outage;
    $service = app(AdministrativeAreaService::class);

    expect(fn () => $service->all())->toThrow(Exception::class)
        ->and(fn () => $service->all())->toThrow(Exception::class)
        ->and(fn () => areaNamesInNewRequest())->toThrow(Exception::class);
    Http::assertSentCount(1);
})->with('area outages');

test('refresh calls the API again during the outage pause and replaces the cached list', function () {
    $api = fakeSwitchableAreasApi();
    $api->down = 'server error';
    expect(fn () => areaNamesInNewRequest())->toThrow(Exception::class);
    $api->down = null;

    $refreshed = app(AdministrativeAreaService::class)->refresh();

    expect($refreshed->pluck('name')->all())->toBe(['Records Office'])
        ->and(areaNamesInNewRequest())->toBe(['Records Office']);
    Http::assertSentCount(2);
});
