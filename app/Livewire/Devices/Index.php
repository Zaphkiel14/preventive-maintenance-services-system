<?php

namespace App\Livewire\Devices;

use App\Enums\DeviceSource;
use App\Enums\DeviceStatusFilter;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Devices')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    /** Resolved equipment type id (an override or the mapped type). */
    #[Url]
    public ?int $equipmentTypeId = null;

    #[Url]
    public string $location = '';

    /** A DeviceSource value, or '' for all. */
    #[Url]
    public string $source = '';

    /** A DeviceStatusFilter value, or '' for all. */
    #[Url]
    public string $status = '';

    /** Go back to page 1 whenever a filter changes. */
    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'equipmentTypeId', 'location', 'source', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'equipmentTypeId', 'location', 'source', 'status');
        $this->resetPage();
    }

    /**
     * One page of devices with their relations loaded: equipmentType, itemTypeMapping.equipmentType (so
     * resolvedEquipmentType() costs no query) and latestCompletedLog.
     *
     * @return LengthAwarePaginator<int, Devices>
     */
    #[Computed]
    public function devices(): LengthAwarePaginator
    {
        return Devices::query()
            ->with(['equipmentType', 'itemTypeMapping.equipmentType', 'latestCompletedLog'])
            ->matching($this->search)
            ->when($this->equipmentTypeId !== null, fn (Builder $query) => $query->ofResolvedType($this->equipmentTypeId))
            ->when($this->location !== '', fn (Builder $query) => $query->where('location', $this->location))
            ->when(DeviceSource::tryFrom($this->source), fn (Builder $query, DeviceSource $source) => $query->where('source', $source))
            ->when(DeviceStatusFilter::tryFrom($this->status), fn (Builder $query, DeviceStatusFilter $status) => match ($status) {
                DeviceStatusFilter::Loggable => $query->loggable(),
                DeviceStatusFilter::NeedsClassification => $query->unclassified(),
                DeviceStatusFilter::Due => $query->due(),
                DeviceStatusFilter::ReadOnly => $query->readOnly(),
            })
            ->orderByRaw('next_maintenance_due_on is null')
            ->orderBy('next_maintenance_due_on')
            ->orderBy('id')
            ->paginate(20);
    }

    /**
     * @return Collection<int, EquipmentTypes>
     */
    #[Computed]
    public function equipmentTypes(): Collection
    {
        return EquipmentTypes::query()->orderBy('name')->get();
    }

    /**
     * @return array<int, string>
     */
    #[Computed]
    public function locations(): array
    {
        return Devices::query()->whereNotNull('location')->distinct()->orderBy('location')->pluck('location')->map(fn (mixed $location): string => (string) $location)->values()->all();
    }

    /** Rerender after a device is recorded. */
    #[On('device-recorded')]
    public function refreshList(): void
    {
        unset($this->devices, $this->locations);
    }

    public function render(): View
    {
        return view('livewire.devices.index', [
            'sources' => DeviceSource::cases(),
            'statuses' => DeviceStatusFilter::cases(),
        ]);
    }
}
