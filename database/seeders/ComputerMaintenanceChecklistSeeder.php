<?php

namespace Database\Seeders;

use App\Enums\ChecklistFieldSource;
use App\Enums\ChecklistResponseType;
use App\Enums\DocumentBody;
use App\Enums\PrintColumn;
use App\Models\ChecklistTemplates;
use App\Models\DocumentTemplates;
use App\Models\EquipmentTypes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The "Legacy" and "New" document templates, and the hospital's Computer Maintenance Checklist for desktops and laptops,
 * printing with Legacy, added as the next version of each type's checklist and activated. Older versions are kept,
 * inactive. Safe to run again: existing templates are not changed, and a type that already has the checklist is left alone.
 */
class ComputerMaintenanceChecklistSeeder extends Seeder
{
    private const NAME = 'Computer Maintenance Checklist';

    /** @var array<string, string> Template name => hospital name. */
    private const DOCUMENT_TEMPLATES = [
        'Legacy' => 'Schistosomiasis Hospital',
        'New' => 'Governor Benjamin T. Romualdez General Hospital and Schistosomiasis Center',
    ];

    /**
     * Label and source, by column.
     *
     * @var array<string, list<array{0: string, 1: ChecklistFieldSource}>>
     */
    private const FIELDS = [
        'left' => [
            ['COMPUTER MODEL', ChecklistFieldSource::DeviceModel],
            ['COMPUTER NAME', ChecklistFieldSource::Text],
            ['DATE & TIME STARTED', ChecklistFieldSource::StartedAt],
        ],
        'right' => [
            ['SERIAL NUMBER (CPU)', ChecklistFieldSource::DeviceSerial],
            ['SPECIFICATION', ChecklistFieldSource::Text],
            ['DATE & TIME FINISHED', ChecklistFieldSource::FinishedAt],
        ],
    ];

    /**
     * Each section's items are labels in print order; a leading ">" marks a sub-item and a trailing "?optional" one
     * that need not be answered.
     *
     * @var list<array{column: PrintColumn, title: string, subtitle: ?string, item_heading: ?string, status_heading: string, type: ChecklistResponseType, items: list<string>}>
     */
    private const SECTIONS = [
        [
            'column' => PrintColumn::Left, 'title' => 'A. EXTERIOR PHYSICAL COMPONENT', 'subtitle' => null,
            'item_heading' => 'PARAMETERS', 'status_heading' => 'STATUS', 'type' => ChecklistResponseType::ComponentStatus,
            'items' => [
                'Monitor / LED Screen', 'System Unit Casing', 'Keyboard/Keypad', 'Mouse/TouchPad', 'Optical Drive',
                'External Drives', 'UPS/Battery', 'AVR', 'Wires:?optional', '>Power Cord/Adapter Charger', '>UTP Cables',
                '>Printer Cables', 'USB Ports (1,2,3,4,5,6,7,8)', 'LAN Port', 'Wifi Dongle', 'With Speakers',
                'SD Card Reader', 'Others:?optional',
            ],
        ],
        [
            'column' => PrintColumn::Left, 'title' => 'B. INTERIOR CPU COMPONENTS', 'subtitle' => null,
            'item_heading' => 'PARAMETERS', 'status_heading' => 'STATUS', 'type' => ChecklistResponseType::ComponentStatus,
            'items' => [
                'CMOS Battery', 'PSU/Power Adapter', 'Motherboard', 'Processor', 'CPU Fan', 'DDRAM (DIMM 1)',
                'Video/Graphics Card', 'HDD/SSD/M.2', 'MoBo Capacitors', 'Expansion Cards', 'Built-in Wi-Fi',
                'Casing Fan', 'DVI/VGA/HDMI default',
            ],
        ],
        [
            'column' => PrintColumn::Right, 'title' => 'C. SOFTWARE COMPONENTS', 'subtitle' => null,
            'item_heading' => 'PARAMETERS', 'status_heading' => 'STATUS', 'type' => ChecklistResponseType::ComponentStatus,
            'items' => [
                'BIOS', 'Windows', 'Windows Update', 'Internet Connectivity?optional', '>Google Chrome',
                '>Mozilla Firefox', '>Local Area Connection', '>Wifi Connection', 'Anti-Virus', 'Anti-Malware',
                'Firewall', 'iHOMIS', 'Microsoft Office?optional', '>Word', '>Excel', '>PowerPoint', 'SH Manual',
                'Others:?optional',
            ],
        ],
        [
            'column' => PrintColumn::Right, 'title' => 'D. UTILITY TOOLS', 'subtitle' => 'SOFTWARE UTILITY',
            'item_heading' => 'TASKS', 'status_heading' => 'DONE', 'type' => ChecklistResponseType::TaskDone,
            'items' => [
                'Update Antivirus, Anti-Malware', 'Run Complete Antivirus', 'Run Antivirus BOOT Scan',
                'Update NECESSARY Windows update ONLY', 'Back-Up Critical Data?optional', '>External USB / HD',
                '>Cloud / Google Drive', '>Server / Other PC', 'Run Disk Clean-up',
                'Remove unnecessary START-UP programs', 'Defragment Drive', 'Change Passwords?optional',
                '>User & Administrator', 'has System Image?',
            ],
        ],
        [
            'column' => PrintColumn::Right, 'title' => 'HARDWARE', 'subtitle' => null,
            'item_heading' => null, 'status_heading' => 'DONE', 'type' => ChecklistResponseType::TaskDone,
            'items' => [
                'Clean all FANs and Keyboard from Dust with Air Blower',
                'Wipe Screens, Keyboard, Wires, Mouse, Mouse Pad with Wet wipes',
                'Remove Dust and Reinsert DDRAM, Video Card, CPU Fan',
            ],
        ],
    ];

