<?php

namespace App\Livewire\MaintenanceLogs;

use App\Enums\ExportColumnType;
use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceLogStatus;
use App\Livewire\Concerns\ExportsTables;
use App\Livewire\Concerns\FiltersByOfficeAndType;
use App\Livewire\Concerns\PaginatesTables;
use App\Livewire\Concerns\SortsTable;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Every maintenance on record, newest first, for anyone signed in. Each is dated by MaintenanceLogs::recordedAt().
 */
#[Title('Records')]
class Index extends Component
{
    use ExportsTables;
    use FiltersByOfficeAndType;
    use PaginatesTables;
    use SortsTable;

    #[Url(as: 'q')]
    public string $search = '';

    /** The first day to include (Y-m-d), or ''. */
    #[Url]
    public string $from = '';

    /** The last day to include (Y-m-d), or ''. */
    #[Url]
    public string $to = '';

    /** A MaintenanceLogStatus value, or '' for all. */
    #[Url]
    public string $status = '';

    /** A MaintenanceKind value, or '' for all. */
    #[Url]
    public string $kind = '';

    /** The performer's user id, or '' for all. */
    #[Url]
    public string $technician = '';

    /** A sortOptions() key, or '' for the default order (newest first). */
    #[Url]
    public string $sortBy = '';

    #[Url]
    public string $sortDirection = 'asc';

    public function mount(): void
    {
        $this->sanitizeFilters();
    }

