<?php

namespace App\Jobs;

use App\Services\RegistrationOutbox;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\RequestException;
use Throwable;

/**
 * Sends one unregistered device's registration request to IMS. Retries after 1, 5 and 15 minutes on connection
 * errors, rate limits and server errors; a 422 or 409 is recorded on the request and not retried.
 */
class SubmitRegistrationRequest implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** Release the unique lock if the job dies, so the next scheduled run can queue it again. */
    public int $uniqueFor = 900;

    public function __construct(public int $deviceId) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function uniqueId(): string
    {
        return (string) $this->deviceId;
    }

    public function handle(RegistrationOutbox $outbox): void
    {
        $outbox->submit($this->deviceId);
    }

    /** Every try is used up: note it on the request. The device stays Pending. */
    public function failed(Throwable $exception): void
    {
        app(RegistrationOutbox::class)->recordGaveUp(
            $this->deviceId,
            $exception instanceof RequestException ? $exception->response->status() : null,
        );
    }
}
