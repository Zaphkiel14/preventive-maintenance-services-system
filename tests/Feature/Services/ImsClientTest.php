<?php

use App\Services\ImsClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token']);
    Http::preventStrayRequests();
});

it('follows every page of a paginated IMS list with the bearer token', function () {
    Http::fake([
        'https://ims.test/api/v1/ict-items*' => Http::sequence()
            ->push(['data' => [['id' => 1]], 'next_page_url' => 'https://ims.test/api/v1/ict-items?page=2'])
            ->push(['data' => [['id' => 2]], 'next_page_url' => null]),
    ]);

    $items = app(ImsClient::class)->ictItems();

    expect(array_column($items, 'id'))->toBe([1, 2]);
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://ims.test/api/v1/ict-items?page=2');
    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer pmss-token'));
});

it('treats a repeated registration request as success and returns the existing request', function () {
    Http::fake([
        'https://ims.test/api/v1/property-registration-requests' => Http::response(['data' => ['id' => 77, 'status' => 'pending']], 200),
    ]);

    $data = app(ImsClient::class)->submitRegistration(['external_ref' => 'pmss-device-5', 'equipment_type_code' => 'printer']);

    expect($data)->toBe(['id' => 77, 'status' => 'pending']);
});

it('throws when IMS rejects a registration request', function () {
    Http::fake([
        'https://ims.test/api/v1/property-registration-requests' => Http::response(['message' => 'Invalid'], 422),
    ]);

    app(ImsClient::class)->submitRegistration(['external_ref' => 'pmss-device-5', 'equipment_type_code' => 'printer']);
})->throws(RequestException::class);

it('refuses to call IMS without a token', function () {
    config(['services.ims.token' => null]);

    app(ImsClient::class)->ictItems();
})->throws(RuntimeException::class, 'not configured');

/**
 * The query strings of the requests sent, decoded, in order.
 *
 * @return list<array<array-key, mixed>>
 */
function sentQueries(): array
{
    return Http::recorded()->map(function (array $pair): array {
        parse_str((string) parse_url($pair[0]->url(), PHP_URL_QUERY), $query);

        return $query;
    })->all();
}

/** Fake a two-page property list whose first page links to $nextLink. */
function fakeTwoPropertyPages(string $nextLink): void
{
    Http::fake([
        'https://ims.test/api/v1/ict-properties*' => Http::sequence()
            ->push(['data' => [['id' => 1]], 'next_page_url' => $nextLink])
            ->push(['data' => [['id' => 2]], 'next_page_url' => null]),
    ]);
}

it('sends the page size and the changed-since filter with page 2, without repeating them', function (string $nextLink) {
    fakeTwoPropertyPages($nextLink);
    $since = CarbonImmutable::parse('2026-12-18T08:00:00+08:00');

    $rows = app(ImsClient::class)->ictProperties($since);

    $filters = ['updated_since' => $since->toIso8601String(), 'per_page' => '200'];
    expect(array_column($rows, 'id'))->toBe([1, 2])
        ->and(sentQueries())->toEqual([$filters, ['page' => '2', ...$filters]]);

    // A key sent twice would collapse when parsed, so count it in the address itself.
    $secondUrl = Http::recorded()[1][0]->url();
    expect(substr_count($secondUrl, 'per_page='))->toBe(1)
        ->and(substr_count($secondUrl, 'updated_since='))->toBe(1);
})->with([
    'a link with only the page number' => ['https://ims.test/api/v1/ict-properties?page=2'],
    'a link that already has the filters' => ['https://ims.test/api/v1/ict-properties?page=2&per_page=200&updated_since=2026-12-18T08%3A00%3A00%2B08%3A00'],
    'a relative link' => ['/api/v1/ict-properties?page=2'],
]);

it('keeps the cursor of a cursor link', function () {
    fakeTwoPropertyPages('https://ims.test/api/v1/ict-properties?cursor=eyJpZCI6MX0%3D');

    app(ImsClient::class)->ictProperties();

    expect(sentQueries()[1])->toEqual(['cursor' => 'eyJpZCI6MX0=', 'per_page' => '200']);
});

it('does not send the token to a next page on another host, port or scheme', function (string $nextLink) {
    fakeTwoPropertyPages($nextLink);

    expect(fn () => app(ImsClient::class)->ictProperties())->toThrow(RuntimeException::class, 'another host');

    Http::assertSentCount(1);
})->with([
    'another host' => ['https://elsewhere.test/api/v1/ict-properties?page=2'],
    'another port' => ['https://ims.test:8443/api/v1/ict-properties?page=2'],
    'plain http' => ['http://ims.test/api/v1/ict-properties?page=2'],
]);
