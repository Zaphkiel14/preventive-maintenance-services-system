<?php

namespace App\Livewire\Maintenance;

use App\Enums\MaintenanceLogStatus;
use App\Enums\MaintenanceWorkFilter;
use App\Livewire\Concerns\SortsDevices;
use App\Livewire\Concerns\SortsTable;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The maintenance work list: the equipment that can be serviced, soonest due first, plus any with unfinished work.
 */
#[Title('Maintenance')]
class Index extends Component
{
    use SortsDevices;
    use SortsTable;
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    /** A MaintenanceWorkFilter value. */
    #[Url]
    public string $status = 'all';

    #[Url]
    public string $location = '';

    /** Resolved equipment type id (an override or the mapped type), or '' for all. */
    #[Url]
    public string $equipmentTypeId = '';

    /** A sortOptions() key, or '' for the default order (next due first). */
    public string $sortBy = '';

    public string $sortDirection = 'asc';

    /** Go back to page 1 whenever a filter changes. */
    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'location', 'equipmentTypeId'], true)) {
            $this->resetPage();
        }
    }

    /** Clear the search and the dropdowns; the chosen tab stays. */
    public function clearFilters(): void
    {
        $this->reset('search', 'location', 'equipmentTypeId');
        $this->resetPage();
    }

    /**
     * One page of the work list, with equipmentType, itemTypeMapping.equipmentType, openLog.performer and
     * latestCompletedLog loaded.
     *
     * @return LengthAwarePaginator<int, Devices>
     */
    #[Computed]
    public function devices(): LengthAwarePaginator
    {
        $query = $this->applyStatus($this->filtered(), MaintenanceWorkFilter::tryFrom($this->status) ?? MaintenanceWorkFilter::All)
            ->with(['equipmentType', 'itemTypeMapping.equipmentType', 'openLog.performer', 'latestCompletedLog']);

        $column = $this->sortColumn();

        return $this->orderDevicesBy($query, $column ?? 'next_due', $column === null ? 'asc' : $this->sortDirection())
            ->orderBy('id')
            ->paginate(20);
    }

    /**
     * How many devices each tab holds under the other filters.
     *
     * @return array<string, int> keyed by MaintenanceWorkFilter value
     */
    #[Computed]
    public function counts(): array
    {
        $counts = [];

        foreach (MaintenanceWorkFilter::cases() as $filter) {
            $counts[$filter->value] = $this->applyStatus($this->filtered(), $filter)->count();
        }

        return $counts;
    }

    /** @return array<string, string> */
    public function sortOptions(): array
    {
        return [
            'device' => __('Device'),
            'equipment_type' => __('Equipment type'),
            'location' => __('Location'),
            'next_due' => __('Next due'),
            'last_maintenance' => __('Last maintenance'),
        ];
    }

    /**
     * @return array<int, string>
     */
    #[Computed]
    public function locations(): array
    {
        return $this->listed()->whereNotNull('location')->distinct()->orderBy('location')->pluck('location')->map(fn (mixed $location): string => (string) $location)->values()->all();
    }

    /**
     * @return Collection<int, EquipmentTypes>
     */
    #[Computed]
    public function equipmentTypes(): Collection
    {
        return EquipmentTypes::query()->orderBy('name')->get();
    }

    /** Devices that stay off the list until they get an equipment type. */
    #[Computed]
    public function needsClassificationCount(): int
    {
        return Devices::query()->unclassified()->serviceable()->count();
    }

    public function render(): View
    {
        return view('livewire.maintenance.index', ['filters' => MaintenanceWorkFilter::cases()]);
    }

    /**
     * Loggable devices, plus any with unfinished work.
     *
     * @return Builder<Devices>
     */
    private function listed(): Builder
    {
        return Devices::query()->where(function (Builder $query): void {
            $query->where(fn (Builder $query) => $query->loggable())
                ->orWhereHas('maintenanceLogs', fn (Builder $log) => $log->open());
        });
    }

    /** @return Builder<Devices> */
    private function filtered(): Builder
    {
        return $this->listed()
            ->matching($this->search)
            ->when($this->location !== '', fn (Builder $query) => $query->where('location', $this->location))
            ->when($this->equipmentTypeId !== '', fn (Builder $query) => $query->ofResolvedType((int) $this->equipmentTypeId));
    }

    /**
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    private function applyStatus(Builder $query, MaintenanceWorkFilter $filter): Builder
    {
        $today = today();

        return match ($filter) {
            MaintenanceWorkFilter::All => $query,
            MaintenanceWorkFilter::Overdue => $query->serviceable()->whereDate('next_maintenance_due_on', '<', $today),
            MaintenanceWorkFilter::DueSoon => $query->serviceable()
                ->whereDate('next_maintenance_due_on', '>=', $today)
                ->whereDate('next_maintenance_due_on', '<=', $today->addDays(MaintenanceWorkFilter::DUE_SOON_DAYS)),
            MaintenanceWorkFilter::NeverServiced => $query->whereNull('maintenance_cycle_started_on'),
            MaintenanceWorkFilter::InProgress => $query->whereHas('maintenanceLogs', fn (Builder $log) => $log->where('status', MaintenanceLogStatus::Draft)),
            MaintenanceWorkFilter::Pending => $query->whereHas('maintenanceLogs', fn (Builder $log) => $log->where('status', MaintenanceLogStatus::Pending)),
        };
    }
}
