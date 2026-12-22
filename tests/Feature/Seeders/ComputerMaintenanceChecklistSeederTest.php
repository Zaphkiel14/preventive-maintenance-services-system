<?php

use App\Enums\ChecklistFieldSource;
use App\Enums\ChecklistResponseType;
use App\Enums\PrintColumn;
use App\Models\ChecklistTemplates;
use App\Models\DocumentTemplates;
use App\Models\EquipmentTypes;
use Database\Seeders\ComputerMaintenanceChecklistSeeder;
use Database\Seeders\EquipmentTypesSeeder;

it('adds the checklist to desktops and laptops with the exact sections and counts', function (string $code) {
    $template = seededComputerChecklist($code);
    $sections = $template->sections()->with('items')->get();

    expect($template->name)->toBe('Computer Maintenance Checklist')
        ->and($template->documentTemplate->name)->toBe('Legacy')
        ->and($template->is_active)->toBeTrue()
        ->and($template->document_title)->toBe('COMPUTER MAINTENANCE CHECKLIST')
        ->and(preg_split('/\R/', $template->document_revision))->toBe(['COMP. MAINT', 'CHECKLIST', 'Rev 0', '18 May 2015'])
        ->and($sections->pluck('title')->all())->toBe([
            'A. EXTERIOR PHYSICAL COMPONENT', 'B. INTERIOR CPU COMPONENTS', 'C. SOFTWARE COMPONENTS', 'D. UTILITY TOOLS', 'HARDWARE',
        ])
        ->and($sections->pluck('print_column')->all())->toBe([PrintColumn::Left, PrintColumn::Left, PrintColumn::Right, PrintColumn::Right, PrintColumn::Right])
        ->and($sections->map(fn ($section) => $section->items->count())->all())->toBe([18, 13, 18, 14, 3])
        ->and($sections->pluck('subtitle')->all())->toBe([null, null, null, 'SOFTWARE UTILITY', null])
        ->and($sections->pluck('item_heading')->all())->toBe(['PARAMETERS', 'PARAMETERS', 'PARAMETERS', 'TASKS', null])
        ->and($sections->pluck('status_heading')->all())->toBe(['STATUS', 'STATUS', 'STATUS', 'DONE', 'DONE'])
        ->and($sections->pluck('remarks_heading')->unique()->all())->toBe(['REMARKS'])
        ->and($sections->map(fn ($section) => $section->items->pluck('response_type')->unique()->sole())->all())->toBe([
            ChecklistResponseType::ComponentStatus, ChecklistResponseType::ComponentStatus, ChecklistResponseType::ComponentStatus,
            ChecklistResponseType::TaskDone, ChecklistResponseType::TaskDone,
        ]);
})->with(['desktop', 'laptop']);

it('has the six header fields in two columns', function () {
    $fields = seededComputerChecklist()->fields()->get();
    $column = fn (PrintColumn $side) => $fields->where('print_column', $side)->map(fn ($field) => [$field->label, $field->source])->values()->all();

    expect($column(PrintColumn::Left))->toBe([
        ['COMPUTER MODEL', ChecklistFieldSource::DeviceModel],
        ['COMPUTER NAME', ChecklistFieldSource::Text],
        ['DATE & TIME STARTED', ChecklistFieldSource::StartedAt],
    ])->and($column(PrintColumn::Right))->toBe([
        ['SERIAL NUMBER (CPU)', ChecklistFieldSource::DeviceSerial],
        ['SPECIFICATION', ChecklistFieldSource::Text],
        ['DATE & TIME FINISHED', ChecklistFieldSource::FinishedAt],
    ]);
});

it('marks only the group rows and "Others:" as optional, and indents the sub-items', function () {
    $items = seededComputerChecklist()->items()->get();

    expect($items->where('is_required', false)->pluck('label')->values()->all())->toEqualCanonicalizing([
        'Wires:', 'Others:', 'Internet Connectivity', 'Microsoft Office', 'Others:', 'Back-Up Critical Data', 'Change Passwords',
    ])->and($items->where('is_sub_item', true)->pluck('label')->values()->all())->toBe([
        'Power Cord/Adapter Charger', 'UTP Cables', 'Printer Cables',
        'Google Chrome', 'Mozilla Firefox', 'Local Area Connection', 'Wifi Connection',
        'Word', 'Excel', 'PowerPoint',
        'External USB / HD', 'Cloud / Google Drive', 'Server / Other PC',
        'User & Administrator',
    ])->and($items->pluck('label'))->toContain('HDD/SSD/M.2', 'USB Ports (1,2,3,4,5,6,7,8)', 'DVI/VGA/HDMI default', 'has System Image?');
});

it('changes nothing when it runs a second time', function () {
    $this->seed(ComputerMaintenanceChecklistSeeder::class);
    $counts = fn () => [
        ChecklistTemplates::count(),
        DB::table('checklist_template_sections')->count(),
        DB::table('checklist_template_fields')->count(),
        DB::table('checklist_template_items')->count(),
        DocumentTemplates::count(),
    ];
    $before = $counts();

    $this->seed(ComputerMaintenanceChecklistSeeder::class);

    expect($counts())->toBe($before)->and($before)->toBe([2, 10, 12, 132, 2]);
});

it('adds the next version and keeps the old checklist, inactive', function () {
    $this->seed(EquipmentTypesSeeder::class);
    $type = EquipmentTypes::query()->where('code', 'desktop')->sole();
    $sample = ChecklistTemplates::factory()->withItems(2)->create(['equipment_type_id' => $type->id, 'version' => 3, 'is_active' => true]);

    $this->seed(ComputerMaintenanceChecklistSeeder::class);

    $added = ChecklistTemplates::query()->where('equipment_type_id', $type->id)
        ->where('name', 'Computer Maintenance Checklist')->sole();
    expect($added->version)->toBe(4)
        ->and($added->is_active)->toBeTrue()
        ->and($sample->fresh()->is_active)->toBeFalse()
        ->and($sample->items()->count())->toBe(2);
});

it('creates the "Legacy" and "New" document templates with their own hospital names', function (string $name, string $hospital) {
    $this->seed(ComputerMaintenanceChecklistSeeder::class);

    $template = DocumentTemplates::query()->where('name', $name)->sole();

    expect($template->only(['entity_name', 'entity_address', 'service_line', 'logo']))->toBe([
        'entity_name' => $hospital,
        'entity_address' => 'Palo, Leyte',
        'service_line' => 'INFORMATION AND COMMUNICATIONS TECHNOLOGY SERVICE',
        'logo' => null,
    ]);
})->with([
    ['Legacy', 'Schistosomiasis Hospital'],
    ['New', 'Governor Benjamin T. Romualdez General Hospital and Schistosomiasis Center'],
]);

it('keeps edits to the document templates and the checklist\'s choice when it runs again', function () {
    $checklist = seededComputerChecklist();
    $legacy = DocumentTemplates::query()->where('name', 'Legacy')->sole();
    $legacy->update(['entity_name' => 'Edited Hospital', 'service_line' => null, 'logo' => 'document-logos/kept.png']);
    $new = DocumentTemplates::query()->where('name', 'New')->sole();
    $checklist->update(['document_template_id' => $new->id]);

    $this->seed(ComputerMaintenanceChecklistSeeder::class);

    expect($legacy->fresh()->only(['entity_name', 'service_line', 'logo']))
        ->toBe(['entity_name' => 'Edited Hospital', 'service_line' => null, 'logo' => 'document-logos/kept.png'])
        ->and($checklist->fresh()->document_template_id)->toBe($new->id)
        ->and(DocumentTemplates::count())->toBe(2);
});
