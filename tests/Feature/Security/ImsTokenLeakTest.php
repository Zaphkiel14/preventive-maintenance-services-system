<?php

use App\Services\ImsClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token']);
    Http::preventStrayRequests();
});

it('never sends the IMS token to a next-page link on another host', function () {
    Http::fake([
        'https://ims.test/api/v1/ict-items*' => Http::response(['data' => [['id' => 1]], 'next_page_url' => 'https://attacker.example/steal']),
        'https://attacker.example/*' => Http::response(['data' => [], 'next_page_url' => null]),
    ]);

    try {
        app(ImsClient::class)->ictItems();
    } catch (RuntimeException) {
        // Refusing the foreign link outright is also acceptable.
    }

    Http::assertNotSent(fn (Request $request) => str_starts_with($request->url(), 'https://attacker.example'));
});
