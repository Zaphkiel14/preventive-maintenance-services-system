<?php

namespace App\Models;

use App\Enums\DeviceSource;
use App\Enums\ImsDocumentStatus;
use App\Enums\MaintenanceBlocker;
use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceLogStatus;
use App\Enums\MaintenanceWorkFilter;
use App\Enums\RegistrationStatus;
use Database\Factories\DevicesFactory;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * One piece of ICT equipment: a unit synced from the IMS, or equipment recorded locally that is not in IMS yet.
 *
 * @property int $id
 * @property DeviceSource $source
 * @property int|null $ims_property_line_id
 * @property int|null $ims_inventory_item_id
 * @property int|null $ims_document_id
 * @property string|null $ims_document_number
 * @property string|null $ims_document_type
 * @property ImsDocumentStatus|null $ims_document_status
 * @property string|null $property_number
 * @property string|null $legacy_document_no
 * @property string|null $serial_number
 * @property string|null $serial_number_normalized
 * @property string|null $brand
 * @property string|null $model
 * @property string|null $description
 * @property int|null $equipment_type_id
 * @property string|null $custodian_name
 * @property string|null $custodian_position
 * @property string|null $location
 * @property string|null $location_detail
 * @property Carbon|null $date_acquired
 * @property RegistrationStatus $registration_status
 * @property Carbon|null $next_maintenance_due_on
 * @property Carbon|null $maintenance_cycle_started_on
 * @property Carbon|null $ims_updated_at
 * @property Carbon|null $last_synced_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read EquipmentTypes|null $equipmentType
 * @property-read ImsItemTypeMappings|null $itemTypeMapping
 * @property-read MaintenanceLogs|null $openLog
 * @property-read MaintenanceLogs|null $latestCompletedLog
 * @property-read MaintenanceLogs|null $latestScheduledLog
 */
