<?php

namespace App\Models;

use App\Enums\MaintenanceFrequency;
use App\Services\MaintenanceSchedule;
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
 * @property int|null $document_template_id
 * @property string|null $document_title
 * @property string|null $document_revision
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read EquipmentTypes $equipmentType
 * @property-read DocumentTemplates|null $documentTemplate
 */
#[Fillable(['equipment_type_id', 'name', 'version', 'is_active', 'frequency', 'document_template_id', 'document_title', 'document_revision'])]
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
            'document_template_id' => 'integer',
        ];
    }

    /** @return BelongsTo<EquipmentTypes, $this> */
    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(EquipmentTypes::class, 'equipment_type_id');
    }

    /**
     * How this version prints, or null when it has no document.
     *
     * @return BelongsTo<DocumentTemplates, $this>
     */
    public function documentTemplate(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplates::class, 'document_template_id');
    }

    /** @return HasMany<ChecklistTemplateItems, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ChecklistTemplateItems::class, 'checklist_template_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<ChecklistTemplateSections, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(ChecklistTemplateSections::class, 'checklist_template_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<ChecklistTemplateFields, $this> */
    public function fields(): HasMany
    {
        return $this->hasMany(ChecklistTemplateFields::class, 'checklist_template_id')->orderBy('sort_order')->orderBy('id');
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

        app(MaintenanceSchedule::class)->refreshType($this->equipment_type_id);
    }

    /** Take this template out of use. */
    public function deactivate(): void
    {
        $this->update(['is_active' => false]);

        app(MaintenanceSchedule::class)->refreshType($this->equipment_type_id);
    }

    /**
     * Copy this template with its document details, header fields, sections and items into the next version. When this
     * template is the active one, the copy takes over (activated, this one deactivated); an edit to an inactive version
     * leaves an inactive draft and the live checklist alone.
     *
     * @return array{0: ChecklistTemplates, 1: array<int, int>, 2: array<int, int>, 3: array<int, int>} The new
     *                                                                                                  template, then maps of old id to new id for items, sections and header fields.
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
                'document_template_id' => $this->document_template_id,
                'document_title' => $this->document_title,
                'document_revision' => $this->document_revision,
            ]);

            $sectionMap = [];

            foreach ($this->sections()->get() as $section) {
                $sectionMap[$section->id] = $copy->sections()->create($section->only([
                    'sort_order', 'print_column', 'title', 'subtitle', 'item_heading', 'status_heading', 'remarks_heading',
                ]))->id;
            }

            $fieldMap = [];

            foreach ($this->fields()->get() as $field) {
                $fieldMap[$field->id] = $copy->fields()->create($field->only(['sort_order', 'print_column', 'label', 'source']))->id;
            }

            $itemMap = [];

            foreach ($this->items()->get() as $item) {
                $itemMap[$item->id] = $copy->items()->create([
                    ...$item->only(['sort_order', 'label', 'response_type', 'is_required', 'guidance', 'is_sub_item']),
                    'section_id' => $item->section_id === null ? null : $sectionMap[$item->section_id],
                ])->id;
            }

            if ($this->is_active) {
                $copy->activate();
            }

            return [$copy, $itemMap, $sectionMap, $fieldMap];
        });
    }
}
