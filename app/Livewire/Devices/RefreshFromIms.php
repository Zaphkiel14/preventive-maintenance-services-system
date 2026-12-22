<?php

namespace App\Livewire\Devices;

use App\Services\AdministrativeAreas\AdministrativeAreaService;
use App\Services\ImsDeviceSync;
use App\Services\ImsSyncAlreadyRunning;
use App\Services\RegistrationOutbox;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Throwable;

/**
 * The "Refresh from IMS" button: a full sync, a check on the sent registration requests and a reload of the office
 * list. A successful sync restarts the hourly timer and dispatches `ims-refreshed`.
 */
class RefreshFromIms extends Component
{
    /** Refreshes allowed per user per minute: IMS allows 60 requests a minute for the whole token. */
    private const MAX_PER_MINUTE = 3;

    #[Computed]
    public function lastSyncedAt(): ?CarbonImmutable
    {
        return app(ImsDeviceSync::class)->lastSyncedAt();
    }

    #[Computed]
    public function nextSyncAt(): ?CarbonImmutable
    {
        return app(ImsDeviceSync::class)->nextSyncAt();
    }

    /**
     * Pull everything from IMS now. Each part runs even if an earlier one failed, and nothing is thrown to the user.
     * Error details are reported, never shown: they can hold the IMS address.
     */
    public function refresh(ImsDeviceSync $sync, RegistrationOutbox $outbox, AdministrativeAreaService $areas): void
    {
        Gate::authorize('manage-maintenance-setup');

        $key = 'refresh-from-ims:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_MINUTE)) {
            Flux::toast(variant: 'warning', text: __('Too many refreshes. Try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        RateLimiter::hit($key);

        // A full sync of a large list can outlast the default request limit.
        set_time_limit(300);

        $result = null;
        $syncError = __('The IMS sync failed.');
        $problems = [];

        try {
            $result = $sync->run(full: true);
        } catch (ImsSyncAlreadyRunning $exception) {
            $syncError = $exception->getMessage();
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            if ($outbox->pollSubmitted()['errors'] > 0) {
                $problems[] = __('Some registration requests could not be checked.');
            }
        } catch (Throwable $exception) {
            report($exception);
            $problems[] = __('Some registration requests could not be checked.');
        }

        try {
            $areas->refresh();

            if ($areas->isStale()) {
                $problems[] = __('The office list could not be refreshed.');
            }
        } catch (Throwable $exception) {
            report($exception);
            $problems[] = __('The office list could not be refreshed.');
        }

        if ($result === null) {
            Flux::toast(variant: 'danger', text: implode(' ', [$syncError, ...$problems]));

            return;
        }

        unset($this->lastSyncedAt, $this->nextSyncAt);
        $this->dispatch('ims-refreshed');

        $summary = __('Synced from IMS: :created new, :updated updated, :retired no longer listed.', [
            'created' => $result['created'],
            'updated' => $result['updated'] + $result['linked'],
            'retired' => $result['retired'],
        ]);

        Flux::toast(variant: $problems === [] ? 'success' : 'warning', text: implode(' ', [$summary, ...$problems]));
    }

    public function render(): View
    {
        return view('livewire.devices.refresh-from-ims');
    }
}
