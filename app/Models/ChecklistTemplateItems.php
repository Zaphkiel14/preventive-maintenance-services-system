<?php

namespace App\Models;

use App\Enums\ChecklistResponseType;
use Database\Factories\ChecklistTemplateItemsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $checklist_template_id
 * @property int $sort_order
 * @property string $label
 * @property ChecklistResponseType $response_type
 * @property bool $is_required
 * @property string|null $guidance
 * @property int|null $section_id
 * @property bool $is_sub_item
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ChecklistTemplates $checklistTemplate
 * @property-read ChecklistTemplateSections|null $section
 */
#[Fillable(['checklist_template_id', 'sort_order', 'label', 'response_type', 'is_required', 'guidance', 'section_id', 'is_sub_item'])]
class ChecklistTemplateItems extends Model
{
    /** @use HasFactory<ChecklistTemplateItemsFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'response_type' => ChecklistResponseType::class,
            'is_required' => 'boolean',
            'is_sub_item' => 'boolean',
        ];
    }

    /** @return BelongsTo<ChecklistTemplates, $this> */
    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplates::class, 'checklist_template_id');
    }

    /** @return BelongsTo<ChecklistTemplateSections, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplateSections::class, 'section_id');
    }
}
