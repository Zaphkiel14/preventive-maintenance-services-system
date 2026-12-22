<?php

namespace App\Services;

use App\Enums\DeviceSource;
use App\Enums\RegistrationStatus;
use App\Jobs\SubmitRegistrationRequest;
use App\Models\Devices;
use App\Models\MaintenanceLogs;
use App\Models\RegistrationRequests;
use Carbon\CarbonImmutable;
use Illuminate\Bus\UniqueLock;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Sends registration requests for unregistered devices to IMS and follows them until IMS links or rejects them.
 * Errors are stored as a status code and IMS's message only: never the token or the payload.
 */
class RegistrationOutbox
{
    /** When pending requests were last queued for sending (Unix time). */
    private const LAST_SENT_CACHE_KEY = 'registrations.last-sent-at';

    private const SEND_EVERY_MINUTES = 15;

    public function __construct(private readonly ImsClient $ims) {}

    /**
     * Queue the submit job for every pending unregistered device that has a resolved type and nothing in flight:
     * no request yet, or an unsent one. A failed or rejected request waits for a person (see resubmit()).
     * Restarts the 15-minute wait before the next scheduled send.
     *
     * @return int The jobs added to the queue. A device whose job is already waiting to retry is not counted.
     */
    public function dispatchPending(): int
    {
        if (! $this->ims->isConfigured()) {
            return 0;
        }

        $startedAt = CarbonImmutable::now();
        $count = 0;

        Devices::query()
            ->with(['equipmentType', 'itemTypeMapping.equipmentType', 'latestRegistrationRequest'])
            ->where('source', DeviceSource::Unregistered)
            ->where('registration_status', RegistrationStatus::Pending)
            ->each(function (Devices $device) use (&$count): void {
                $latest = $device->latestRegistrationRequest;
                $unsent = $latest === null || $latest->status === RegistrationStatus::Pending;

                if ($unsent && $device->resolvedEquipmentType() !== null && $this->queueSubmit($device->id)) {
                    $count++;
                }
            });

        Cache::forever(self::LAST_SENT_CACHE_KEY, $startedAt->getTimestamp());

        return $count;
    }

    public function lastSentAt(): ?CarbonImmutable
    {
        $timestamp = Cache::get(self::LAST_SENT_CACHE_KEY);

        return is_numeric($timestamp) ? CarbonImmutable::createFromTimestamp((int) $timestamp, config('app.timezone')) : null;
    }

    public function nextSendAt(): ?CarbonImmutable
    {
        return $this->lastSentAt()?->addMinutes(self::SEND_EVERY_MINUTES);
    }

    /** Compared by the minute, like the device sync. */
    public function isSendDue(): bool
    {
        $next = $this->nextSendAt();

        return $next === null || CarbonImmutable::now()->startOfMinute()->greaterThanOrEqualTo($next->startOfMinute());
    }

    /**
     * Queue one submit job unless one for this device is already waiting. dispatch() would drop that duplicate
     * without saying so, so the unique lock is taken here to know whether a job was added.
     */
    private function queueSubmit(int $deviceId): bool
    {
        $job = new SubmitRegistrationRequest($deviceId);
        $lock = new UniqueLock(Cache::store());

        if (! $lock->acquire($job)) {
            return false;
        }

        try {
            Bus::dispatch($job);
        } catch (Throwable $exception) {
            $lock->release($job);

            throw $exception;
        }

        return true;
    }

    /**
     * Send one device's registration request to IMS (creating the request row on first use). Retries reuse the same
     * external_ref, so IMS never creates a second request.
     *
     * @throws RequestException|ConnectionException|RuntimeException When the attempt should be retried.
     */
    public function submit(int $deviceId): void
    {
        $device = Devices::query()->find($deviceId);

        if ($device === null || $device->source !== DeviceSource::Unregistered || $device->registration_status !== RegistrationStatus::Pending) {
            return;
        }

        $type = $device->resolvedEquipmentType();

        if ($type === null) {
            return;
        }

        $request = $this->openRequest($device);
        $payload = $this->payload($device, $request, $type->code);

        $request->update(['payload' => $payload, 'attempts' => $request->attempts + 1]);

        try {
            /** @var array{external_ref: string, equipment_type_code: string, description: string} $payload */
            $response = $this->ims->submitRegistration($payload);
        } catch (RequestException $exception) {
            $status = $exception->response->status();
            $request->update(['last_error' => $this->describe($exception)]);

            if ($this->isPermanent($status)) {
                $request->update(['status' => RegistrationStatus::Failed, 'resolved_at' => now()]);

                return;
            }

            throw $exception;
        } catch (ConnectionException|RuntimeException $exception) {
            $request->update(['last_error' => __('IMS could not be reached or is not configured.')]);

            throw $exception;
        }

        $imsId = $response['id'] ?? null;

        if (! is_numeric($imsId)) {
            $request->update(['last_error' => __('IMS accepted the request but sent no request id.')]);

            throw new RuntimeException('IMS response had no request id.');
        }

        DB::transaction(function () use ($request, $device, $imsId): void {
            $request->update([
                'status' => RegistrationStatus::Submitted,
                'ims_request_id' => (int) $imsId,
                'submitted_at' => now(),
                'last_error' => null,
            ]);
            $device->update(['registration_status' => RegistrationStatus::Submitted]);
        });
    }

