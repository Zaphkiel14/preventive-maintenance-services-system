<?php

use App\Livewire\ChecklistTemplates\Edit as ChecklistEdit;
use App\Models\ChecklistTemplates;
use App\Models\ChecklistTemplateSections;
use App\Models\Devices;
use App\Models\DocumentTemplates;
use App\Models\MaintenanceLogs;
use App\Models\User;
use App\Services\Documents\ChecklistDocument;
use App\Support\DocumentLogo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo('2026-03-10 08:00:00');
});

/** The PDF of a completed log, fetched through its route. */
function logPdf(MaintenanceLogs $log): string
{
    $response = test()->get(route('maintenance-logs.document', $log))->assertOk();

    expect($response->headers->get('content-type'))->toStartWith('application/pdf');

    return (string) $response->getContent();
}

it('prints the blank seeded form on exactly one page', function () {
    $pdf = app(ChecklistDocument::class)->preview(seededComputerChecklist())->output();
    $text = pdfText($pdf);

    expect(pdfPageCount($pdf))->toBe(1)
        ->and($text)->toContain('SCHISTOSOMIASIS HOSPITAL', 'Palo, Leyte', 'COMPUTER MAINTENANCE CHECKLIST', 'Rev 0', '18 May 2015')
        ->toContain('A. EXTERIOR PHYSICAL COMPONENT', 'B. INTERIOR CPU COMPONENTS', 'C. SOFTWARE COMPONENTS', 'D. UTILITY TOOLS', 'SOFTWARE UTILITY', 'HARDWARE')
        ->toContain('COMPUTER MODEL', 'DATE & TIME FINISHED', 'SD Card Reader', 'has System Image?')
        ->not->toContain('Page 1 of');
});

it('prints a normally filled log on one page with its values, names and saved document settings', function () {
    $log = startDraft(User::factory()->create(['name' => 'Tess Technician', 'position' => 'IT Officer']), desktopWithComputerChecklist(['model' => 'OptiPlex 7090', 'serial_number' => 'SN-AAA-1']));
    $answers = passingAnswers($log);
    $ids = $log->items()->pluck('id', 'label');
    $log->checklistTemplate->documentTemplate->update([
        'entity_name' => 'Another Hospital', 'entity_address' => 'Tacloban City', 'service_line' => 'ICT SERVICE LINE',
    ]);
    $answers[$ids['Monitor / LED Screen']] = ['response' => 'needs_replacement', 'remarks' => 'Cracked panel'];
    $answers[$ids['UTP Cables']] = ['response' => 'not_applicable', 'remarks' => 'Wireless only'];
    completeDraft($log, [
        'form.answers' => $answers,
        'form.fields.'.logField($log, 'COMPUTER NAME')->id => 'PC-BILLING-01',
        'form.verified_by_name' => 'Vera Verifier',
    ]);

    $pdf = logPdf($log);
    $text = pdfText($pdf);

    expect(pdfPageCount($pdf))->toBe(1)
        ->and($text)->toContain('ANOTHER HOSPITAL', 'Tacloban City', 'ICT SERVICE LINE', 'OptiPlex 7090', 'SN-AAA-1', 'PC-BILLING-01')
        ->toContain('Mar 10, 2026 8:00 AM', 'Cracked panel', 'Wireless only', 'NR', 'N/A', '✓', 'Tess Technician', 'IT Officer', 'Vera Verifier');
});

