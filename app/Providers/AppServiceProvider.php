<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AdministrativeAreas\AdministrativeAreaService;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per request / queue job, so its in-memory area list
        // never outlives the request (scoped instances are flushed per job).
        $this->app->scoped(AdministrativeAreaService::class);

        $this->registerTelescope();
    }

    /**
     * Register Telescope only when telescope.enabled is true (TELESCOPE_ENABLED,
     * never in production). It isn't auto-discovered, so it loads only from here.
     */
    protected function registerTelescope(): void
    {
        if (config('telescope.enabled')
            && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // The setup screens: equipment types, IMS item mapping and checklists (plus Sync now).
        Gate::define('manage-maintenance-setup', fn (User $user): bool => $user->is_admin);

        Gate::define('manage-users', fn (User $user): bool => $user->is_admin && $user->isActive());

        // Per API token. Runs after auth:sanctum, so there is always a user with a token here.
        RateLimiter::for('registration-send', fn (Request $request): Limit => Limit::perMinute(10)
            ->by((string) $request->user()?->currentAccessToken()->getKey()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