    /** Called when every retry is used up: keep the failure on the request without losing the device's Pending state. */
    public function recordGaveUp(int $deviceId, ?int $statusCode): void
    {
        RegistrationRequests::query()
            ->where('device_id', $deviceId)
            ->where('status', RegistrationStatus::Pending)
            ->update(['last_error' => $statusCode === null ? __('IMS could not be reached. It will not be retried until resubmitted.') : __('IMS kept failing (HTTP :status). It will not be retried until resubmitted.', ['status' => $statusCode])]);
    }

    /**
     * Poll every submitted request and apply what IMS says.
     *
     * @return array{linked: int, rejected: int, pending: int, errors: int}
     */
    public function pollSubmitted(): array
    {
        $result = ['linked' => 0, 'rejected' => 0, 'pending' => 0, 'errors' => 0];

        if (! $this->ims->isConfigured()) {
            return $result;
        }

        $requests = RegistrationRequests::query()
            ->where('status', RegistrationStatus::Submitted)
            ->whereNotNull('ims_request_id')
            ->with('device')
            ->orderBy('updated_at') // longest unchecked first, so the rate limit never starves the newer ones
            ->orderBy('id')
            ->get();

        foreach ($requests as $request) {
            try {
                $state = $this->ims->registrationStatus((int) $request->ims_request_id);
            } catch (RequestException $exception) {
                $result['errors']++;
                $error = ['last_error' => $this->describe($exception)];

                if ($exception->response->status() === 429) {
                    // Not really checked, so updated_at stays and it keeps its place in the queue.
                    RegistrationRequests::withoutTimestamps(fn () => $request->update($error));

                    break; // 60 requests a minute per token: the next run continues.
                }

                // Touched even when the error text is unchanged, so a failing request cannot stay at the front.
                $request->fill($error)->touch();

                continue;
            } catch (ConnectionException|RuntimeException) {
                $result['errors']++;

                break;
            }

            $request->touch();
            $outcome = $this->apply($request, $state);
            $result[$outcome]++;
        }

        return $result;
    }

    /**
     * Ask for a registration request to be sent again, after IMS rejected it or refused it as invalid. Creates a new
     * request (so IMS gets a new external_ref) and puts the device back to Pending.
     */
    public function resubmit(Devices $device): RegistrationRequests
    {
        return DB::transaction(function () use ($device): RegistrationRequests {
            $request = RegistrationRequests::query()->create([
                'device_id' => $device->id,
                'external_ref' => $this->nextExternalRef($device),
                'payload' => [],
                'status' => RegistrationStatus::Pending,
            ]);

            $device->update(['registration_status' => RegistrationStatus::Pending]);

            return $request;
        });
    }

    /** Whether the device's registration can be sent again by a person. */
    public function canResubmit(Devices $device): bool
    {
        if ($device->source !== DeviceSource::Unregistered) {
            return false;
        }

        if ($device->registration_status === RegistrationStatus::Rejected) {
            return true;
        }

        return $device->registration_status === RegistrationStatus::Pending
            && $device->latestRegistrationRequest()->first()?->status === RegistrationStatus::Failed;
    }

    /**
     * @param  array<string, mixed>  $state  IMS's answer for the request.
     * @return 'linked'|'rejected'|'pending'
     */
    private function apply(RegistrationRequests $request, array $state): string
    {
        $lineId = $state['property_document_line_id'] ?? null;

        if (is_numeric($lineId)) {
            $this->link($request, (int) $lineId, isset($state['property_number']) ? (string) $state['property_number'] : null);

            return 'linked';
        }

        if (($state['status'] ?? null) === 'rejected') {
            DB::transaction(function () use ($request, $state): void {
                $request->update([
                    'status' => RegistrationStatus::Rejected,
                    'reason' => isset($state['reason']) ? (string) $state['reason'] : null,
                    'resolved_at' => now(),
                    'last_error' => null,
                ]);
                $request->device->update(['registration_status' => RegistrationStatus::Rejected]);
            });

            return 'rejected';
        }

        // pending, or accepted with no line yet (an accepted request can also go back to pending): keep waiting.
        $request->update(['last_error' => null]);

        return 'pending';
    }

