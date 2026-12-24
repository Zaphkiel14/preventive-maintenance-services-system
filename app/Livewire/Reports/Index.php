<?php

namespace App\Livewire\Reports;

use App\Enums\CoverageStatus;
use App\Enums\ExportColumnType;
use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceLogStatus;
use App\Enums\MaintenanceWorkFilter;
use App\Livewire\Concerns\ExportsTables;
use App\Livewire\Concerns\FiltersByOfficeAndType;
use App\Livewire\Concerns\PaginatesTables;
use App\Livewire\Concerns\SortsTable;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Services\EquipmentCoverage;
use App\Services\Exports\TablePdf;
use App\Services\MaintenanceReport;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Equipment coverage, coming maintenance and progress for a range of days, for anyone signed in; see EquipmentCoverage
 * and MaintenanceReport for the rules.
 *
 * @phpstan-import-type PdfSection from TablePdf
 * @phpstan-import-type Report from MaintenanceReport
 * @phpstan-import-type Figures from MaintenanceReport
 * @phpstan-import-type TechnicianFigures from MaintenanceReport
 * @phpstan-import-type Comparison from MaintenanceReport
 * @phpstan-import-type Coverage from EquipmentCoverage
 * @phpstan-import-type CoverageFigures from EquipmentCoverage
 * @phpstan-import-type CoverageOffice from EquipmentCoverage
 * @phpstan-import-type CoverageType from EquipmentCoverage
 * @phpstan-import-type Upcoming from EquipmentCoverage
 *
 * @property-read Report $report
 * @property-read Coverage $coverage
 * @property-read Upcoming $upcoming
 * @property-read Comparison|null $comparison
 * @property-read array<int, int> $servicedIds
 */
#[Title('Reports')]
class Index extends Component
{
    use ExportsTables;
    use FiltersByOfficeAndType;
    use PaginatesTables;
    use SortsTable;

    private const MAX_MONTHS = 12;

    private const UPCOMING_DAYS = ['30', '60', '90'];

    /** Which view is shown, one of tabs(). */
    #[Url]
    public string $tab = 'overview';

    /** The first day (Y-m-d). */
    #[Url]
    public string $from = '';

    /** The last day (Y-m-d). */
    #[Url]
    public string $to = '';

    /** How far ahead "coming up" looks: '30', '60', '90' or 'custom'. */
    #[Url]
    public string $upcomingDays = '30';

    /** The last day of a custom "coming up" period (Y-m-d), else ''. */
    #[Url]
    public string $upcomingUntil = '';

    /** Searches the by-office table. */
    public string $officeSearch = '';

    public string $sortBy = '';

    public string $sortDirection = 'asc';

    public function mount(): void
    {
        $this->sanitizeFilters();
    }

