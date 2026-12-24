<?php

namespace App\Livewire\Problems;

use App\Enums\DeviceCondition;
use App\Enums\ExportColumnType;
use App\Enums\MaintenanceKind;
use App\Enums\ProblemFilter;
use App\Livewire\Concerns\ExportsTables;
use App\Livewire\Concerns\FiltersByOfficeAndType;
use App\Livewire\Concerns\PaginatesTables;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceActions;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use App\Services\Exports\TablePdf;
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
 * What still needs attention, for anyone signed in: failed or worn out items, work set aside, unserviceable equipment,
 * and the parts used. An item answered as failed stays listed until a later completed maintenance replaces the result.
 *
 * @phpstan-import-type PdfColumn from TablePdf
 */
#[Title('Problems')]
class Index extends Component
{
    use ExportsTables;
    use FiltersByOfficeAndType;
    use PaginatesTables;

    /** A ProblemFilter value. */
    #[Url]
    public string $tab = 'parts';

    #[Url(as: 'q')]
    public string $search = '';

    /** Parts used only: the first day to include (Y-m-d), or ''. */
    #[Url]
    public string $from = '';

    /** Parts used only: the last day to include (Y-m-d), or ''. */
    #[Url]
    public string $to = '';

    public function mount(): void
    {
        $this->sanitizeFilters();
    }

    public function updated(string $property): void
    {
        $this->sanitizeFilters();
        $this->resetPage();
    }

    /** Clear the search and the dropdowns; the chosen tab stays. */
    public function clearFilters(): void
    {
        $this->reset('search', 'from', 'to', 'location', 'equipmentTypeId');
        $this->resetPage();
    }

    /**
     * Equipment on the "parts" and "unserviceable" tabs. Loaded: equipmentType, itemTypeMapping.equipmentType,
     * openLog.performer and latestCompletedLog with performer and its problem items.
     *
     * @return LengthAwarePaginator<int, Devices>
     */
    #[Computed]
    public function devices(): LengthAwarePaginator
    {
        return $this->pageOf($this->deviceRows($this->currentTab()));
    }

    /**
     * The "pending" tab, longest waiting first. Loaded: performer and device.
     *
     * @return LengthAwarePaginator<int, MaintenanceLogs>
     */
    #[Computed]
    public function pendingLogs(): LengthAwarePaginator
    {
        return $this->pageOf($this->pendingRows());
    }

    /**
     * The "parts used" tab, newest first. Loaded: maintenanceLog with performer and device.
     *
     * @return LengthAwarePaginator<int, MaintenanceActions>
     */
    #[Computed]
    public function actions(): LengthAwarePaginator
    {
        return $this->pageOf($this->partRows());
    }

    /**
     * How many rows each tab holds under the other filters.
     *
     * @return array<string, int> keyed by ProblemFilter value
     */
    #[Computed]
    public function counts(): array
    {
        $counts = [];

        foreach (ProblemFilter::cases() as $tab) {
            $counts[$tab->value] = $this->countFor($tab);
        }

        return $counts;
    }

    /**
     * Offices of the equipment on the work list or with records.
     *
     * @return list<string>
     */
    #[Computed]
    public function locations(): array
    {
        return array_values(Devices::query()->withTrashed()
            ->where(fn (Builder $query) => $query->whereIn('id', Devices::query()->workList()->select('devices.id'))->orWhereIn('id', MaintenanceLogs::query()->select('device_id')))
            ->whereNotNull('location')->where('location', '!=', '')->distinct()->orderBy('location')
            ->pluck('location')->map(fn (mixed $location): string => (string) $location)->all());
    }

    /**
     * Whether a follow-up may be offered on a device of the device tabs: it can be serviced and nothing is unfinished.
     * Link: route('maintenance-logs.create', ['device' => $device, 'followUp' => $device->latestCompletedLog->id]).
     */
    public function canFollowUp(Devices $device): bool
    {
        return $device->latestCompletedLog !== null && $device->openLog === null && $device->isLoggable();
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
        return view('livewire.problems.index', ['tabs' => ProblemFilter::cases(), 'currentTab' => $this->currentTab()]);
    }

    protected function exportSlug(): string
    {
        return 'problems';
    }

    protected function exportRowCount(): int
    {
        $this->sanitizeFilters();

        return $this->countFor($this->currentTab());
    }

    private function currentTab(): ProblemFilter
    {
        return ProblemFilter::tryFrom($this->tab) ?? ProblemFilter::Parts;
    }