#[Fillable([
    'source', 'ims_property_line_id', 'ims_inventory_item_id', 'ims_document_id', 'ims_document_number',
    'ims_document_type', 'ims_document_status', 'property_number', 'legacy_document_no', 'serial_number',
    'brand', 'model', 'description', 'equipment_type_id', 'custodian_name', 'custodian_position', 'location',
    'location_detail', 'date_acquired', 'registration_status', 'next_maintenance_due_on', 'ims_updated_at',
    'last_synced_at', 'maintenance_cycle_started_on',
])]
class Devices extends Model
{
    /** @use HasFactory<DevicesFactory> */
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Devices $device): void {
            if ($device->isDirty('serial_number') || $device->serial_number_normalized === null) {
                $device->serial_number_normalized = self::normalizeSerial($device->serial_number);
            }
        });
    }

    /** Lower-cased, trimmed serial used to catch duplicates; null when there is no serial. */
    public static function normalizeSerial(?string $serial): ?string
    {
        $normalized = mb_strtolower(trim((string) $serial));

        return $normalized === '' ? null : $normalized;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => DeviceSource::class,
            'ims_document_status' => ImsDocumentStatus::class,
            'registration_status' => RegistrationStatus::class,
            'date_acquired' => 'date',
            'next_maintenance_due_on' => 'date',
            'maintenance_cycle_started_on' => 'date',
            'ims_updated_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    /** Brand and model as one line, without repeating a brand the model already starts with; null when both are empty. */
    public function brandAndModel(): ?string
    {
        $brand = trim((string) $this->brand);
        $model = trim((string) $this->model);

        if ($brand !== '' && preg_match('/^'.preg_quote($brand, '/').'(?![\p{L}\p{N}])/iu', $model) === 1) {
            $brand = '';
        }

        $line = trim("{$brand} {$model}");

        return $line === '' ? null : $line;
    }

    /**
     * The per-device type override; resolvedEquipmentType() gives the type actually in force.
     *
     * @return BelongsTo<EquipmentTypes, $this>
     */
    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(EquipmentTypes::class, 'equipment_type_id');
    }

    /** @return HasOne<ImsItemTypeMappings, $this> */
    public function itemTypeMapping(): HasOne
    {
        return $this->hasOne(ImsItemTypeMappings::class, 'ims_inventory_item_id', 'ims_inventory_item_id');
    }

    /** @return HasMany<MaintenanceLogs, $this> */
    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLogs::class, 'device_id');
    }

    /** @return HasMany<MaintenanceVisitDevices, $this> */
    public function visitDevices(): HasMany
    {
        return $this->hasMany(MaintenanceVisitDevices::class, 'device_id');
    }

    /**
     * The most recent completed maintenance log.
     *
     * @return HasOne<MaintenanceLogs, $this>
     */
    public function latestCompletedLog(): HasOne
    {
        return $this->hasOne(MaintenanceLogs::class, 'device_id')->ofMany(['performed_at' => 'max'], fn (Builder $query) => $query->where('status', MaintenanceLogStatus::Completed));
    }

    /**
     * The most recent completed scheduled maintenance; follow-ups are left out.
     *
     * @return HasOne<MaintenanceLogs, $this>
     */
    public function latestScheduledLog(): HasOne
    {
        return $this->hasOne(MaintenanceLogs::class, 'device_id')->ofMany(['performed_at' => 'max'], fn (Builder $query) => $query
            ->where('status', MaintenanceLogStatus::Completed)->where('kind', MaintenanceKind::Scheduled));
    }

    /**
     * The unfinished maintenance (in progress or pending), if any.
     *
     * @return HasOne<MaintenanceLogs, $this>
     */
    public function openLog(): HasOne
    {
        return $this->hasOne(MaintenanceLogs::class, 'device_id')->ofMany(['id' => 'max'], fn (Builder $query) => $query->whereIn('status', [MaintenanceLogStatus::Draft, MaintenanceLogStatus::Pending]));
    }

    /** No scheduled service has been completed yet. */
    public function isNeverServiced(): bool
    {
        return $this->maintenance_cycle_started_on === null;
    }

    /**
     * The most recent registration request.
     *
     * @return HasOne<RegistrationRequests, $this>
     */
    public function latestRegistrationRequest(): HasOne
    {
        return $this->hasOne(RegistrationRequests::class, 'device_id')->latestOfMany();
    }

    /** @return HasMany<RegistrationRequests, $this> */
    public function registrationRequests(): HasMany
    {
        return $this->hasMany(RegistrationRequests::class, 'device_id');
    }

    /**
     * The device's own override, else the type mapped to its IMS catalogue item, else null ("Needs classification").
     */
    public function resolvedEquipmentType(): ?EquipmentTypes
    {
        return $this->equipmentType ?? $this->itemTypeMapping?->equipmentType;
    }

    public function needsClassification(): bool
    {
        return $this->resolvedEquipmentType() === null;
    }

    /** Maintenance may be logged: not in IMS yet, or on an active IMS document, and the resolved type is known and active. */
    public function isLoggable(): bool
    {
        $allowedBySource = $this->source === DeviceSource::Unregistered
            || $this->ims_document_status === ImsDocumentStatus::Active;

        return $allowedBySource && $this->resolvedEquipmentType()?->is_active === true;
    }

    /**
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeLoggable(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $query): void {
                $query->where('source', DeviceSource::Unregistered)
                    ->orWhere('ims_document_status', ImsDocumentStatus::Active);
            })
            ->where(function (Builder $query): void {
                $query->whereHas('equipmentType', fn (Builder $type) => $type->where('is_active', true))
                    ->orWhere(function (Builder $query): void {
                        $query->whereNull('equipment_type_id')
                            ->whereHas('itemTypeMapping.equipmentType', fn (Builder $type) => $type->where('is_active', true));
                    });
            });
    }

    /**
     * The maintenance work list: loggable devices, plus any with unfinished work.
     *
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeWorkList(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where(fn (Builder $query) => $query->loggable())
                ->orWhereHas('maintenanceLogs', fn (Builder $log) => $log->open());
        });
    }

    /**
     * One tab of the work list. Overdue means due before today; read-only units are never overdue or due soon.
     *
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeWithWorkStatus(Builder $query, MaintenanceWorkFilter $filter): Builder
    {
        $today = today();

        return match ($filter) {
            MaintenanceWorkFilter::All => $query,
            MaintenanceWorkFilter::Overdue => $query->serviceable()->whereDate('next_maintenance_due_on', '<', $today),
            MaintenanceWorkFilter::DueSoon => $query->serviceable()
                ->whereDate('next_maintenance_due_on', '>=', $today)
                ->whereDate('next_maintenance_due_on', '<=', $today->addDays(MaintenanceWorkFilter::DUE_SOON_DAYS)),
            MaintenanceWorkFilter::NeverServiced => $query->whereNull('maintenance_cycle_started_on'),
            MaintenanceWorkFilter::InProgress => $query->whereHas('maintenanceLogs', fn (Builder $log) => $log->where('status', MaintenanceLogStatus::Draft)),
            MaintenanceWorkFilter::Pending => $query->whereHas('maintenanceLogs', fn (Builder $log) => $log->where('status', MaintenanceLogStatus::Pending)),
        };
    }

    /**
     * Devices with no override and no mapping for their IMS item.
     *
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeUnclassified(Builder $query): Builder
    {
        return $query->whereNull('equipment_type_id')->whereDoesntHave('itemTypeMapping');
    }

    /**
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeUnregistered(Builder $query): Builder
    {
        return $query->where('source', DeviceSource::Unregistered);
    }

    /**
     * Devices whose next maintenance date is today or earlier, without the read-only ones.
     *
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeDue(Builder $query): Builder
    {
        return $query->whereNotNull('next_maintenance_due_on')->whereDate('next_maintenance_due_on', '<=', now())->serviceable();
    }

    /**
     * Everything except the read-only units (see isReadOnly()).
     *
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeServiceable(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where('source', DeviceSource::Unregistered)
                ->orWhere('ims_document_status', ImsDocumentStatus::Active);
        });
    }

    /**
     * Devices with the same normalised serial, for the duplicate check.
     *
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeWithSerial(Builder $query, ?string $serial): Builder
    {
        $normalized = self::normalizeSerial($serial);

        return $normalized === null ? $query->whereRaw('1 = 0') : $query->where('serial_number_normalized', $normalized);
    }

    /** The active checklist of the resolved type (highest version, with items), or null. */
    public function activeChecklist(): ?ChecklistTemplates
    {
        return $this->resolvedEquipmentType()?->checklistTemplates()
            ->where('is_active', true)
            ->has('items')
            ->orderByDesc('version')
            ->first();
    }

    /** Why maintenance cannot be logged now, or null when it can. */
    public function maintenanceBlocker(): ?MaintenanceBlocker
    {
        $type = $this->resolvedEquipmentType();

        return match (true) {
            $this->source === DeviceSource::Ims && $this->ims_document_status !== ImsDocumentStatus::Active => MaintenanceBlocker::NotActive,
            $type === null => MaintenanceBlocker::NeedsClassification,
            ! $type->is_active => MaintenanceBlocker::InactiveType,
            $this->activeChecklist() === null => MaintenanceBlocker::NoChecklist,
            default => null,
        };
    }

    /** An IMS unit that is not on an active document, or that IMS no longer lists: history only. */
    public function isReadOnly(): bool
    {
        return $this->source === DeviceSource::Ims && $this->ims_document_status !== ImsDocumentStatus::Active;
    }

    /**
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeReadOnly(Builder $query): Builder
    {
        return $query->where('source', DeviceSource::Ims)->where(
            fn (Builder $query) => $query->whereNull('ims_document_status')->orWhere('ims_document_status', '!=', ImsDocumentStatus::Active)
        );
    }

    /**
     * Devices whose resolved type is $typeId: their own override, else the mapping for their IMS item. An expression
     * names a column of an outer query, to count per type.
     *
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeOfResolvedType(Builder $query, int|Expression $typeId): Builder
    {
        return $query->where(function (Builder $query) use ($typeId): void {
            $query->where('equipment_type_id', $typeId)
                ->orWhere(function (Builder $query) use ($typeId): void {
                    $query->whereNull('equipment_type_id')
                        ->whereHas('itemTypeMapping', fn (Builder $mapping) => $mapping->where('equipment_type_id', $typeId));
                });
        });
    }

    /**
     * The office and resolved type filters of the lists; '' means all.
     *
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeInOfficeAndType(Builder $query, string $location, string $equipmentTypeId): Builder
    {
        return $query
            ->when($location !== '', fn (Builder $query) => $query->where('devices.location', $location))
            ->when($equipmentTypeId !== '', fn (Builder $query) => $query->ofResolvedType((int) $equipmentTypeId));
    }

    /**
     * Free-text search: property number, serial (normalised), brand, model, description or custodian.
     *
     * @param  Builder<Devices>  $query
     * @return Builder<Devices>
     */
    public function scopeMatching(Builder $query, string $term): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';
        $serial = '%'.addcslashes((string) self::normalizeSerial($term), '%_\\').'%';

        return $query->where(function (Builder $query) use ($like, $serial): void {
            $query->where('property_number', 'like', $like)
                ->orWhere('serial_number_normalized', 'like', $serial)
                ->orWhere('brand', 'like', $like)
                ->orWhere('model', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('custodian_name', 'like', $like);
        });
    }
}
