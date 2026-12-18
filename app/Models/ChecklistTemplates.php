<?php

namespace App\Models;

use App\Enums\MaintenanceFrequency;
use Database\Factories\ChecklistTemplatesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The versioned checklist for one equipment type. Once used it is not edited in place; a new version replaces it.
 *
 * @property int $id
 * @property int $equipment_type_id
 * @property string $name
 * @property int $version
 * @property bool $is_active
 * @property MaintenanceFrequency $frequency
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read EquipmentTypes $equipmentType
 */
#[Fillable(['equipment_type_id', 'name', 'version', 'is_active', 'frequency'])]
class ChecklistTemplates extends Model
{
    /** @use HasFactory<ChecklistTemplatesFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_active' => 'boolean',
            'frequency' => MaintenanceFrequency::class,
        ];
    }

    /** @return BelongsTo<EquipmentTypes, $this> */
    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(EquipmentTypes::class, 'equipment_type_id');
    }

    /** @return HasMany<ChecklistTemplateItems, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ChecklistTemplateItems::class, 'checklist_template_id')->orderBy('sort_order');
    }

    /** @return HasMany<MaintenanceLogs, $this> */
    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLogs::class, 'checklist_template_id');
    }

    /** A template that has maintenance logs is history: it is never edited in place. */
    public function isLocked(): bool
    {
        return $this->maintenanceLogs()->exists();
    }

    /** Make this the only active template of its equipment type. */
    public function activate(): void
    {
        DB::transaction(function (): void {
            self::query()
                ->where('equipment_type_id', $this->equipment_type_id)
                ->whereKeyNot($this->getKey())
                ->update(['is_active' => false]);

            $this->update(['is_active' => true]);
        });
    }

    /**
     * Copy this template and its items into the next version. When this template is the active one, the copy takes over
     * (activated, this one deactivated); an edit to an inactive version leaves an inactive draft and the live checklist alone.
     *
     * @return array{0: ChecklistTemplates, 1: array<int, int>} The new template, and a map of old item id to new item id.
     */
    public function createNewVersion(): array
    {
        return DB::transaction(function (): array {
            $nextVersion = (int) self::query()->where('equipment_type_id', $this->equipment_type_id)->max('version') + 1;

            $copy = self::query()->create([
                'equipment_type_id' => $this->equipment_type_id,
                'name' => $this->name,
                'version' => $nextVersion,
                'is_active' => false,
                'frequency' => $this->frequency,
            ]);

            $itemMap = [];

            foreach ($this->items as $item) {
                $itemMap[$item->id] = $copy->items()->create([
                    'sort_order' => $item->sort_order,
                    'label' => $item->label,
                    'response_type' => $item->response_type,
                    'is_required' => $item->is_required,
                    'guidance' => $item->guidance,
                ])->id;
            }

            if ($this->is_active) {
                $copy->activate();
            }

            return [$copy, $itemMap];
        });
    }
}