    private function countFor(ProblemFilter $tab): int
    {
        return match ($tab) {
            ProblemFilter::Parts, ProblemFilter::Unserviceable => $this->deviceRows($tab)->count(),
            ProblemFilter::Pending => $this->pendingRows()->count(),
            ProblemFilter::PartsUsed => $this->partRows()->count(),
        };
    }

    private function sanitizeFilters(): void
    {
        $this->tab = $this->currentTab()->value;
        $this->from = $this->validDate($this->from);
        $this->to = $this->validDate($this->to);
        $this->equipmentTypeId = ctype_digit($this->equipmentTypeId) ? $this->equipmentTypeId : '';
    }

    private function validDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $date : '';
    }

    /** @return Builder<Devices> */
    private function deviceRows(ProblemFilter $tab): Builder
    {
        $query = Devices::query()->workList()
            ->matching($this->search)
            ->inOfficeAndType($this->location, $this->equipmentTypeId);

        $tab === ProblemFilter::Unserviceable
            ? $query->whereHas('latestCompletedLog', fn (Builder $log) => $log->where('maintenance_logs.condition_after', DeviceCondition::Unserviceable))
            : $query->whereHas('latestCompletedLog', fn (Builder $log) => $log->whereHas('items', fn (Builder $item) => $item->problem()));

        return $query
            ->with([
                'equipmentType', 'itemTypeMapping.equipmentType', 'openLog.performer', 'latestCompletedLog.performer',
                'latestCompletedLog.items' => fn ($items) => $items->problem()->orderBy('id'),
            ])
            ->orderByDesc(MaintenanceLogs::query()->completed()->select('performed_at')->whereColumn('maintenance_logs.device_id', 'devices.id')->latest('performed_at')->limit(1))
            ->orderBy('devices.id');
    }

    /**
     * The devices, retired units included, the search and filters leave, as a subquery of ids.
     *
     * @return Builder<Devices>|null null when nothing narrows them
     */
    private function matchingDeviceIds(): ?Builder
    {
        if (trim($this->search) === '' && $this->location === '' && $this->equipmentTypeId === '') {
            return null;
        }

        return Devices::query()->withTrashed()->matching($this->search)
            ->inOfficeAndType($this->location, $this->equipmentTypeId)->select('devices.id');
    }

    /** @return Builder<MaintenanceLogs> */
    private function pendingRows(): Builder
    {
        $devices = $this->matchingDeviceIds();

        return MaintenanceLogs::query()->pending()
            ->when($devices !== null, fn (Builder $query) => $query->whereIn('device_id', $devices))
            ->with(['performer', 'device'])
            ->orderBy('pending_at')->orderBy('id');
    }

    /** @return Builder<MaintenanceActions> */
    private function partRows(): Builder
    {
        $devices = $this->matchingDeviceIds();

        return MaintenanceActions::query()
            ->select('maintenance_actions.*')
            ->join('maintenance_logs', 'maintenance_logs.id', '=', 'maintenance_actions.maintenance_log_id')
            ->whereNotNull('maintenance_actions.parts_used')->where('maintenance_actions.parts_used', '!=', '')
            ->whereIn('maintenance_actions.maintenance_log_id', MaintenanceLogs::query()->completed()->select('id'))
            ->when($devices !== null, fn (Builder $query) => $query->whereIn('maintenance_logs.device_id', $devices))
            ->when($this->from !== '', fn (Builder $query) => $query->whereDate('maintenance_logs.performed_at', '>=', $this->from))
            ->when($this->to !== '', fn (Builder $query) => $query->whereDate('maintenance_logs.performed_at', '<=', $this->to))
            ->with(['maintenanceLog.performer', 'maintenanceLog.device'])
            ->orderByDesc('maintenance_logs.performed_at')->orderByDesc('maintenance_actions.id');
    }

    /**
     * @param  'pdf'|'xlsx'  $format
     */
    private function exportFiltered(string $format): ?StreamedResponse
    {
        return $this->exportTable($format, function (int $count): array {
            $tab = $this->currentTab();
            [$columns, $rows] = match ($tab) {
                ProblemFilter::Parts => $this->partsTable(),
                ProblemFilter::Unserviceable => $this->unserviceableTable(),
                ProblemFilter::Pending => $this->pendingTable(),
                ProblemFilter::PartsUsed => $this->partsUsedTable(),
            };

            return [
                'title' => 'Problems – '.$tab->label(),
                'filters' => $this->filterLines(),
                'summary' => ['Rows' => number_format($count)],
                'sections' => [['heading' => null, 'columns' => $columns, 'rows' => $rows]],
            ];
        });
    }

    /** @return array{0: non-empty-list<PdfColumn>, 1: list<list<mixed>>} */
    private function partsTable(): array
    {
        return [
            $this->columns(['Device', 'Property Number', 'Office', 'Items', 'Serviced', 'Technician'], dates: ['Serviced']),
            array_values($this->deviceRows(ProblemFilter::Parts)->get()->map(fn (Devices $device): array => [
                ...$this->deviceCells($device),
                $device->latestCompletedLog?->items->map(fn (MaintenanceLogItems $item): string => $item->label.': '
                    .($item->answer()?->label() ?? $item->response).($item->remarks === null ? '' : " ({$item->remarks})"))->implode("\n"),
                $device->latestCompletedLog?->performed_at,
                $device->latestCompletedLog?->performer->name,
            ])->all()),
        ];
    }

    /** @return array{0: non-empty-list<PdfColumn>, 1: list<list<mixed>>} */
    private function unserviceableTable(): array
    {
        return [
            $this->columns(['Device', 'Property Number', 'Office', 'Serviced', 'Technician', 'Remarks'], dates: ['Serviced']),
            array_values($this->deviceRows(ProblemFilter::Unserviceable)->get()->map(fn (Devices $device): array => [
                ...$this->deviceCells($device),
                $device->latestCompletedLog?->performed_at,
                $device->latestCompletedLog?->performer->name,
                $device->latestCompletedLog?->remarks,
            ])->all()),
        ];
    }

    /** @return array{0: non-empty-list<PdfColumn>, 1: list<list<mixed>>} */
    private function pendingTable(): array
    {
        return [
            $this->columns(['Number', 'Device', 'Property Number', 'Office', 'Kind', 'Reason', 'Pending Since', 'Technician'], dates: ['Pending Since']),
            array_values($this->pendingRows()->get()->map(fn (MaintenanceLogs $log): array => [
                $log->number,
                ...$this->deviceCells($log->device),
                $log->kind === MaintenanceKind::FollowUp ? MaintenanceKind::FollowUp->label() : MaintenanceKind::Scheduled->label(),
                $log->pending_reason,
                $log->pending_at,
                $log->performer->name,
            ])->all()),
        ];
    }

    /** @return array{0: non-empty-list<PdfColumn>, 1: list<list<mixed>>} */
    private function partsUsedTable(): array
    {
        return [
            $this->columns(['Date', 'Number', 'Device', 'Property Number', 'Office', 'Action', 'Parts Used', 'Technician'], dates: ['Date']),
            array_values($this->partRows()->get()->map(fn (MaintenanceActions $action): array => [
                $action->maintenanceLog->performed_at,
                $action->maintenanceLog->number,
                ...$this->deviceCells($action->maintenanceLog->device),
                $action->action_type->label().($action->description === null ? '' : ': '.$action->description),
                $action->parts_used,
                $action->maintenanceLog->performer->name,
            ])->all()),
        ];
    }

    /** @return array{0: string, 1: string|null, 2: string|null} */
    private function deviceCells(Devices $device): array
    {
        return [(string) ($device->description ?: $device->brandAndModel()), $device->property_number, $device->location];
    }

    /**
     * @param  non-empty-list<string>  $headers
     * @param  list<string>  $dates
     * @return non-empty-list<PdfColumn>
     */
    private function columns(array $headers, array $dates): array
    {
        return array_map(fn (string $header): array => [
            'header' => $header,
            'type' => in_array($header, $dates, true) ? ExportColumnType::Date : ExportColumnType::Text,
        ], $headers);
    }

    /** @return list<string> */
    private function filterLines(): array
    {
        $dated = $this->currentTab() === ProblemFilter::PartsUsed;

        return array_values(array_filter([
            $this->searchFilterLine($this->search),
            $dated && $this->from !== '' ? 'From: '.CarbonImmutable::parse($this->from)->format('M d, Y') : null,
            $dated && $this->to !== '' ? 'To: '.CarbonImmutable::parse($this->to)->format('M d, Y') : null,
            $this->location === '' ? null : 'Office: '.$this->location,
            $this->equipmentTypeId === '' ? null : 'Type: '.(EquipmentTypes::query()->find((int) $this->equipmentTypeId)->name ?? $this->equipmentTypeId),
        ]));
    }
}
