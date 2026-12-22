<?php

namespace App\Livewire\ImsItemMappings;

use App\Livewire\Concerns\SortsTable;
use App\Models\Devices;
use App\Models\ImsItemTypeMappings;
use App\Services\ImsClient;
use App\Services\ImsDeviceSync;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

#[Title('IMS item mapping')]
class Index extends Component
{
    use SortsTable;

    public string $search = '';

    /** A sortOptions() key, or '' for the default order (by type, then name). */
    public string $sortBy = '';

    public string $sortDirection = 'asc';

    /** 'all' or 'unmapped'. */
    public string $filter = 'all';

    /**
     * Per-request memo of the IMS call (protected, so it is not sent to the browser).
     *
     * @var array{items: list<array{id: int, item_code?: string|null, name?: string|null}>, error: string|null}|null
     */
    protected ?array $imsItemsMemo = null;

    /**
     * The ICT catalogue items from IMS merged with the saved mappings, one row per IMS item:
     * ims_inventory_item_id, code, name, equipment_type_id and equipment_type_name (null = "Needs classification"),
     * device_count, and in_ims (false for a mapping whose item IMS no longer lists).
     *
     * @return Collection<int, array{ims_inventory_item_id: int, code: string|null, name: string|null, equipment_type_id: int|null, equipment_type_name: string|null, device_count: int, in_ims: bool}>
     */
    #[Computed]
    public function rows(): Collection
    {
        $rows = $this->allRows()
            ->filter(fn (array $row): bool => $this->filter !== 'unmapped' || $row['equipment_type_id'] === null)
            ->filter(fn (array $row): bool => $this->search === '' || str_contains(mb_strtolower(($row['code'] ?? '').' '.($row['name'] ?? '')), mb_strtolower($this->search)))
            ->values();

        return $this->sortRows($rows);
    }

    /** @return array<string, string> */
    public function sortOptions(): array
    {
        return [
            'code' => __('Item code'),
            'name' => __('Item name'),
            'equipment_type' => __('Equipment type'),
            'device_count' => __('Devices'),
        ];
    }

    /** The list is not paginated: only drop the computed copy. */
    protected function afterSort(): void
    {
        unset($this->rows);
    }

    /**
     * Sorts by the chosen column, empty values last in both directions, then by IMS item id.
     *
     * @param  Collection<int, array{ims_inventory_item_id: int, code: string|null, name: string|null, equipment_type_id: int|null, equipment_type_name: string|null, device_count: int, in_ims: bool}>  $rows
     * @return Collection<int, array{ims_inventory_item_id: int, code: string|null, name: string|null, equipment_type_id: int|null, equipment_type_name: string|null, device_count: int, in_ims: bool}>
     */
    private function sortRows(Collection $rows): Collection
    {
        $column = $this->sortColumn();

        if ($column === null) {
            return $rows;
        }

        $key = $column === 'equipment_type' ? 'equipment_type_name' : $column;
        $sign = $this->sortDirection() === 'desc' ? -1 : 1;

        return $rows->sort(function (array $first, array $second) use ($key, $sign): int {
            $a = $first[$key];
            $b = $second[$key];
            $emptyLast = ($a === null || $a === '') <=> ($b === null || $b === '');

            if ($emptyLast !== 0) {
                return $emptyLast;
            }

            $compared = is_int($a) ? $a <=> $b : mb_strtolower((string) $a) <=> mb_strtolower((string) $b);

            return $compared * $sign ?: $first['ims_inventory_item_id'] <=> $second['ims_inventory_item_id'];
        })->values();
    }