it('prints each checklist with its own template\'s name, address, service line and logo', function () {
    $desktop = seededComputerChecklist();
    $laptop = seededComputerChecklist('laptop');
    $path = DocumentLogo::store($logo = imageBytes(40, 40, 'jpg'));
    $laptop->update(['document_template_id' => DocumentTemplates::factory()->create([
        'entity_name' => 'Second Hospital', 'entity_address' => 'Second City', 'service_line' => 'SECOND SERVICE', 'logo' => $path,
    ])->id]);
    $printed = [];
    View::composer('pdf.computer-maintenance-checklist', function ($view) use (&$printed) {
        $printed[] = $view->getData()['logo'];
    });
    $print = fn (ChecklistTemplates $checklist): string => pdfText(app(ChecklistDocument::class)->preview($checklist->fresh())->output());

    $first = $print($desktop);
    $firstLogo = end($printed);
    $second = $print($laptop);

    expect($first)->toContain('SCHISTOSOMIASIS HOSPITAL', 'Palo, Leyte', 'INFORMATION AND COMMUNICATIONS TECHNOLOGY SERVICE')
        ->not->toContain('SECOND HOSPITAL', 'Second City', 'SECOND SERVICE')
        ->and($second)->toContain('SECOND HOSPITAL', 'Second City', 'SECOND SERVICE')
        ->not->toContain('SCHISTOSOMIASIS HOSPITAL', 'Palo, Leyte')
        ->and($firstLogo)->toBe('data:image/png;base64,'.base64_encode(file_get_contents(public_path('gbtrghsc_logo_print.png'))))
        ->and(end($printed))->toBe('data:image/jpeg;base64,'.base64_encode($logo));
});

it('fits the filled form on one page with the long hospital name of the "New" template', function () {
    $device = desktopWithComputerChecklist();
    $checklist = $device->activeChecklist();
    $checklist->update(['document_template_id' => DocumentTemplates::query()->where('name', 'New')->sole()->id]);
    $log = startDraft(User::factory()->create(), $device);
    completeDraft($log);

    $pdf = logPdf($log);

    // The name may wrap, so compare without spaces.
    expect(pdfPageCount($pdf))->toBe(1)
        ->and(str_replace(' ', '', pdfText($pdf)))->toContain('GOVERNORBENJAMINT.ROMUALDEZGENERALHOSPITALANDSCHISTOSOMIASISCENTER')
        ->and(pdfPageCount(app(ChecklistDocument::class)->preview($checklist->fresh())->output()))->toBe(1);
});

it('keeps an old log on its old template after the checklist changes to another, while template edits reach it', function () {
    $device = desktopWithComputerChecklist();
    $log = startDraft(User::factory()->create(), $device);
    completeDraft($log);
    $legacy = $log->checklistTemplate->documentTemplate;
    $new = DocumentTemplates::query()->where('name', 'New')->sole();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ChecklistEdit::class)->call('open', $log->checklist_template_id)
        ->set('form.document_template_id', $new->id)->call('save')->assertHasNoErrors();

    expect(pdfText(logPdf($log->fresh())))->toContain('SCHISTOSOMIASIS HOSPITAL')->not->toContain('GOVERNOR');

    $legacy->update(['entity_name' => 'Renamed Legacy Hospital']);

    expect(pdfText(logPdf($log->fresh())))->toContain('RENAMED LEGACY HOSPITAL');

    // The next log of the device is on the new version, with the new template.
    $next = startDraft(User::factory()->create(), $device);
    completeDraft($next);
    expect(str_replace(' ', '', pdfText(logPdf($next))))->toContain('GOVERNORBENJAMIN');
});

it('moves many long remarks onto more pages without losing any text', function () {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());
    $answers = passingAnswers($log);
    $number = 0;

    foreach ($answers as $id => $answer) {
        $number++;
        $answers[$id]['remarks'] = "START{$number}X ".str_repeat('long remark text ', 40)."END{$number}X";
    }

    completeDraft($log, ['form.answers' => $answers]);

    $pdf = logPdf($log);
    $text = pdfText($pdf);
    $missing = collect(range(1, 66))->reject(fn (int $n) => str_contains($text, "START{$n}X") && str_contains($text, "END{$n}X"));

    expect(pdfPageCount($pdf))->toBeGreaterThan(1)
        ->and($missing->values()->all())->toBe([])
        ->and($text)->toContain('Page 1 of');
});

