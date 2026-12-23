<?php

namespace App\Livewire\Concerns;

use App\Models\Devices;
use App\Models\EquipmentTypes;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

/**
 * The office and equipment type filters shared by the dashboard, the maintenance list and the schedule. Apply them with
 * Devices::scopeInOfficeAndType().
 */
trait FiltersByOfficeAndType
{
    /** An office label, or '' for all. */
    #[Url]
    public string $location = '';

    /** Resolved equipment type id (an override or the mapped type), or '' for all. */
    #[Url]
    public string $equipmentTypeId = '';

    /**
     * The offices that have equipment on the work list.
     *
     * @return list<string>
     */
    #[Computed]
    public function locations(): array
    {
        return array_values(Devices::query()->workList()->whereNotNull('location')->where('location', '!=', '')->distinct()->orderBy('location')
            ->pluck('location')->map(fn (mixed $location): string => (string) $location)->all());
    }

    /**
     * @return Collection<int, EquipmentTypes>
     */
    #[Computed]
    public function equipmentTypes(): Collection
    {
        return EquipmentTypes::query()->orderBy('name')->get();
    }
}
