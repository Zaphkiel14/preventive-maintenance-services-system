<?php

namespace App\Livewire\Devices;

use App\Enums\DeviceSource;
use App\Enums\DeviceStatusFilter;
use App\Livewire\Concerns\PaginatesTables;
use App\Livewire\Concerns\SortsDevices;
use App\Livewire\Concerns\SortsTable;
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

#[Title('Devices')]
class Index extends Component
{
    use PaginatesTables;
    use SortsDevices;
    use SortsTable;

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

    /** A sortOptions() key, or '' for the default order (next due first). */
    public string $sortBy = '';

    public string $sortDirection = 'asc';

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
     * resolvedEquipmentType() costs no query) and latestCompletedLog. Sorted by the chosen column, empty values last;
     * by default the soonest due first.
     *
     * @return LengthAwarePaginator<int, Devices>
     */
    #[Computed]
    public function devices(): LengthAwarePaginator
    {
        $query = Devices::query()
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
            });

        return $this->pageOf($this->applySort($query)->orderBy('id'));
    }

    /** @return array<string, string> */
    public function sortOptions(): array
    {
        return [
            'device' => __('Device'),
            'equipment_type' => __('Equipment type'),
            'location' => __('Location'),
            'source' => __('Source'),
            'next_due' => __('Next due'),
            'last_maintenance' => __('Last maintenance'),
        ];
    }

    /**
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    private function applySort(Builder $query): Builder
    {
        $direction = $this->sortDirection();

        return match ($this->sortColumn()) {
            'source' => $this->orderByRank($query, 'devices.source', $this->sourcesByLabel(), $direction),
            null => $this->orderDevicesBy($query, 'next_due', 'asc'),
            default => $this->orderDevicesBy($query, $this->sortColumn(), $direction),
        };
    }

    /** @return list<string> */
    private function sourcesByLabel(): array
    {
        return array_values(collect(DeviceSource::cases())
            ->sortBy(fn (DeviceSource $source): string => $source->label())
            ->map(fn (DeviceSource $source): string => $source->value)
            ->all());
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

    /** Rerender after a device is recorded or a refresh from IMS. */
    #[On('device-recorded')]
    #[On('ims-refreshed')]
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
