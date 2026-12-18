<?php

use App\Services\ImsClient;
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
