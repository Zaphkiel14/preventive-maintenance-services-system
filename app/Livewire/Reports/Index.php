<?php

namespace App\Livewire\Reports;

use App\Enums\ExportColumnType;
use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceLogStatus;
use App\Livewire\Concerns\ExportsTables;
use App\Livewire\Concerns\FiltersByOfficeAndType;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Services\Exports\TablePdf;
use App\Services\MaintenanceReport;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The maintenance report for a month or up to twelve, for anyone signed in; see MaintenanceReport for the rules.
 *
 * @phpstan-import-type PdfSection from TablePdf
 * @phpstan-import-type Report from MaintenanceReport
 * @phpstan-import-type Figures from MaintenanceReport
 *
 * @property-read Report $report
 */
#[Title('Reports')]
class Index extends Component
{
    use ExportsTables;
    use FiltersByOfficeAndType;

    private const MAX_MONTHS = 12;

    /** The first month (Y-m). */
    #[Url]
    public string $from = '';

    /** The last month (Y-m). */
    #[Url]
    public string $to = '';

    public function mount(): void
    {
        $this->sanitizeFilters();
    }

    public function updated(string $property): void
    {
        $this->sanitizeFilters($property);
        unset($this->report);
    }

    public function clearFilters(): void
    {
        $this->reset('from', 'to', 'location', 'equipmentTypeId');
        $this->sanitizeFilters();
        unset($this->report);
    }

    /**
     * @return Report
     */
    #[Computed]
    public function report(): array
    {
        return app(MaintenanceReport::class)->build($this->firstOf($this->from), $this->firstOf($this->to), $this->location, $this->equipmentTypeId);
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
        $report = $this->report;

        return 1 + count($report['months']) + count($report['offices']) + count($report['types']) + count($report['technicians']);
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function recordsUrl(array $filters): string
    {
        return route('maintenance-logs.index', array_filter([
            'from' => $this->firstOf($this->from)->toDateString(),
            'to' => $this->firstOf($this->to)->endOfMonth()->toDateString(),
            'status' => MaintenanceLogStatus::Completed->value,
            'location' => $this->location,
            'equipmentTypeId' => $this->equipmentTypeId,
            ...$filters,
        ], fn (string $value): bool => $value !== ''));
    }

    /** A month typed into the address may be anything: unusable ones become this month, and the range stays in order. */
    private function sanitizeFilters(string $changed = ''): void
    {
        $this->from = $this->validMonth($this->from);
        $this->to = $this->validMonth($this->to);

        if ($this->from > $this->to) {
            [$this->from, $this->to] = [$this->to, $this->from];
            // The month just chosen is now at the other end.
            $changed = match ($changed) {
                'from' => 'to',
                'to' => 'from',
                default => $changed,
            };
        }

        // At most twelve months: the end just chosen stays and the other follows.
        $months = self::MAX_MONTHS - 1;

        if ($this->firstOf($this->from)->addMonths($months)->lessThan($this->firstOf($this->to))) {
            if ($changed === 'from') {
                $this->to = $this->firstOf($this->from)->addMonths($months)->format('Y-m');
            } else {
                $this->from = $this->firstOf($this->to)->subMonths($months)->format('Y-m');
            }
        }

        $this->equipmentTypeId = ctype_digit($this->equipmentTypeId) ? $this->equipmentTypeId : '';
    }

    private function validMonth(string $month): string
    {
        return preg_match('/^(19|20)\d{2}-(0[1-9]|1[0-2])$/', $month) === 1 ? $month : CarbonImmutable::today()->format('Y-m');
    }

    private function firstOf(string $month): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validMonth($month).'-01')->startOfDay();
    }

    /**
     * @param  'pdf'|'xlsx'  $format
     */
    private function exportFiltered(string $format): ?StreamedResponse
    {
        return $this->exportTable($format, function (): array {
            $report = $this->report;
            $sections = [$this->section('Overview', 'Period', [['All', $report['totals']]])];

            if ($report['months'] !== []) {
                $sections[] = $this->section('By month', 'Month', array_map(fn (array $row): array => [$this->firstOf($row['month'])->format('F Y'), $row], $report['months']));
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

            return [
                'title' => 'Maintenance Report',
                'filters' => $this->filterLines(),
                'summary' => [
                    'Follow-ups' => number_format($report['follow_ups']),
                    'Completed without a due date' => number_format($report['unscheduled']),
                ],
                'sections' => $sections,
            ];
        });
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
        $from = $this->firstOf($this->from)->format('F Y');
        $to = $this->firstOf($this->to)->format('F Y');

        return array_values(array_filter([
            $from === $to ? "Month: {$from}" : "Months: {$from} to {$to}",
            $this->location === '' ? null : 'Office: '.$this->location,
            $this->equipmentTypeId === '' ? null : 'Type: '.(EquipmentTypes::query()->find((int) $this->equipmentTypeId)->name ?? $this->equipmentTypeId),
            'Office and type are each device\'s current ones',
        ]));
    }
}
