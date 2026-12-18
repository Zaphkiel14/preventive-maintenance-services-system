<?php

namespace Database\Seeders;

use App\Enums\ChecklistResponseType;
use App\Enums\DeviceCondition;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\ImsItemTypeMappings;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local-only sample data for trying the screens: a test user, a checklist per equipment type and a dozen devices in
 * every state. Run with `php artisan db:seed --class=DemoDataSeeder`. Never run it in production.
 */
class DemoDataSeeder extends Seeder
{
    /**
     * Checklist items per equipment type code. Types without an entry get the generic list.
     *
     * @var array<string, list<array{0: string, 1: ChecklistResponseType, 2: bool}>>
     */
    private const CHECKLISTS = [
        'desktop' => [
            ['Dust removed from fans and vents', ChecklistResponseType::PassFail, true],
            ['Operating system updates installed', ChecklistResponseType::YesNo, true],
            ['Antivirus definitions current', ChecklistResponseType::YesNo, true],
            ['CPU temperature at idle (°C)', ChecklistResponseType::Number, false],
            ['Cables and peripherals secure', ChecklistResponseType::PassFail, true],
        ],
        'laptop' => [
            ['Battery health above 80%', ChecklistResponseType::PassFail, true],
            ['Keyboard and touchpad working', ChecklistResponseType::PassFail, true],
            ['Operating system updates installed', ChecklistResponseType::YesNo, true],
            ['Physical damage noted', ChecklistResponseType::Text, false],
        ],
        'printer' => [
            ['Test page prints clearly', ChecklistResponseType::PassFail, true],
            ['Paper path cleaned', ChecklistResponseType::YesNo, true],
            ['Toner level (%)', ChecklistResponseType::Number, false],
        ],
        'server' => [
            ['Backups completed in the last 24 hours', ChecklistResponseType::YesNo, true],
            ['Disk usage (%)', ChecklistResponseType::Number, true],
            ['RAID status healthy', ChecklistResponseType::PassFail, true],
            ['Event log reviewed', ChecklistResponseType::YesNo, true],
        ],
    ];

    /** @var list<array{0: string, 1: ChecklistResponseType, 2: bool}> */
    private const GENERIC_CHECKLIST = [
        ['Powers on and works normally', ChecklistResponseType::PassFail, true],
        ['Cleaned and free of dust', ChecklistResponseType::PassFail, true],
        ['Firmware up to date', ChecklistResponseType::YesNo, false],
        ['Notes', ChecklistResponseType::Text, false],
    ];

    public function run(): void
    {
        $this->call(EquipmentTypesSeeder::class);

        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password', 'email_verified_at' => now()],
        );
        $user->forceFill(['is_admin' => true])->save();

        if (Devices::query()->exists()) {
            $this->command->warn('Devices already exist; skipping the sample devices.');

            return;
        }

        $types = EquipmentTypes::query()->get()->keyBy('code');

        foreach ($types as $code => $type) {
            $template = ChecklistTemplates::query()->firstOrCreate(
                ['equipment_type_id' => $type->id, 'version' => 1],
                ['name' => "{$type->name} preventive maintenance", 'frequency' => $type->default_frequency, 'is_active' => true],
            );

            if ($template->items()->doesntExist()) {
                foreach (self::CHECKLISTS[$code] ?? self::GENERIC_CHECKLIST as $position => [$label, $responseType, $required]) {
                    $template->items()->create([
                        'sort_order' => $position + 1,
                        'label' => $label,
                        'response_type' => $responseType,
                        'is_required' => $required,
                    ]);
                }
            }
        }

        $mappings = [
            101 => ['ICT-101', 'Desktop Computer Set', 'desktop'],
            102 => ['ICT-102', 'Laptop Computer 14"', 'laptop'],
            103 => ['ICT-103', 'Laser Printer, Monochrome', 'printer'],
            104 => ['ICT-104', 'Rack Server', 'server'],
            105 => ['ICT-105', 'Managed Switch 24-port', 'network_switch'],
        ];

        foreach ($mappings as $itemId => [$itemCode, $itemName, $typeCode]) {
            ImsItemTypeMappings::query()->updateOrCreate(
                ['ims_inventory_item_id' => $itemId],
                ['ims_item_code' => $itemCode, 'ims_item_name' => $itemName, 'equipment_type_id' => $types[$typeCode]->id],
            );
        }

        $mapped = fn (int $itemId, string $name, array $state = []) => Devices::factory()->create([
            'ims_inventory_item_id' => $itemId, 'description' => $name, ...$state,
        ]);

        $desktop = $mapped(101, 'Desktop Computer Set', ['location' => 'Records Section', 'next_maintenance_due_on' => now()->subDays(12)->toDateString()]);
        $mapped(101, 'Desktop Computer Set', ['location' => 'Billing Office', 'next_maintenance_due_on' => now()->addMonth()->toDateString()]);
        $mapped(102, 'Laptop Computer 14"', ['location' => 'IT Office']);
        $printer = $mapped(103, 'Laser Printer, Monochrome', ['location' => 'Admitting', 'next_maintenance_due_on' => now()->addDays(20)->toDateString()]);
        $mapped(104, 'Rack Server', ['location' => 'Server Room', 'next_maintenance_due_on' => now()->subDays(3)->toDateString()]);
        $mapped(105, 'Managed Switch 24-port', ['location' => 'Server Room']);
        $mapped(103, 'Laser Printer, Monochrome', ['location' => 'Pharmacy'])->update(['ims_document_status' => 'disposed']);
        $mapped(201, 'Uninterruptible Power Supply 1kVA', ['location' => 'Laboratory']);
        $mapped(202, 'Document Scanner', ['location' => 'Records Section']);

        Devices::factory()->unregistered()->ofType($types['desktop'])->create([
            'description' => 'Old desktop found in storage', 'location' => 'Storage Room', 'serial_number' => 'OLD-DT-0042',
        ]);
        Devices::factory()->unregistered()->ofType($types['projector'])->create([
            'description' => 'Conference room projector', 'location' => 'Conference Room',
        ]);

        foreach ([[$desktop, now()->subMonths(3)->subDays(12)], [$printer, now()->subMonths(3)->addDays(20)]] as [$device, $performedAt]) {
            $template = $device->activeChecklist();

            $log = MaintenanceLogs::factory()->completed()->create([
                'device_id' => $device->id,
                'checklist_template_id' => $template->id,
                'performed_by' => $user->id,
                'performed_at' => $performedAt,
                'condition_after' => DeviceCondition::Serviceable,
                'next_due_on' => $device->next_maintenance_due_on,
            ]);

            foreach ($template->items as $item) {
                MaintenanceLogItems::query()->create([
                    'maintenance_log_id' => $log->id,
                    'checklist_template_item_id' => $item->id,
                    'label' => $item->label,
                    'response_type' => $item->response_type,
                    'response' => match ($item->response_type) {
                        ChecklistResponseType::PassFail => 'pass',
                        ChecklistResponseType::YesNo => 'yes',
                        ChecklistResponseType::Number => '45',
                        ChecklistResponseType::Text => null,
                    },
                    'is_passed' => in_array($item->response_type, [ChecklistResponseType::PassFail, ChecklistResponseType::YesNo], true) ? true : null,
                ]);
            }
        }
    }
}
