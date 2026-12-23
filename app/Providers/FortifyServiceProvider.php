<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\User;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;

class FortifyServiceProvider extends ServiceProvider
{
    /** The least time a failed sign in takes, as in SessionGuard. */
    private const LOGIN_TIMEBOX_MICROSECONDS = 200_000;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureAuthentication();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configurePasswordConfirmation();
    }

    /**
     * Re-run these on every Livewire request from a page that used them, so an open page can't keep firing actions
     * after the password confirmation lapses, the account is deactivated or the password changes elsewhere.
     */
    private function configurePasswordConfirmation(): void
    {
        Livewire::addPersistentMiddleware([
            RequirePassword::class,
            EnsureUserIsActive::class,
            AuthenticateSession::class,
        ]);
    }

    /**
     * Only active accounts may sign in. A wrong password gets the usual message whatever the account; that it is
     * deactivated is said only to someone who knows the password. An unknown email still pays for one hash, and
     * failures are padded, so neither can be told apart by time.
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(fn (Request $request): ?User => (new Timebox)->call(function (Timebox $timebox) use ($request): ?User {
            $password = (string) $request->input('password');
            $user = User::query()->where(Fortify::username(), (string) $request->input(Fortify::username()))->first();

            if ($user === null) {
                Hash::make($password);

                return null;
            }

            if (! Hash::check($password, $user->password)) {
                return null;
            }

            if (! $user->isActive()) {
                throw ValidationException::withMessages([
                    Fortify::username() => __('Your account has been deactivated. Contact an administrator.'),
                ]);
            }

            // As SessionGuard::attempt() would have.
            Auth::guard('web')->getProvider()->rehashPasswordIfRequired($user, ['password' => $password]);
            $timebox->returnEarly();

            return $user;
        }, self::LOGIN_TIMEBOX_MICROSECONDS));
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('livewire.auth.login'));
        Fortify::confirmPasswordView(fn () => view('livewire.auth.confirm-password'));
        Fortify::resetPasswordView(fn () => view('livewire.auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('livewire.auth.forgot-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

    }
}
