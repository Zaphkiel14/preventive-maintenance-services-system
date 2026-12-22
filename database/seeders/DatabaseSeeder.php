<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Seeded admin password outside production when ADMIN_PASSWORD is blank. */
    private const DEV_ADMIN_PASSWORD = 'password';

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->admin()->create($this->adminAccount());
    }

    /**
     * The seeded admin's details from config/admin.php (ADMIN_* env). In
     * production a missing email or password stops the seed, so a deploy can
     * never create an admin with a known password.
     *
     * @return array{name: string, email: string, password: string}
     */
    protected function adminAccount(): array
    {
        $name = config('admin.name');
        $email = config('admin.email');
        $password = config('admin.password');

        if (app()->isProduction() && (blank($email) || blank($password))) {
            throw new RuntimeException(
                'Set ADMIN_EMAIL and ADMIN_PASSWORD in the environment before seeding in production.'
            );
        }

        return [
            'name' => filled($name) ? (string) $name : 'PMSS Admin',
            'email' => filled($email) ? (string) $email : 'pmss.admin@example.com',
            // Dev-only fallback; production always uses ADMIN_PASSWORD.
            'password' => Hash::make(filled($password) ? (string) $password : self::DEV_ADMIN_PASSWORD),
        ];
    }
}
