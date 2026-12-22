<?php

use App\Enums\ApiAbility;
use App\Jobs\SubmitRegistrationRequest;
use App\Models\User;
use App\Services\RegistrationOutbox;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function () {
    config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token', 'app.debug' => true]);
    Queue::fake();
    deviceWaitingToBeSent();
});

/** Runs the issue command and returns the token it printed. */
function issueToken(string $name = 'ims', string $abilities = 'registration-requests:send'): string
{
    expect(Artisan::call('pmss:issue-api-token', ['name' => $name, '--abilities' => [$abilities]]))->toBe(0);
    expect(preg_match_all('/^\s*(\d+\|\S+)\s*$/m', Artisan::output(), $matches))->toBe(1);

    return $matches[1][0];
}

/** One request from outside: the guards are forgotten so an earlier request's user cannot carry over. */
function sendWith(?string $token, array $server = []): TestResponse
{
    app('auth')->forgetGuards();
    test()->flushHeaders();

    if ($token !== null) {
        test()->withToken($token);
    }

    // A plain POST with no Accept header: errors must be JSON anyway.
    return test()->withServerVariables($server)->post('/api/v1/registration-requests/send');
}

/** A refusal is the status text and nothing else, and it queued nothing. */
function expectRefused(TestResponse $response, int $status, string $message): void
{
    $response->assertStatus($status)->assertExactJson(['message' => $message]);
    Queue::assertNothingPushed();
}

it('accepts an issued token and answers with a count only', function () {
    $response = sendWith(issueToken())->assertStatus(202)->assertExactJson(['data' => ['queued' => 1]]);

    expect($response->getContent())->not->toContain('PRIVATE-DESCRIPTION')->not->toContain('pmss-token');
    Queue::assertPushed(SubmitRegistrationRequest::class, 1);
});

it('refuses a missing or wrong token', function (?string $token) {
    issueToken();

    expectRefused(sendWith($token), 401, 'Unauthorized');
})->with([
    'none' => null,
    'made up' => 'not-a-token',
    'right id, wrong secret' => '1|'.str_repeat('a', 48),
    'the token PMSS uses for IMS' => 'pmss-token',
]);

it('refuses a token once it is revoked', function () {
    $token = issueToken();
    sendWith($token)->assertStatus(202);

    $this->artisan('pmss:revoke-api-token', ['name' => 'IMS'])->assertSuccessful();
    Queue::fake();

    expectRefused(sendWith($token), 401, 'Unauthorized');
    expect(PersonalAccessToken::count())->toBe(0);
});

it('revokes only the named integration, and fails for an unknown name', function () {
    issueToken('ims');
    $other = issueToken('other');

    $this->artisan('pmss:revoke-api-token', ['name' => 'nobody'])->assertFailed();
    $this->artisan('pmss:revoke-api-token', ['name' => 'ims'])->assertSuccessful();

    sendWith($other)->assertStatus(202);
});

it('refuses a token without the ability', function (array $abilities) {
    $token = User::factory()->admin()->create()->createToken('other', $abilities)->plainTextToken;

    expectRefused(sendWith($token), 403, 'Forbidden');
})->with([
    'no abilities' => [[]],
    'another ability' => [['registration-requests:read']],
]);

it('refuses a signed-in admin who sends the browser session and no token', function () {
    $admin = User::factory()->admin()->create(['password' => Hash::make('secret-password')]);
    $login = $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'secret-password']);
    $this->assertAuthenticatedAs($admin);

    foreach ($login->headers->getCookies() as $cookie) {
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
    }

    // As a page script on our own site would send it.
    $response = $this->withCredentials()->withHeaders(['Origin' => config('app.url'), 'Referer' => config('app.url'), 'X-Requested-With' => 'XMLHttpRequest'])
        ->post('/api/v1/registration-requests/send');

    expectRefused($response, 401, 'Unauthorized');
});