    public function updated(string $property): void
    {
        $this->sanitizeFilters($property);
        $this->forgetFigures();

        if (in_array($property, ['from', 'to', 'location', 'equipmentTypeId', 'upcomingDays', 'upcomingUntil', 'officeSearch', 'sortBy', 'sortDirection'], true)) {
            $this->resetBreakdownPages();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('from', 'to', 'location', 'equipmentTypeId', 'upcomingDays', 'upcomingUntil', 'officeSearch', 'sortBy', 'sortDirection');
        $this->sanitizeFilters();
        $this->forgetFigures();
        $this->resetBreakdownPages();
    }

    /** Sets the dates to one of presets(); anything else is ignored. */
    public function applyPreset(string $preset): void
    {
        $range = $this->presetRange($preset);

        if ($range === null) {
            return;
        }

        [$this->from, $this->to] = $range;
        $this->forgetFigures();
        $this->resetBreakdownPages();
    }

    /** @return array<string, string> */
    public function tabs(): array
    {
        return [
            'overview' => __('Overview'),
            'offices' => __('By office'),
            'types' => __('By equipment type'),
            'upcoming' => __('Due work'),
            'technicians' => __('By technician'),
        ];
    }

    /** @return array<string, string> */
    public function presets(): array
    {
        return [
            'this_month' => __('This month'),
            'this_quarter' => __('This quarter'),
            'this_year' => __('This year'),
            'last_12_months' => __('Last 12 months'),
        ];
    }

    /** The preset whose dates are chosen, if any. */
    public function activePreset(): ?string
    {
        foreach (array_keys($this->presets()) as $preset) {
            if ($this->presetRange($preset) === [$this->from, $this->to]) {
                return $preset;
            }
        }

        return null;
    }

    /** @return array<string, string> */
    public function sortOptions(): array
    {
        return [
            'office' => __('Office'),
            'total' => __('Equipment'),
            'serviced' => __('Serviced'),
            'never_serviced' => __('Never serviced'),
            'overdue' => __('Overdue'),
            'percent' => __('% serviced'),
        ];
    }

    /**
     * @return Coverage
     */
    #[Computed]
    public function coverage(): array
    {
        return app(EquipmentCoverage::class)->build($this->day($this->from), $this->day($this->to), $this->location, $this->equipmentTypeId);
    }

    /**
     * One page of the searched and sorted by-office table; `coverage` holds all of it. Until a column is chosen: least
     * serviced first, then the largest office.
     *
     * @return LengthAwarePaginator<int, CoverageOffice>
     */
    #[Computed]
    public function officeRows(): LengthAwarePaginator
    {
        $search = mb_strtolower(trim($this->officeSearch));
        $column = $this->sortColumn();
        $sign = $this->sortDirection() === 'desc' ? -1 : 1;

        $offices = array_values(array_filter($this->coverage['offices'], fn (array $row): bool => $search === '' || str_contains(mb_strtolower($row['office']), $search)));

        usort($offices, fn (array $a, array $b): int => match ($column) {
            null => [$a['percent'], $b['total']] <=> [$b['percent'], $a['total']],
            'office' => 0,
            default => $sign * ($a[$column] <=> $b[$column]),
        } ?: ($column === 'office' ? $sign : 1) * strnatcasecmp($a['office'], $b['office']));

        return $this->pageOfItems(collect($offices), 'officePage');
    }

    /**
     * Every equipment type with equipment, by name.
     *
     * @return list<CoverageType>
     */
    #[Computed]
    public function typeRows(): array
    {
        return $this->coverage['types'];
    }

    /**
     * One page of the chosen office's equipment; empty without an office. Loaded: equipmentType,
     * itemTypeMapping.equipmentType and latestScheduledLog.
     *
     * @return LengthAwarePaginator<int, Devices>
     */
    #[Computed]
    public function units(): LengthAwarePaginator
    {
        $query = $this->location === ''
            ? Devices::query()->whereRaw('1 = 0')
            : app(EquipmentCoverage::class)->units($this->location, $this->equipmentTypeId);

        return $this->pageOf($query, 'unitPage');
    }

    /** Costs one query for the whole page, not one per row. */
    public function coverageStatus(Devices $device): CoverageStatus
    {
        return match (true) {
            isset($this->servicedIds[$device->id]) => CoverageStatus::Serviced,
            ! $device->isNeverServiced() => CoverageStatus::ServicedOtherTime,
            default => CoverageStatus::NeverServiced,
        };
    }

    /**
     * @return Upcoming
     */
    #[Computed]
    public function upcoming(): array
    {
        return app(EquipmentCoverage::class)->upcoming($this->upcomingEnd(), $this->location, $this->equipmentTypeId);
    }

    /**
     * The five longest overdue units. Loaded as for units().
     *
     * @return Collection<int, Devices>
     */
    #[Computed]
    public function attention(): Collection
    {
        return app(EquipmentCoverage::class)->longestOverdue($this->location, $this->equipmentTypeId);
    }

    /**
     * @return Report
     */
    #[Computed]
    public function report(): array
    {
        return app(MaintenanceReport::class)->build($this->day($this->from), $this->day($this->to), $this->location, $this->equipmentTypeId);
    }

    /**
     * Null when the dates start after today; see MaintenanceReport::comparison().
     *
     * @return Comparison|null
     */
    #[Computed]
    public function comparison(): ?array
    {
        return app(MaintenanceReport::class)->comparison($this->day($this->from), $this->day($this->to), $this->location, $this->equipmentTypeId);
    }

    /**
     * @return LengthAwarePaginator<int, TechnicianFigures>
     */
    #[Computed]
    public function technicianRows(): LengthAwarePaginator
    {
        return $this->pageOfItems(collect($this->report['technicians']), 'technicianPage');
    }

    /**
     * The offices with equipment on the work list or with records.
     *
     * @return list<string>
     */
    #[Computed]
    public function locations(): array
    {
        return array_values(Devices::query()->withTrashed()
            ->where(fn ($query) => $query->whereIn('id', Devices::query()->workList()->select('devices.id'))->orWhereIn('id', MaintenanceLogs::query()->select('device_id')))
            ->whereNotNull('location')->where('location', '!=', '')->distinct()->orderBy('location')
            ->pluck('location')->map(fn (mixed $location): string => (string) $location)->all());
    }

    /**
     * The work list showing the units behind an overdue or never serviced figure. $office and $typeId narrow it to a
     * row; null keeps the page's filter. Null for any other status, and for the "No office recorded" row, which the
     * list cannot filter.
     */
    public function unitsUrl(string $status, ?string $office = null, ?int $typeId = null): ?string
    {
        if ($office === '' || ! in_array($status, [MaintenanceWorkFilter::Overdue->value, MaintenanceWorkFilter::NeverServiced->value], true)) {
            return null;
        }

        return route('maintenance.index', array_filter([
            'status' => $status,
            'location' => $office ?? $this->location,
            'equipmentTypeId' => (string) ($typeId ?? $this->equipmentTypeId),
        ], fn (string $value): bool => $value !== ''));
    }

    /** The records behind the follow-up count: follow-ups finished in the range. */
    public function followUpsUrl(): string
    {
        return $this->recordsUrl(['kind' => MaintenanceKind::FollowUp->value]);
    }

    /** A technician's completed records dated in the range. */
    public function technicianUrl(int $userId): string
    {
        return $this->recordsUrl(['technician' => (string) $userId]);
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
        return view('livewire.reports.index');
    }

    protected function exportSlug(): string
    {
        return 'maintenance-report';
    }

    protected function exportRowCount(): int
    {
        $this->sanitizeFilters();
        $coverage = $this->coverage;
        $report = $this->report;
        $units = $this->location === '' ? 0 : $coverage['totals']['total'];

        // The two overview rows: all equipment, and all scheduled work.
        return 2 + count($coverage['types']) + count($coverage['offices']) + count($this->upcomingRows())
            + count($report['months']) + count($report['offices']) + count($report['types']) + count($report['technicians']) + $units;
    }

    protected function afterSort(): void
    {
        $this->resetPage('officePage');
        unset($this->officeRows);
    }

    private function forgetFigures(): void
    {
        unset($this->coverage, $this->officeRows, $this->typeRows, $this->units, $this->servicedIds);
        unset($this->upcoming, $this->attention, $this->report, $this->comparison, $this->technicianRows);
    }

    private function resetBreakdownPages(): void
    {
        foreach (['officePage', 'unitPage', 'technicianPage'] as $pageName) {
            $this->resetPage($pageName);
        }
    }

    /**
     * @return array<int, int>
     */
    #[Computed]
    protected function servicedIds(): array
    {
        return app(EquipmentCoverage::class)->servicedIds($this->day($this->from), $this->day($this->to), $this->location, $this->equipmentTypeId);
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function recordsUrl(array $filters): string
    {
        return route('maintenance-logs.index', array_filter([
            'from' => $this->day($this->from)->toDateString(),
            'to' => $this->day($this->to)->toDateString(),
            'status' => MaintenanceLogStatus::Completed->value,
            'location' => $this->location,
            'equipmentTypeId' => $this->equipmentTypeId,
            ...$filters,
        ], fn (string $value): bool => $value !== ''));
    }

    /** Every property is client-writable: unusable values become the defaults, and the range stays in order. */
    private function sanitizeFilters(string $changed = ''): void
    {
        $today = CarbonImmutable::today();
        $this->from = $this->validDay($this->from) ?? $this->monthDay($this->from, false) ?? $today->startOfQuarter()->toDateString();
        $this->to = $this->validDay($this->to) ?? $this->monthDay($this->to, true) ?? $today->endOfQuarter()->toDateString();

        if ($this->from > $this->to) {
            [$this->from, $this->to] = [$this->to, $this->from];
            // The date just chosen is now at the other end.
            $changed = match ($changed) {
                'from' => 'to',
                'to' => 'from',
                default => $changed,
            };
        }

        // At most twelve months: the end just chosen stays and the other follows.
        if ($this->day($this->to)->greaterThan($this->day($this->from)->addMonthsNoOverflow(self::MAX_MONTHS)->subDay())) {
            if ($changed === 'from') {
                $this->to = $this->day($this->from)->addMonthsNoOverflow(self::MAX_MONTHS)->subDay()->toDateString();
            } else {
                $this->from = $this->day($this->to)->subMonthsNoOverflow(self::MAX_MONTHS)->addDay()->toDateString();
            }
        }

        $this->sanitizeUpcoming();
        $this->equipmentTypeId = ctype_digit($this->equipmentTypeId) ? $this->equipmentTypeId : '';
        $this->tab = array_key_exists($this->tab, $this->tabs()) ? $this->tab : 'overview';
    }

    private function sanitizeUpcoming(): void
    {
        $today = CarbonImmutable::today();

        if ($this->upcomingDays === 'custom') {
            // Just switched to custom: offer a date to start from.
            if ($this->upcomingUntil === '') {
                $this->upcomingUntil = $today->addDays(30)->toDateString();
            }

            $until = $this->validDay($this->upcomingUntil);

            if ($until !== null && $until >= $today->toDateString()) {
                $this->upcomingUntil = min($until, $today->addMonthsNoOverflow(self::MAX_MONTHS)->toDateString());

                return;
            }
        }

        $this->upcomingDays = in_array($this->upcomingDays, self::UPCOMING_DAYS, true) ? $this->upcomingDays : '30';
        $this->upcomingUntil = '';
    }

    private function upcomingEnd(): CarbonImmutable
    {
        $until = $this->upcomingDays === 'custom' ? $this->validDay($this->upcomingUntil) : null;

        return $until === null
            ? CarbonImmutable::today()->addDays(in_array($this->upcomingDays, self::UPCOMING_DAYS, true) ? (int) $this->upcomingDays : 30)
            : $this->day($until);
    }

    /** The value if it is a real Y-m-d date from 1900 to 2099, else null. */
    private function validDay(string $value): ?string
    {
        if (preg_match('/^((?:19|20)\d{2})-(\d{2})-(\d{2})$/D', $value, $parts) !== 1) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : null;
    }

    /** An old Y-m address value as that month's first or last day, else null. */
    private function monthDay(string $value, bool $last): ?string
    {
        $first = $this->validDay($value.'-01');

        if ($first === null) {
            return null;
        }

        return $last ? $this->day($first)->endOfMonth()->toDateString() : $first;
    }

    /** A date that sanitizeFilters() has already passed. */
    private function day(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validDay($date) ?? 'today')->startOfDay();
    }

    /** @return array{0: string, 1: string}|null */
    private function presetRange(string $preset): ?array
    {
        $today = CarbonImmutable::today();
        $range = match ($preset) {
            'this_month' => [$today->startOfMonth(), $today->endOfMonth()],
            'this_quarter' => [$today->startOfQuarter(), $today->endOfQuarter()],
            'this_year' => [$today->startOfYear(), $today->endOfYear()],
            'last_12_months' => [$today->subMonthsNoOverflow(self::MAX_MONTHS)->addDay(), $today],
            default => null,
        };

        return $range === null ? null : [$range[0]->toDateString(), $range[1]->toDateString()];
    }

    /**
     * @return list<array{0: string, 1: string, 2: int}> week, equipment type, maintenance due
     */
    private function upcomingRows(): array
    {
        $names = array_column($this->upcoming['types'], 'type', 'id');
        $rows = [];

        foreach ($this->upcoming['weeks'] as $week) {
            foreach ($names as $id => $name) {
                if (isset($week['types'][$id])) {
                    $rows[] = [$this->day($week['week'])->format('M d, Y'), (string) $name, $week['types'][$id]];
                }
            }
        }

        return $rows;
    }

    /**
     * @param  'pdf'|'xlsx'  $format
     */
    private function exportFiltered(string $format): ?StreamedResponse
    {
        return $this->exportTable($format, function (): array {
            $coverage = $this->coverage;
            $report = $this->report;
            $comparison = $this->comparison;

            $sections = [
                $this->coverageSection('Overview', 'Equipment', [['All equipment', $coverage['totals']]]),
                $this->coverageSection('Equipment by type', 'Equipment Type', array_map(fn (array $row): array => [$row['type'], $row], $coverage['types'])),
                $this->coverageSection('Equipment by office', 'Office', array_map(fn (array $row): array => [$row['office'], $row], $coverage['offices'])),
                [
                    'heading' => 'Coming up by week',
                    'columns' => [
                        ['header' => 'Week of', 'type' => ExportColumnType::Text],
                        ['header' => 'Equipment Type', 'type' => ExportColumnType::Text],
                        ['header' => 'Maintenance Due', 'type' => ExportColumnType::Integer],
                    ],
                    'rows' => $this->upcomingRows(),
                ],
                $this->section('Scheduled work', 'Period', [['All', $report['totals']]]),
            ];

            if ($report['months'] !== []) {
                $sections[] = $this->section('By month', 'Month', array_map(fn (array $row): array => [$this->day($row['month'].'-01')->format('F Y'), $row], $report['months']));
            }

            $sections[] = $this->section('By office', 'Office', array_map(fn (array $row): array => [$row['office'], $row], $report['offices']));
            $sections[] = $this->section('By equipment type', 'Equipment Type', array_map(fn (array $row): array => [$row['type'], $row], $report['types']));
            $sections[] = [
                'heading' => 'By technician',
                'columns' => [
                    ['header' => 'Technician', 'type' => ExportColumnType::Text],
                    ['header' => 'Done on Time', 'type' => ExportColumnType::Integer],
                    ['header' => 'Done Late', 'type' => ExportColumnType::Integer],
                    ['header' => 'Follow-ups', 'type' => ExportColumnType::Integer],
                ],
                'rows' => array_map(fn (array $row): array => [$row['name'], $row['on_time'], $row['late'], $row['follow_ups']], $report['technicians']),
            ];

            if ($this->location !== '') {
                $sections[] = $this->unitSection();
            }

            return [
                'title' => 'Maintenance Report',
                'filters' => $this->filterLines(),
                'summary' => [
                    'Read-only units (not counted)' => number_format($coverage['read_only']),
                    'Units not ready (not counted)' => number_format($coverage['not_ready']),
                    ...($comparison === null ? [] : [
                        'Scheduled work done' => number_format($comparison['done']).' ('.($comparison['done_change'] > 0 ? '+' : '').number_format($comparison['done_change'])
                            .' against '.$this->day($comparison['from'])->format('M d, Y').' to '.$this->day($comparison['to'])->format('M d, Y').')',
                    ]),
                    'Follow-ups' => number_format($report['follow_ups']),
                    'Completed without a due date' => number_format($report['unscheduled']),
                ],
                'sections' => $sections,
            ];
        });
    }

    /**
     * @param  list<array{0: string, 1: CoverageFigures}>  $rows
     * @return PdfSection
     */
    private function coverageSection(string $heading, string $label, array $rows): array
    {
        return [
            'heading' => $heading,
            'columns' => [
                ['header' => $label, 'type' => ExportColumnType::Text],
                ['header' => 'Equipment', 'type' => ExportColumnType::Integer],
                ['header' => 'Serviced', 'type' => ExportColumnType::Integer],
                ['header' => 'Serviced at Another Time', 'type' => ExportColumnType::Integer],
                ['header' => 'Never Serviced', 'type' => ExportColumnType::Integer],
                ['header' => 'Overdue', 'type' => ExportColumnType::Integer],
                ['header' => 'Serviced %', 'type' => ExportColumnType::Decimal],
            ],
            'rows' => array_map(fn (array $row): array => [
                $row[0], $row[1]['total'], $row[1]['serviced'], $row[1]['other_time'], $row[1]['never_serviced'], $row[1]['overdue'], $row[1]['percent'],
            ], $rows),
        ];
    }

    /**
     * @return PdfSection
     */
    private function unitSection(): array
    {
        $units = app(EquipmentCoverage::class)->units($this->location, $this->equipmentTypeId)->get();

        return [
            'heading' => 'Units',
            'columns' => [
                ['header' => 'Device', 'type' => ExportColumnType::Text],
                ['header' => 'Property Number', 'type' => ExportColumnType::Text],
                ['header' => 'Serial Number', 'type' => ExportColumnType::Text],
                ['header' => 'Custodian', 'type' => ExportColumnType::Text],
                ['header' => 'Equipment Type', 'type' => ExportColumnType::Text],
                ['header' => 'Status', 'type' => ExportColumnType::Text],
                ['header' => 'Last Serviced', 'type' => ExportColumnType::Date],
                ['header' => 'Next Due', 'type' => ExportColumnType::Date],
            ],
            'rows' => array_values($units->map(fn (Devices $device): array => [
                $device->description ?: $device->brandAndModel(),
                $device->property_number,
                $device->serial_number,
                $device->custodian_name,
                $device->resolvedEquipmentType()?->name,
                $this->coverageStatus($device)->label(),
                $device->latestScheduledLog?->performed_at,
                $device->next_maintenance_due_on,
            ])->all()),
        ];
    }

    /**
     * @param  list<array{0: string, 1: Figures}>  $rows
     * @return PdfSection
     */
    private function section(string $heading, string $label, array $rows): array
    {
        return [
            'heading' => $heading,
            'columns' => [
                ['header' => $label, 'type' => ExportColumnType::Text],
                ['header' => 'Due', 'type' => ExportColumnType::Integer],
                ['header' => 'On Time', 'type' => ExportColumnType::Integer],
                ['header' => 'Late', 'type' => ExportColumnType::Integer],
                ['header' => 'Not Done', 'type' => ExportColumnType::Integer],
                ['header' => 'Still to Come', 'type' => ExportColumnType::Integer],
                ['header' => 'Completion %', 'type' => ExportColumnType::Decimal],
                ['header' => 'On Time %', 'type' => ExportColumnType::Decimal],
            ],
            'rows' => array_map(fn (array $row): array => [
                $row[0], $row[1]['due'], $row[1]['on_time'], $row[1]['late'], $row[1]['not_done'], $row[1]['to_come'],
                $row[1]['completion_rate'], $row[1]['on_time_rate'],
            ], $rows),
        ];
    }

    /** @return list<string> */
    private function filterLines(): array
    {
        $from = $this->day($this->from)->format('M d, Y');
        $to = $this->day($this->to)->format('M d, Y');

        return array_values(array_filter([
            "Dates: {$from} to {$to}",
            'Coming up: to '.$this->upcomingEnd()->format('M d, Y'),
            $this->location === '' ? null : 'Office: '.$this->location,
            $this->equipmentTypeId === '' ? null : 'Type: '.(EquipmentTypes::query()->find((int) $this->equipmentTypeId)->name ?? $this->equipmentTypeId),
            'Office and type are each device\'s current ones',
        ]));
    }
}