    public function updated(string $property): void
    {
        $this->sanitizeFilters();
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'from', 'to', 'status', 'kind', 'technician', 'location', 'equipmentTypeId');
        $this->resetPage();
    }

    #[Computed]
    public function hasFilters(): bool
    {
        return array_filter([$this->search, $this->from, $this->to, $this->status, $this->kind, $this->technician, $this->location, $this->equipmentTypeId], fn (string $value): bool => $value !== '') !== [];
    }

    /**
     * One page of records. Loaded: performer and device with equipmentType and itemTypeMapping.equipmentType.
     *
     * @return LengthAwarePaginator<int, MaintenanceLogs>
     */
    #[Computed]
    public function records(): LengthAwarePaginator
    {
        return $this->pageOf($this->sorted($this->filtered()));
    }

    /** @return array<string, string> */
    public function sortOptions(): array
    {
        return [
            'date' => __('Date'),
            'number' => __('Number'),
            'status' => __('Status'),
            'technician' => __('Technician'),
        ];
    }

    /**
     * The offices of equipment with records, retired units included.
     *
     * @return list<string>
     */
    #[Computed]
    public function locations(): array
    {
        return array_values(Devices::query()->withTrashed()
            ->whereIn('id', MaintenanceLogs::query()->select('device_id'))
            ->whereNotNull('location')->where('location', '!=', '')->distinct()->orderBy('location')
            ->pluck('location')->map(fn (mixed $location): string => (string) $location)->all());
    }

    /**
     * Everyone who has records, deactivated people included.
     *
     * @return array<int, string> names keyed by user id
     */
    #[Computed]
    public function technicians(): array
    {
        return User::query()->whereIn('id', MaintenanceLogs::query()->select('performed_by'))->orderBy('name')->pluck('name', 'id')->all();
    }

    public function exportPdf(): ?StreamedResponse
    {
        return $this->exportFiltered('pdf');
    }

    public function exportXlsx(): ?StreamedResponse
    {
        return $this->exportFiltered('xlsx');
    }

    public function render(): View
    {
        return view('livewire.maintenance-logs.index', ['statuses' => MaintenanceLogStatus::cases(), 'kinds' => MaintenanceKind::cases()]);
    }

    protected function exportSlug(): string
    {
        return 'maintenance-records';
    }

    protected function exportRowCount(): int
    {
        $this->sanitizeFilters();

        return $this->filtered()->count();
    }

    /**
     * @param  'pdf'|'xlsx'  $format
     */
    private function exportFiltered(string $format): ?StreamedResponse
    {
        return $this->exportTable($format, fn (int $count): array => [
            'title' => 'Maintenance Records',
            'filters' => $this->filterLines(),
            'summary' => ['Records' => number_format($count)],
            'sections' => [[
                'heading' => null,
                'columns' => [
                    ['header' => 'Number', 'type' => ExportColumnType::Text],
                    ['header' => 'Date', 'type' => ExportColumnType::DateTime],
                    ['header' => 'Device', 'type' => ExportColumnType::Text],
                    ['header' => 'Property Number', 'type' => ExportColumnType::Text],
                    ['header' => 'Office', 'type' => ExportColumnType::Text],
                    ['header' => 'Type', 'type' => ExportColumnType::Text],
                    ['header' => 'Kind', 'type' => ExportColumnType::Text],
                    ['header' => 'Status', 'type' => ExportColumnType::Text],
                    ['header' => 'Condition', 'type' => ExportColumnType::Text],
                    ['header' => 'Technician', 'type' => ExportColumnType::Text],
                ],
                'rows' => array_values($this->sorted($this->filtered())->get()->map(fn (MaintenanceLogs $log): array => [
                    $log->number,
                    $log->recordedAt(),
                    $log->device->description ?: $log->device->brandAndModel(),
                    $log->device->property_number,
                    $log->device->location,
                    $log->device->resolvedEquipmentType()?->name,
                    $log->kind->label(),
                    $log->status->label(),
                    $log->condition_after?->label(),
                    $log->performer->name,
                ])->all()),
            ]],
        ]);
    }

    /** @return list<string> */
    private function filterLines(): array
    {
        return array_values(array_filter([
            $this->searchFilterLine($this->search),
            $this->from === '' ? null : 'From: '.CarbonImmutable::parse($this->from)->format('M d, Y'),
            $this->to === '' ? null : 'To: '.CarbonImmutable::parse($this->to)->format('M d, Y'),
            $this->status === '' ? null : 'Status: '.MaintenanceLogStatus::from($this->status)->label(),
            $this->kind === '' ? null : 'Kind: '.MaintenanceKind::from($this->kind)->label(),
            $this->location === '' ? null : 'Office: '.$this->location,
            $this->equipmentTypeId === '' ? null : 'Type: '.(EquipmentTypes::query()->find((int) $this->equipmentTypeId)->name ?? $this->equipmentTypeId),
            $this->technician === '' ? null : 'Technician: '.(User::query()->find((int) $this->technician)->name ?? $this->technician),
        ]));
    }

    /** Every filter is client-writable, so anything unusable becomes "all". */
    private function sanitizeFilters(): void
    {
        $this->from = $this->validDate($this->from);
        $this->to = $this->validDate($this->to);
        $this->status = MaintenanceLogStatus::tryFrom($this->status)->value ?? '';
        $this->kind = MaintenanceKind::tryFrom($this->kind)->value ?? '';
        $this->technician = ctype_digit($this->technician) ? $this->technician : '';
        $this->equipmentTypeId = ctype_digit($this->equipmentTypeId) ? $this->equipmentTypeId : '';
    }

    private function validDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $date : '';
    }

    /** @return Builder<MaintenanceLogs> */
    private function filtered(): Builder
    {
        $term = trim($this->search);
        $like = '%'.addcslashes($term, '%_\\').'%';
        $devices = fn (): Builder => Devices::query()->withTrashed();

        return MaintenanceLogs::query()
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('number', 'like', $like)
                ->orWhereIn('device_id', $devices()->matching($term)->select('devices.id'))))
            ->when($this->location !== '' || $this->equipmentTypeId !== '', fn (Builder $query) => $query
                ->whereIn('device_id', $devices()->inOfficeAndType($this->location, $this->equipmentTypeId)->select('devices.id')))
            ->when($this->from !== '', fn (Builder $query) => $query->recordedFrom($this->from))
            ->when($this->to !== '', fn (Builder $query) => $query->recordedTo($this->to))
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->kind !== '', fn (Builder $query) => $query->where('kind', $this->kind))
            ->when($this->technician !== '', fn (Builder $query) => $query->where('performed_by', (int) $this->technician));
    }

    /**
     * @param  Builder<MaintenanceLogs>  $query
     * @return Builder<MaintenanceLogs>
     */
    private function sorted(Builder $query): Builder
    {
        $column = $this->sortColumn();
        $direction = $column === null ? 'desc' : $this->sortDirection();

        match ($column) {
            'number' => $query->orderBy('number', $direction),
            'status' => $query->orderBy('status', $direction),
            'technician' => $query->orderBy(User::query()->select('name')->whereColumn('users.id', 'maintenance_logs.performed_by'), $direction),
            default => $query->orderByRecordedAt($direction),
        };

        return $query->orderByDesc('id')
            ->with(['performer', 'device.equipmentType', 'device.itemTypeMapping.equipmentType']);
    }
}