it('refuses other methods', function (string $method) {
    $response = $this->withToken(issueToken())->call($method, '/api/v1/registration-requests/send');

    $response->assertStatus(405)->assertExactJson(['message' => 'Method Not Allowed']);
    Queue::assertNothingPushed();
})->with(['GET', 'PUT', 'DELETE']);

it('allows ten requests a minute for each token', function () {
    $token = issueToken('ims');

    foreach (range(1, 10) as $attempt) {
        sendWith($token)->assertStatus(202);
    }

    sendWith($token)->assertStatus(429)->assertExactJson(['message' => 'Too Many Requests'])->assertHeader('Retry-After');
    sendWith(issueToken('other'))->assertStatus(202);

    $this->travel(61)->seconds();
    sendWith($token)->assertStatus(202);
});

it('stops an address that keeps guessing, whatever forwarding header it claims', function () {
    $token = issueToken();
    $attacker = ['REMOTE_ADDR' => '203.0.113.9'];

    foreach (range(1, 10) as $attempt) {
        sendWith("1|guess{$attempt}", $attacker + ['HTTP_X_FORWARDED_FOR' => "198.51.100.{$attempt}"])->assertUnauthorized();
    }

    expectRefused(sendWith('1|guess', $attacker + ['HTTP_X_FORWARDED_FOR' => '198.51.100.99']), 429, 'Too Many Requests');
    sendWith($token, ['REMOTE_ADDR' => '192.0.2.1'])->assertStatus(202);

    $this->travel(61)->seconds();
    sendWith($token, $attacker)->assertStatus(202);
});

it('hides what went wrong on a server error, even with debugging on', function () {
    $token = issueToken();
    $this->mock(RegistrationOutbox::class)->shouldReceive('dispatchPending')
        ->andThrow(new RuntimeException('SECRET pmss-token at https://ims.test'));

    sendWith($token)->assertStatus(500)->assertExactJson(['message' => 'Internal Server Error']);
});

it('stores the token only as a hash', function () {
    [$id, $secret] = explode('|', issueToken());
    $stored = PersonalAccessToken::findOrFail($id);

    expect($stored->token)->toBe(hash('sha256', $secret))
        ->not->toBe($secret)
        ->and($stored->abilities)->toBe([ApiAbility::SendRegistrationRequests->value]);
});

it('refuses to issue a token without known abilities', function (array $abilities) {
    $this->artisan('pmss:issue-api-token', ['name' => 'ims', '--abilities' => $abilities])->assertFailed();

    expect(PersonalAccessToken::count())->toBe(0)
        ->and(User::where('email', User::serviceEmail('ims'))->exists())->toBeFalse();
})->with([
    'none' => [[]],
    'the wildcard' => [['*']],
    'an unknown one' => [['devices:delete']],
    'a known and an unknown one' => [['registration-requests:send,devices:delete']],
]);

it('gives the token to a service user that is not an admin and cannot sign in or set anything up', function () {
    issueToken();
    $user = User::where('email', User::serviceEmail('ims'))->sole();

    expect($user->is_admin)->toBeFalse()
        ->and(Gate::forUser($user)->allows('manage-maintenance-setup'))->toBeFalse();

    foreach (['password', 'ims', ''] as $guess) {
        expect(Hash::check($guess, $user->password))->toBeFalse();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => $guess]);
        $this->assertGuest();
    }

    $this->actingAs($user)->get(route('ims-item-mappings.index'))->assertForbidden();
    $this->actingAs($user)->get(route('checklist-templates.index'))->assertForbidden();
});

it('never turns an admin account into a service user', function () {
    User::factory()->admin()->create(['email' => User::serviceEmail('ims')]);

    $this->artisan('pmss:issue-api-token', ['name' => 'ims', '--abilities' => ['registration-requests:send']])->assertFailed();

    expect(PersonalAccessToken::count())->toBe(0);
});
