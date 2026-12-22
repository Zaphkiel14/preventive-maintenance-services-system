<?php

use App\Models\Devices;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\Hash;

it('creates an admin from the configured account', function () {
    config(['admin.name' => 'Boss', 'admin.email' => 'boss@example.com', 'admin.password' => 'Configured!Passw0rd']);

    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->sole();
    expect($admin->name)->toBe('Boss')
        ->and($admin->email)->toBe('boss@example.com')
        ->and($admin->is_admin)->toBeTrue()
        ->and(Hash::check('Configured!Passw0rd', $admin->password))->toBeTrue();
});

it('falls back to a dev account outside production when nothing is configured', function () {
    config(['admin.name' => '', 'admin.email' => '', 'admin.password' => '']);

    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->sole();
    expect($admin->email)->toBe('pmss.admin@example.com')
        ->and($admin->is_admin)->toBeTrue()
        ->and(Hash::check('password', $admin->password))->toBeTrue();
});

it('refuses to seed an admin in production without credentials from the environment', function (?string $email, ?string $password) {
    config(['admin.email' => $email, 'admin.password' => $password]);
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(DatabaseSeeder::class)->run())->toThrow(RuntimeException::class, 'ADMIN_EMAIL');
    expect(User::query()->count())->toBe(0);
})->with([
    'no email' => [null, 'Some-Long-Prod-Secret-1'],
    'no password' => ['ops@example.com', null],
    'blank password' => ['ops@example.com', ''],
]);

it('seeds the demo data with the configured admin and no extra user', function () {
    config(['admin.email' => 'boss@example.com', 'admin.password' => 'Configured!Passw0rd']);

    $this->seed(DemoDataSeeder::class);

    expect(User::query()->sole()->email)->toBe('boss@example.com')
        ->and(Devices::query()->exists())->toBeTrue();
});
