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
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ChecklistTemplates $checklistTemplate
 */
#[Fillable(['checklist_template_id', 'sort_order', 'label', 'response_type', 'is_required', 'guidance'])]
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
        ];
    }

    /** @return BelongsTo<ChecklistTemplates, $this> */
    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplates::class, 'checklist_template_id');
    }
}
