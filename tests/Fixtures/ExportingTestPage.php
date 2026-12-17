<?php

namespace Tests\Fixtures;

use App\Enums\ExportColumnType;
use App\Livewire\Concerns\ExportsTables;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A minimal page that exports a table, so ExportsTables is tested and analysed. */
class ExportingTestPage extends Component
{
    use ExportsTables;

    public function exportPdf(): ?StreamedResponse
    {
        return $this->export('pdf');
    }

    public function exportXlsx(): ?StreamedResponse
    {
        return $this->export('xlsx');
    }

    protected function exportSlug(): string
    {
        return 'test-page';
    }

    protected function exportRowCount(): int
    {
        return 2;
    }

    public function render(): string
    {
        return '<div></div>';
    }

    /**
     * @param  'pdf'|'xlsx'  $format
     */
    private function export(string $format): ?StreamedResponse
    {
        return $this->exportTable($format, fn (): array => [
            'title' => 'Work Log',
            'filters' => [],
            'summary' => [],
            'sections' => [[
                'heading' => null,
                'columns' => [['header' => 'Task', 'type' => ExportColumnType::Text]],
                'rows' => [['=1+1'], ['Replace filter']],
            ]],
        ]);
    }
}