it('keeps all the text of a remark typed on very many lines', function () {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());
    $answers = passingAnswers($log);
    $lines = collect(range(1, 140))->map(fn (int $n) => "L{$n}Z")->implode("\n");
    $answers[array_key_first($answers)]['remarks'] = $lines;
    completeDraft($log, ['form.answers' => $answers]);

    $pdf = logPdf($log);
    $text = pdfText($pdf);
    preg_match_all('/L(\d+)Z/', $text, $printed);

    expect(array_values(array_diff(range(1, 140), array_map('intval', $printed[1]))))->toBe([]);

    // A line drawn below the bottom edge of the page is in the file but not on paper.
    expect(pdfLowestTextBaseline($pdf))->toBeGreaterThan(0.0);
});

it('prints an item without a section, and a text answer with the remarks', function () {
    $template = seededComputerChecklist();
    $loose = $template->items()->create(['sort_order' => 100, 'label' => 'Loose extra item', 'response_type' => 'text', 'is_required' => false]);
    $log = startDraft(User::factory()->create(), Devices::factory()->mapped($template->equipmentType)->create());
    $logItem = $log->items()->where('checklist_template_item_id', $loose->id)->sole();
    $answers = passingAnswers($log);
    $answers[$logItem->id] = ['response' => 'Typed answer here', 'remarks' => 'And a remark'];
    completeDraft($log, ['form.answers' => $answers]);

    expect(pdfText(logPdf($log)))->toContain('Loose extra item', 'Typed answer here', 'And a remark');
});

it('never leaves a table header at the foot of a page, and repeats it on the next page', function () {
    $template = ChecklistTemplates::factory()->create(['document_template_id' => DocumentTemplates::factory()]);
    [$first, $second] = collect([1, 2])->map(fn (int $n) => ChecklistTemplateSections::factory()->create([
        'checklist_template_id' => $template->id, 'sort_order' => $n, 'title' => "SECTION{$n}", 'status_heading' => "HEAD{$n}",
    ]))->all();
    $add = fn (ChecklistTemplateSections $section, int $n) => $template->items()->create([
        'section_id' => $section->id, 'sort_order' => $section->sort_order * 1000 + $n,
        'label' => "Row{$section->sort_order}x{$n}", 'response_type' => 'task_done',
    ]);
    foreach (range(1, 30) as $n) {
        $add($second, $n);
    }
    foreach (range(1, 51) as $n) {
        $add($first, $n);
    }

    // Grow the first section one row at a time, so the second one starts at every height near the page end.
    $broken = [];

    foreach (range(52, 66) as $rows) {
        $add($first, $rows);
        $pages = pdfPageTexts(app(ChecklistDocument::class)->preview($template)->output());

        foreach ($pages as $number => $page) {
            foreach ([1, 2] as $section) {
                $hasRows = str_contains($page, "Row{$section}x");
                $hasHeader = str_contains($page, "HEAD{$section}");

                if ($hasRows !== $hasHeader || ($hasRows && strpos($page, "HEAD{$section}") > strpos($page, "Row{$section}x"))) {
                    $broken[] = "{$rows} rows: page ".($number + 1).", section {$section}";
                }
            }
        }
    }

    expect($broken)->toBe([]);
});

/**
 * The drawn text of each page, in page order.
 *
 * @return list<string>
 */
function pdfPageTexts(string $pdf): array
{
    preg_match_all('/stream\n(.*?)\nendstream/s', $pdf, $streams);
    $pages = [];

    foreach ($streams[0] as $stream) {
        $text = pdfText($stream);

        if (str_contains($text, 'Row') || str_contains($text, 'HEAD')) {
            $pages[] = $text;
        }
    }

    return $pages;
}

/** The lowest baseline, in points from the bottom of the page, at which any text is placed. */
function pdfLowestTextBaseline(string $pdf): float
{
    preg_match_all('/stream\n(.*?)\nendstream/s', $pdf, $streams);
    $lowest = INF;

    foreach ($streams[1] as $stream) {
        $content = @gzuncompress($stream);
        preg_match_all('/\bBT\s+(-?[\d.]+)\s+(-?[\d.]+)\s+Td\b/', $content === false ? $stream : $content, $positions);

        foreach ($positions[2] as $y) {
            $lowest = min($lowest, (float) $y);
        }
    }

    return $lowest;
}
