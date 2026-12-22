<?php

namespace App\Services;

use App\Enums\DeviceSource;
use App\Enums\ImsDocumentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Devices;
use App\Models\ImsItemTypeMappings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Pulls ICT units and catalogue items from the IMS into PMSS.
 *
 * @phpstan-import-type ImsProperty from ImsClient
 */
class ImsDeviceSync
{
    public function __construct(private readonly ImsClient $ims) {}

    /**
     * @param  bool  $full  Ignore the saved cursor, pull every unit, and retire the ones IMS no longer lists.
     * @return array{created: int, updated: int, linked: int, retired: int, mappings: int}
     */
    public function run(bool $full = false): array
    {
        $startedAt = CarbonImmutable::now()->startOfSecond();
        $result = ['created' => 0, 'updated' => 0, 'linked' => 0, 'retired' => 0, 'mappings' => $this->refreshMappingSnapshots()];

        // Oldest first, all in one transaction: a failure saves nothing, so the cursor never skips a failed row.
        $units = collect($this->ims->ictProperties($full ? null : $this->cursor()))
            ->sortBy(fn (array $unit): string => (string) ($unit['updated_at'] ?? ''))
            ->values();

        // An empty list is more likely an IMS setup problem than every unit being gone. A repeated id means a unit was
        // edited while we paged, which can push another unit off the list: leave both cases for the next full sync.
        $listIsComplete = $full && $units->isNotEmpty() && $units->unique('id')->count() === $units->count();

        DB::transaction(function () use ($units, $listIsComplete, $startedAt, &$result): void {
            foreach ($units as $unit) {
                $result[$this->upsert($unit)]++;
            }

            if ($listIsComplete) {
                $result['retired'] = $this->retireUnlisted($startedAt);
            }
        });

        return $result;
    }

    /**
     * Clear the IMS status of units this full sync did not see, such as units whose item left the ICT category. They
     * become read-only and keep their history; the next sync that lists them again restores the status.
     */
    private function retireUnlisted(CarbonImmutable $startedAt): int
    {
        return Devices::query()
            ->where('source', DeviceSource::Ims)
            ->whereNotNull('ims_property_line_id')
            ->whereNotNull('ims_document_status')
            ->where(fn (Builder $query) => $query->whereNull('last_synced_at')->orWhere('last_synced_at', '<', $startedAt))
            ->update(['ims_document_status' => null]);
    }

    /**
     * The highest IMS updated_at already stored. It is IMS's own clock, never the wall clock.
     */
    public function cursor(): ?CarbonImmutable
    {
        $latest = Devices::withTrashed()->where('source', DeviceSource::Ims)->max('ims_updated_at');

        return $latest === null ? null : CarbonImmutable::parse($latest);
    }

    /**
     * Refresh the cached item code/name on the existing mappings.
     */
    public function refreshMappingSnapshots(): int
    {
        $refreshed = 0;

        foreach ($this->ims->ictItems() as $item) {
            $refreshed += ImsItemTypeMappings::query()
                ->where('ims_inventory_item_id', $item['id'])
                ->update(['ims_item_code' => $item['item_code'] ?? null, 'ims_item_name' => $item['name'] ?? null]);
        }

        return $refreshed;
    }

    /**
     * @param  ImsProperty  $unit
     * @return 'created'|'updated'|'linked'
     */
    private function upsert(array $unit): string
    {
        $device = Devices::withTrashed()->where('ims_property_line_id', $unit['id'])->first();
        $outcome = 'updated';

        // A paper-only device IMS has now registered under the property number we sent.
        if ($device === null && filled($unit['property_number'] ?? null)) {
            $device = Devices::withTrashed()
                ->where('source', DeviceSource::Unregistered)
                ->where('property_number', $unit['property_number'])
                ->first();
            $outcome = 'linked';
        }

        if ($device === null) {
            $device = new Devices;
            $outcome = 'created';
        }

        $device->fill([
            'source' => DeviceSource::Ims,
            'ims_property_line_id' => $unit['id'],
            'ims_inventory_item_id' => $unit['inventory_item_id'] ?? null,
            'ims_document_id' => $unit['document_id'] ?? null,
            'ims_document_number' => $unit['document_number'] ?? null,
            'ims_document_type' => $unit['document_type'] ?? null,
            'ims_document_status' => ImsDocumentStatus::tryFrom((string) ($unit['document_status'] ?? '')),
            'property_number' => $unit['property_number'] ?? null,
            'serial_number' => $unit['serial_number'] ?? null,
            'brand' => $unit['brand'] ?? null,
            'model' => $unit['model'] ?? null,
            'description' => $unit['item_name'] ?? null,
            'custodian_name' => $unit['to_name'] ?? null,
            'custodian_position' => $unit['to_position'] ?? null,
            'location' => $unit['location'] ?? null,
            'location_detail' => $unit['location_detail'] ?? null,
            'date_acquired' => $unit['date_acquired'] ?? null,
            'ims_updated_at' => $unit['updated_at'] ?? null,
            'last_synced_at' => now(),
        ]);

        // IMS numbers are hand-typed and editable, so a number can move between lines; IMS is the source of truth.
        if (filled($unit['property_number'] ?? null)) {
            Devices::withTrashed()
                ->where('property_number', $unit['property_number'])
                ->when($device->exists, fn ($query) => $query->whereKeyNot($device->getKey()))
                ->update(['property_number' => null]);
        }

        if ($outcome === 'linked' || $device->registration_status === RegistrationStatus::Pending || $device->registration_status === RegistrationStatus::Submitted) {
            $device->registration_status = RegistrationStatus::Linked;
        } elseif (! $device->exists) {
            $device->registration_status = RegistrationStatus::NotRequired;
        }

        $device->save();

        return $outcome;
    }
}