    public function run(): void
    {
        if (EquipmentTypes::query()->whereIn('code', ['desktop', 'laptop'])->count() < 2) {
            $this->call(EquipmentTypesSeeder::class);
        }

        foreach (self::DOCUMENT_TEMPLATES as $name => $entityName) {
            DocumentTemplates::query()->firstOrCreate(['name' => $name], [
                'body' => DocumentBody::ComputerMaintenanceLegacy,
                'entity_name' => $entityName,
                'entity_address' => 'Palo, Leyte',
                'service_line' => 'INFORMATION AND COMMUNICATIONS TECHNOLOGY SERVICE',
            ]);
        }

        $legacy = DocumentTemplates::query()->where('name', 'Legacy')->firstOrFail();

        foreach (EquipmentTypes::query()->whereIn('code', ['desktop', 'laptop'])->get() as $type) {
            DB::transaction(fn () => $this->seedFor($type, $legacy));
        }
    }

    private function seedFor(EquipmentTypes $type, DocumentTemplates $documentTemplate): void
    {
        $existing = ChecklistTemplates::query()->where('equipment_type_id', $type->id);

        if ((clone $existing)->where('name', self::NAME)->exists()) {
            return;
        }

        $template = ChecklistTemplates::query()->create([
            'equipment_type_id' => $type->id,
            'name' => self::NAME,
            'version' => (int) (clone $existing)->max('version') + 1,
            'is_active' => false,
            'frequency' => $type->default_frequency,
            'document_template_id' => $documentTemplate->id,
            'document_title' => 'COMPUTER MAINTENANCE CHECKLIST',
            'document_revision' => "COMP. MAINT\nCHECKLIST\nRev 0\n18 May 2015",
        ]);

        $order = 0;

        foreach (self::FIELDS as $column => $fields) {
            foreach ($fields as [$label, $source]) {
                $template->fields()->create([
                    'sort_order' => ++$order, 'print_column' => PrintColumn::from($column), 'label' => $label, 'source' => $source,
                ]);
            }
        }

        $position = 0;

        foreach (self::SECTIONS as $index => $definition) {
            $section = $template->sections()->create([
                'sort_order' => $index + 1,
                'print_column' => $definition['column'],
                'title' => $definition['title'],
                'subtitle' => $definition['subtitle'],
                'item_heading' => $definition['item_heading'],
                'status_heading' => $definition['status_heading'],
                'remarks_heading' => 'REMARKS',
            ]);

            foreach ($definition['items'] as $label) {
                $isSubItem = str_starts_with($label, '>');
                $isOptional = str_ends_with($label, '?optional');

                $template->items()->create([
                    'sort_order' => ++$position,
                    'section_id' => $section->id,
                    'is_sub_item' => $isSubItem,
                    'label' => preg_replace('/^>|\?optional$/', '', $label),
                    'response_type' => $definition['type'],
                    'is_required' => ! $isOptional,
                ]);
            }
        }

        $template->activate();
    }
}