    /**
     * Link the original device to the IMS line, keeping its history. If the hourly sync already made a separate device
     * for that line, its logs move to the original and it is soft-deleted (with its unique keys cleared first).
     */
    private function link(RegistrationRequests $request, int $lineId, ?string $propertyNumber): void
    {
        DB::transaction(function () use ($request, $lineId, $propertyNumber): void {
            $device = Devices::query()->lockForUpdate()->findOrFail($request->device_id);
            $attributes = [];

            $duplicate = Devices::withTrashed()->where('ims_property_line_id', $lineId)->whereKeyNot($device->id)->first();

            if ($duplicate !== null) {
                MaintenanceLogs::query()->where('device_id', $duplicate->id)->update(['device_id' => $device->id]);

                $attributes = $duplicate->only([
                    'ims_inventory_item_id', 'ims_document_id', 'ims_document_number', 'ims_document_type',
                    'ims_document_status', 'ims_updated_at', 'last_synced_at',
                ]) + ['source' => DeviceSource::Ims];

                // Keep the earlier cycle, with its dates, so the moved history still drives the schedule.
                $cycle = $duplicate->maintenance_cycle_started_on;

                if ($cycle !== null && ($device->maintenance_cycle_started_on === null || $cycle->lessThan($device->maintenance_cycle_started_on))) {
                    $attributes['maintenance_cycle_started_on'] = $cycle;
                    $attributes['next_maintenance_due_on'] = $duplicate->next_maintenance_due_on;
                }

                $duplicate->update(['ims_property_line_id' => null, 'property_number' => null]);
                $duplicate->delete();
            }

            if (filled($propertyNumber)) {
                // IMS is the source of truth for property numbers, as in the sync.
                Devices::withTrashed()->where('property_number', $propertyNumber)->whereKeyNot($device->id)->update(['property_number' => null]);
                $attributes['property_number'] = $propertyNumber;
            }

            $device->update($attributes + [
                'ims_property_line_id' => $lineId,
                'registration_status' => RegistrationStatus::Linked,
            ]);

            $request->update(['status' => RegistrationStatus::Linked, 'resolved_at' => now(), 'last_error' => null]);
        });
    }

    /** The unsent request to use for this attempt, or a new one. */
    private function openRequest(Devices $device): RegistrationRequests
    {
        return RegistrationRequests::query()
            ->where('device_id', $device->id)
            ->where('status', RegistrationStatus::Pending)
            ->latest('id')
            ->first()
            ?? RegistrationRequests::query()->create([
                'device_id' => $device->id,
                'external_ref' => $this->nextExternalRef($device),
                'payload' => [],
                'status' => RegistrationStatus::Pending,
            ]);
    }

    /** pmss-device-{id}-{n}, where n is this device's submission number. */
    private function nextExternalRef(Devices $device): string
    {
        $number = RegistrationRequests::query()->where('device_id', $device->id)->count() + 1;

        return "pmss-device-{$device->id}-{$number}";
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Devices $device, RegistrationRequests $request, string $typeCode): array
    {
        $location = collect([$device->location, $device->location_detail])->filter(fn (?string $part): bool => filled($part))->implode(', ');

        return array_filter([
            'external_ref' => $request->external_ref,
            'equipment_type_code' => $typeCode,
            'description' => $device->description,
            'brand' => $device->brand,
            'model' => $device->model,
            'serial_number' => $device->serial_number,
            'property_number_claimed' => $device->property_number,
            'location_text' => mb_substr($location, 0, 255), // IMS's limit; ours is 255 for each part
            'custodian_name' => $device->custodian_name,
        ], fn (mixed $value): bool => filled($value));
    }

    /** 409 and 422 (and other client errors that retrying cannot fix) are final; rate limits, auth and server errors are not. */
    private function isPermanent(int $status): bool
    {
        return in_array($status, [409, 422], true) || ($status >= 400 && $status < 500 && ! in_array($status, [401, 403, 408, 429], true));
    }

    /** The HTTP status and IMS's message only. */
    private function describe(RequestException $exception): string
    {
        $message = $exception->response->json('message');

        return __('HTTP :status', ['status' => $exception->response->status()]).(is_string($message) ? ': '.mb_substr($message, 0, 300) : '');
    }
}
