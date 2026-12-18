<?php

namespace App\Models;

use App\Enums\MaintenanceFrequency;
use Database\Factories\EquipmentTypesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A kind of ICT equipment (desktop, printer, switch...). It decides the checklist.
 *
 * @property int $id
 * @property string $name
 * @property string $code
 * @property bool $is_active
 * @property MaintenanceFrequency $default_frequency
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'code', 'is_active', 'default_frequency'])]
class EquipmentTypes extends Model
{
    /** @use HasFactory<EquipmentTypesFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'default_frequency' => MaintenanceFrequency::class,
        ];
    }

    /** @return HasMany<ImsItemTypeMappings, $this> */
    public function itemMappings(): HasMany
    {
        return $this->hasMany(ImsItemTypeMappings::class, 'equipment_type_id');
    }

    /** @return HasMany<Devices, $this> */
    public function devices(): HasMany
    {
        return $this->hasMany(Devices::class, 'equipment_type_id');
    }

    /** @return HasMany<ChecklistTemplates, $this> */
    public function checklistTemplates(): HasMany
    {
        return $this->hasMany(ChecklistTemplates::class, 'equipment_type_id');
    }

    /**
     * The checklist in use for this type: the active template with the highest version.
     *
     * @return HasMany<ChecklistTemplates, $this>
     */
    public function activeChecklistTemplate(): HasMany
    {
        return $this->checklistTemplates()->where('is_active', true)->orderByDesc('version');
    }

    /**
     * @param  Builder<EquipmentTypes>  $query
     * @return Builder<EquipmentTypes>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
