<?php

namespace App\Livewire\Forms;

use App\Enums\DeviceSource;
use App\Enums\RegistrationStatus;
use App\Livewire\Concerns\ValidatesAdministrativeArea;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Services\AdministrativeAreas\AdministrativeAreaService;
use App\Services\MaintenanceSchedule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Form;

/**
 * Records equipment that exists only on paper. It saves a device with source Unregistered and registration status
 * Pending; asking IMS to register it is the outbox's job, not this form's.
 */
class UnregisteredDeviceForm extends Form
{
    use ValidatesAdministrativeArea;

    public ?int $equipment_type_id = null;

    public string $description = '';

    public string $serial_number = '';

    public string $brand = '';

    public string $model = '';

    /** The paper property number, if known. It is unique, so it can never be overridden. */
    public string $property_number = '';

    public string $legacy_document_no = '';

    public string $custodian_name = '';

    public string $custodian_position = '';

    /** An area id from the administrative-areas API; only its label is saved. */
    public ?int $location_area_id = null;

    public string $location_detail = '';

    public ?string $date_acquired = '';

    /** The technician confirms a same-serial device is a different unit. */
    public bool $confirmDuplicate = false;

    public function initialize(): void
    {
        $this->reset();
        $this->resetValidation();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'equipment_type_id' => ['required', 'integer', Rule::exists(EquipmentTypes::class, 'id')->where('is_active', true)],
            'description' => ['required', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'property_number' => ['nullable', 'string', 'max:255'],
            'legacy_document_no' => ['nullable', 'string', 'max:255'],
            'custodian_name' => ['nullable', 'string', 'max:255'],
            'custodian_position' => ['nullable', 'string', 'max:255'],
            'location_area_id' => ['nullable', 'integer', $this->knownArea()],
            'location_detail' => ['nullable', 'string', 'max:255'],
            'date_acquired' => ['nullable', 'date', 'before_or_equal:today'],
            'confirmDuplicate' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['location_area_id' => __('location')];
    }

    /**
     * Existing devices that look like this one: the same serial (normalised) or the same property number.
     *
     * @return list<array{id: int, match: 'serial'|'property_number', overridable: bool, deleted: bool, source: string, property_number: string|null, serial_number: string|null, description: string|null, brand: string|null, model: string|null}>
     */
    public function duplicates(): array
    {
        $found = [];

        $propertyNumber = trim($this->property_number);

        if ($propertyNumber !== '') {
            foreach (Devices::withTrashed()->where('property_number', $propertyNumber)->get() as $device) {
                $found[$device->id] = $this->describe($device, 'property_number');
            }
        }

        if (Devices::normalizeSerial($this->serial_number) !== null) {
            foreach (Devices::withSerial($this->serial_number)->get() as $device) {
                // A property-number match on the same device is the stronger one.
                $found[$device->id] ??= $this->describe($device, 'serial');
            }
        }

        return array_values($found);
    }

    /**
     * Whether saving must stop: any property-number match, or a serial match the technician has not confirmed.
     */
    public function isBlockedByDuplicates(): bool
    {
        foreach ($this->duplicates() as $duplicate) {
            if (! $duplicate['overridable'] || ! $this->confirmDuplicate) {
                return true;
            }
        }

        return false;
    }

    public function store(): Devices
    {
        $validated = $this->validate();

        if ($this->isBlockedByDuplicates()) {
            throw ValidationException::withMessages(['form.serial_number' => __('This looks like a device that is already recorded.')]);
        }

        $optional = [];

        foreach (['serial_number', 'brand', 'model', 'property_number', 'legacy_document_no', 'custodian_name', 'custodian_position', 'location_detail', 'date_acquired'] as $field) {
            $value = trim((string) ($validated[$field] ?? ''));
            $optional[$field] = $value === '' ? null : $value;
        }

        $areas = app(AdministrativeAreaService::class);
        $area = filled($validated['location_area_id']) ? $areas->find($validated['location_area_id']) : null;

        $device = Devices::query()->create([
            ...$optional,
            'location' => $area === null ? null : $areas->shortLabel($area),
            'source' => DeviceSource::Unregistered,
            'registration_status' => RegistrationStatus::Pending,
            'equipment_type_id' => $validated['equipment_type_id'],
            'description' => trim($validated['description']),
        ]);

        app(MaintenanceSchedule::class)->refreshUnserviced(Devices::query()->whereKey($device->id));

        return $device->refresh();
    }

    /**
     * @param  'serial'|'property_number'  $match
     * @return array{id: int, match: 'serial'|'property_number', overridable: bool, deleted: bool, source: string, property_number: string|null, serial_number: string|null, description: string|null, brand: string|null, model: string|null}
     */
    private function describe(Devices $device, string $match): array
    {
        return [
            'id' => $device->id,
            'match' => $match,
            'overridable' => $match === 'serial',
            'deleted' => $device->trashed(),
            'source' => $device->source->label(),
            'property_number' => $device->property_number,
            'serial_number' => $device->serial_number,
            'description' => $device->description,
            'brand' => $device->brand,
            'model' => $device->model,
        ];
    }
}
