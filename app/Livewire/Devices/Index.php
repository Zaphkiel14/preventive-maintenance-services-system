<?php

namespace App\Livewire\Devices;

use App\Enums\DeviceSource;
use App\Enums\DeviceStatusFilter;
use App\Enums\MaintenanceLogStatus;
use App\Livewire\Concerns\SortsTable;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Devices')]
class Index extends Component
{
    use SortsTable;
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

        return $this->applySort($query)->orderBy('id')->paginate(20);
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
            'device' => $this->orderEmptyLast($query, $this->deviceNameSql(), [], $direction),
            // The override's name, else the name of the type mapped to the IMS item.
            'equipment_type' => $this->orderEmptyLast($query, 'lower(coalesce('
                .'(select equipment_types.name from equipment_types where equipment_types.id = devices.equipment_type_id), '
                .'(select equipment_types.name from ims_item_type_mappings inner join equipment_types on equipment_types.id = ims_item_type_mappings.equipment_type_id '
                .'where ims_item_type_mappings.ims_inventory_item_id = devices.ims_inventory_item_id)))', [], $direction),
            'location' => $this->orderEmptyLast($query, "lower(nullif(devices.location, ''))", [], $direction),
            'source' => $this->orderByRank($query, 'devices.source', $this->sourcesByLabel(), $direction),
            'next_due' => $this->orderEmptyLast($query, 'devices.next_maintenance_due_on', [], $direction),
            'last_maintenance' => $this->orderEmptyLast($query, '(select max(maintenance_logs.performed_at) from maintenance_logs '
                .'where maintenance_logs.device_id = devices.id and maintenance_logs.status = ?)', [MaintenanceLogStatus::Completed->value], $direction),
            default => $this->orderEmptyLast($query, 'devices.next_maintenance_due_on', [], 'asc'),
        };
    }

    /**
     * Orders by a SQL expression written in the code (never client input), with nulls last in both directions.
     *
     * @param  Builder<Devices>  $query
     * @param  literal-string  $expression
     * @param  list<string>  $bindings
     * @param  'asc'|'desc'  $direction
     * @return Builder<Devices>
     */
    private function orderEmptyLast(Builder $query, string $expression, array $bindings, string $direction): Builder
    {
        return $query
            ->orderByRaw('case when '.$expression.' is null then 1 else 0 end', $bindings)
            ->orderByRaw($expression.' '.$direction, $bindings);
    }

    /**
     * The name the list shows: the description, else brand and model. MySQL reads || as "or", so it needs concat().
     *
     * @return literal-string
     */
    private function deviceNameSql(): string
    {
        $brandAndModel = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
            ? "concat(coalesce(devices.brand, ''), ' ', coalesce(devices.model, ''))"
            : "coalesce(devices.brand, '') || ' ' || coalesce(devices.model, '')";

        return "lower(coalesce(nullif(devices.description, ''), nullif(trim(".$brandAndModel."), '')))";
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