    /**
     * @return Collection<int, array{ims_inventory_item_id: int, code: string|null, name: string|null, equipment_type_id: int|null, equipment_type_name: string|null, device_count: int, in_ims: bool}>
     */
    private function allRows(): Collection
    {
        $mappings = ImsItemTypeMappings::query()->with('equipmentType')->get()->keyBy('ims_inventory_item_id');
        $deviceCounts = Devices::query()->whereNotNull('ims_inventory_item_id')->selectRaw('ims_inventory_item_id, count(*) as total')->groupBy('ims_inventory_item_id')->pluck('total', 'ims_inventory_item_id');

        $rows = collect($this->imsItems()['items'])->mapWithKeys(function (array $item) use ($mappings, $deviceCounts): array {
            $mapping = $mappings->get($item['id']);

            return [$item['id'] => $this->row($item['id'], $item['item_code'] ?? null, $item['name'] ?? null, $mapping, (int) $deviceCounts->get($item['id'], 0), true)];
        });

        foreach ($mappings as $itemId => $mapping) {
            if (! $rows->has($itemId)) {
                $rows->put($itemId, $this->row($itemId, $mapping->ims_item_code, $mapping->ims_item_name, $mapping, (int) $deviceCounts->get($itemId, 0), false));
            }
        }

        return $rows->sortBy([['equipment_type_id', 'asc'], ['name', 'asc']])->values();
    }

    /** An error message when IMS is not configured or cannot be reached; null otherwise. */
    #[Computed]
    public function imsError(): ?string
    {
        return $this->imsItems()['error'];
    }

    #[Computed]
    public function unmappedCount(): int
    {
        return $this->allRows()->where('equipment_type_id', null)->where('in_ims', true)->count();
    }

    #[On('ims-item-mapping-saved')]
    public function refreshList(): void
    {
        unset($this->rows, $this->unmappedCount);
    }

    /** Remove the mapping; the item's devices go back to "Needs classification". */
    public function unmap(int $imsInventoryItemId): void
    {
        Gate::authorize('manage-maintenance-setup');
        ImsItemTypeMappings::query()->where('ims_inventory_item_id', $imsInventoryItemId)->delete();

        unset($this->rows, $this->unmappedCount);
        Flux::toast(variant: 'success', text: __('Mapping removed.'));
    }

    /** Pull equipment from IMS now, as the hourly job does. Never throws. */
    public function syncNow(ImsDeviceSync $sync): void
    {
        Gate::authorize('manage-maintenance-setup');
        try {
            $result = $sync->run();
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            Flux::toast(variant: 'danger', text: __('IMS sync failed: :message', ['message' => $exception->getMessage()]));

            return;
        }

        unset($this->rows, $this->imsError, $this->unmappedCount);
        Flux::toast(variant: 'success', text: __('Synced from IMS: :created new, :updated updated.', ['created' => $result['created'], 'updated' => $result['updated'] + $result['linked']]));
    }

    /**
     * @return array{items: list<array{id: int, item_code?: string|null, name?: string|null}>, error: string|null}
     */
    private function imsItems(): array
    {
        return $this->imsItemsMemo ??= $this->fetchImsItems();
    }

    /**
     * @return array{items: list<array{id: int, item_code?: string|null, name?: string|null}>, error: string|null}
     */
    private function fetchImsItems(): array
    {
        $client = app(ImsClient::class);

        if (! $client->isConfigured()) {
            return ['items' => [], 'error' => __('The IMS is not configured. Set IMS_URL and IMS_TOKEN.')];
        }

        try {
            return ['items' => $client->ictItems(), 'error' => null];
        } catch (ConnectionException|RequestException|RuntimeException) {
            return ['items' => [], 'error' => __('The IMS could not be reached. Showing saved mappings only.')];
        }
    }

    /**
     * @return array{ims_inventory_item_id: int, code: string|null, name: string|null, equipment_type_id: int|null, equipment_type_name: string|null, device_count: int, in_ims: bool}
     */
    private function row(int $id, ?string $code, ?string $name, ?ImsItemTypeMappings $mapping, int $deviceCount, bool $inIms): array
    {
        return [
            'ims_inventory_item_id' => $id,
            'code' => $code,
            'name' => $name,
            'equipment_type_id' => $mapping?->equipment_type_id,
            'equipment_type_name' => $mapping?->equipmentType->name,
            'device_count' => $deviceCount,
            'in_ims' => $inIms,
        ];
    }

    public function render(): View
    {
        return view('livewire.ims-item-mappings.index');
    }
}
