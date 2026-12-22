<?php

namespace App\Services\Documents;

use App\Enums\ChecklistAnswer;
use App\Enums\ChecklistFieldSource;
use App\Enums\ChecklistResponseType;
use App\Enums\PrintColumn;
use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
use App\Models\ChecklistTemplateSections;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use App\Support\PdfLimits;
use App\Support\PdfPageNumbers;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Support\Collection;

/**
 * Builds the printed checklist of a maintenance log, or a blank preview of a checklist, as an A4 portrait PDF. The
 * one-page two-column layout is used when everything fits; otherwise the full-width stacked layout, which can continue
 * onto further pages.
 *
 * @phpstan-type DocumentItem array{number: ?int, label: string, is_sub_item: bool, symbol: string, remarks: string}
 * @phpstan-type DocumentSection array{title: string, subtitle: ?string, item_heading: ?string, status_heading: string, remarks_heading: string, print_column: string, items: list<DocumentItem>}
 * @phpstan-type DocumentField array{label: string, value: string}
 * @phpstan-type DocumentPerson array{name: string, position: string}
 */
class ChecklistDocument
{
    private const DATE_TIME = 'M j, Y g:i A';

    /** The log must belong to a checklist with a document template. */
    public function forLog(MaintenanceLogs $log): DomPdf
    {
        $log->loadMissing(['checklistTemplate', 'fields', 'items.checklistTemplateItem.section']);
        $template = $log->checklistTemplate;
        abort_if($template?->documentTemplate === null, 404);

        $fields = $log->fields->map(fn ($field): array => [
            'column' => $field->print_column,
            'label' => $field->label,
            'value' => match ($field->source) {
                ChecklistFieldSource::StartedAt => $log->started_at?->format(self::DATE_TIME) ?? '',
                ChecklistFieldSource::FinishedAt => $log->performed_at?->format(self::DATE_TIME) ?? '',
                default => $field->value ?? '',
            },
        ]);

        $sections = $log->itemGroups()->map(fn (array $group): array => $this->section(
            $group['section'],
            array_values($group['items']->map(fn (MaintenanceLogItems $item): array => $this->logItem($item))->all()),
        ))->all();

        return $this->render($template, $fields->toBase(), array_values($sections),
            ['name' => $log->conducted_by_name ?? '', 'position' => $log->conducted_by_position ?? ''],
            ['name' => $log->verified_by_name ?? '', 'position' => $log->verified_by_position ?? ''],
        );
    }

    /** A blank copy of the checklist, with nothing filled in. */
    public function preview(ChecklistTemplates $template): DomPdf
    {
        abort_if($template->documentTemplate === null, 404);

        $fields = $template->fields()->get()->toBase()->map(fn ($field): array => [
            'column' => $field->print_column, 'label' => $field->label, 'value' => '',
        ]);

        $items = $template->items()->get();
        $blank = fn (Collection $rows): array => array_values($rows->map(fn (ChecklistTemplateItems $item): array => [
            'label' => $item->label, 'is_sub_item' => $item->is_sub_item, 'symbol' => '', 'remarks' => '',
        ])->all());

        $sections = [];
        $loose = $items->toBase()->whereNull('section_id');

        if ($loose->isNotEmpty()) {
            $sections[] = $this->section(null, $blank($loose));
        }

        foreach ($template->sections()->get() as $section) {
            $sections[] = $this->section($section, $blank($items->toBase()->where('section_id', $section->id)));
        }

        $nobody = ['name' => '', 'position' => ''];

        return $this->render($template, $fields, $sections, $nobody, $nobody);
    }

    /**
     * @return array{label: string, is_sub_item: bool, symbol: string, remarks: string}
     */
    private function logItem(MaintenanceLogItems $item): array
    {
        $response = $item->response ?? '';
        $remarks = $item->remarks ?? '';
        $symbol = $response;

        if ($item->response_type->hasChoices()) {
            $symbol = ChecklistAnswer::tryFrom($response)?->symbol() ?? '';
        } elseif ($item->response_type === ChecklistResponseType::Text) {
            // Typed text is too long for the status column, so it prints with the remarks.
            $symbol = '';
            $remarks = implode("\n", array_filter([$response, $remarks], fn (string $line): bool => $line !== ''));
        }

        return [
            'label' => $item->label,
            'is_sub_item' => (bool) $item->checklistTemplateItem?->is_sub_item,
            'symbol' => $symbol,
            'remarks' => $remarks,
        ];
    }

    /**
     * Number the main items from 1 in each section; sub-items have no number.
     *
     * @param  list<array{label: string, is_sub_item: bool, symbol: string, remarks: string}>  $items
     * @return DocumentSection
     */
    private function section(?ChecklistTemplateSections $section, array $items): array
    {
        $number = 0;

        return [
            'title' => $section->title ?? '',
            'subtitle' => $section?->subtitle,
            'item_heading' => $section?->item_heading,
            'status_heading' => $section->status_heading ?? 'STATUS',
            'remarks_heading' => $section->remarks_heading ?? 'REMARKS',
            'print_column' => ($section->print_column ?? PrintColumn::Left)->value,
            'items' => array_map(function (array $item) use (&$number): array {
                return ['number' => $item['is_sub_item'] ? null : ++$number, ...$item];
            }, $items),
        ];
    }

    /**
     * @param  Collection<int, array{column: PrintColumn, label: string, value: string}>  $fields
     * @param  list<DocumentSection>  $sections
     * @param  DocumentPerson  $conductedBy
     * @param  DocumentPerson  $verifiedBy
     */
    private function render(ChecklistTemplates $template, Collection $fields, array $sections, array $conductedBy, array $verifiedBy): DomPdf
    {
        PdfLimits::raise();

        $document = $template->documentTemplate ?? abort(404);
        $column = fn (PrintColumn $side): array => $fields->where('column', $side)
            ->map(fn (array $field): array => ['label' => $field['label'], 'value' => $field['value']])
            ->values()->all();

        $data = [
            'entity' => $document->entity_name,
            'address' => $document->entity_address ?? '',
            'serviceLine' => $document->service_line ?? '',
            'logo' => $document->logoDataUri(),
            'title' => $template->document_title ?? $template->name,
            'revision' => array_values(array_filter(
                array_map('trim', preg_split('/\R/', (string) $template->document_revision) ?: []),
                fn (string $line): bool => $line !== '',
            )),
            'fields' => ['left' => $column(PrintColumn::Left), 'right' => $column(PrintColumn::Right)],
            'sections' => $sections,
            'conductedBy' => $conductedBy,
            'verifiedBy' => $verifiedBy,
            'legend' => [
                ['symbol' => ChecklistAnswer::Functional->symbol(), 'label' => 'FUNCTIONAL'],
                ['symbol' => ChecklistAnswer::NonFunctional->symbol(), 'label' => 'NON-FUNCTIONAL'],
                ['symbol' => ChecklistAnswer::NeedsReplacement->symbol(), 'label' => 'NEEDS REPLACEMENT'],
                ['symbol' => ChecklistAnswer::NotApplicable->symbol(), 'label' => 'NOT APPLICABLE'],
            ],
        ];

        $onePage = Pdf::loadView($document->body->view(), [...$data, 'stacked' => false])->setPaper('a4', 'portrait');
        $onePage->render();

        if ($onePage->getDomPDF()->getCanvas()->get_page_count() === 1) {
            return $onePage;
        }

        return PdfPageNumbers::add(Pdf::loadView($document->body->view(), [...$data, 'stacked' => true])->setPaper('a4', 'portrait'));
    }
}
